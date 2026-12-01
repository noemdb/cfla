<?php

namespace App\Services\Attendance;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Lee el CSV biométrico, normaliza cada fila y persiste las marcaciones de
 * forma idempotente. Sustituye al importador legacy (D1–D7):
 *
 *  - la ruta del archivo NUNCA viaja desde el navegador: se deriva de un id
 *    de lote opaco generado por el servidor (D4);
 *  - delimitador y codificación se fijan al almacenar el lote y se reutilizan
 *    en la vista previa y en la confirmación (D3);
 *  - `card_id` se toma de la columna de tarjeta, nunca del usuario (D1);
 *  - la vista previa y la confirmación aplican exactamente las mismas reglas
 *    de fila, trabajador, fecha y duplicado (D2);
 *  - la identidad del evento es trabajador + fecha/hora + código (D5);
 *  - la escritura es por bloques y atómica por lote, usando insertOrIgnore
 *    para resistir carreras (D6).
 */
final class ImportAttendanceCsv
{
    private const DISK = 'local';

    private const PREFIX = 'attendance-imports/';

    private const COL_USER = 0;

    private const COL_WORK_ID = 1;

    private const COL_CARD = 2;

    private const COL_DATE = 3;

    private const COL_TIME = 4;

    private const COL_IN_OUT = 5;

    private const COL_EVENT = 6;

    /**
     * Guarda el archivo en disco privado y devuelve un identificador de lote.
     */
    public function store(UploadedFile $file, string $delimiter = ',', string $encoding = 'UTF-8'): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw new InvalidArgumentException('El archivo debe ser CSV o TXT.');
        }

        $this->assertDelimiter($delimiter);

        $content = @file_get_contents($file->getRealPath());
        if ($content === false) {
            throw new InvalidArgumentException('No se pudo leer el archivo cargado.');
        }

        if ($encoding !== 'UTF-8') {
            $converted = @mb_convert_encoding($content, 'UTF-8', $encoding);
            $content = $converted === false ? $content : $converted;
        }

        $batchId = (string) Str::uuid();
        Storage::disk(self::DISK)->put(self::PREFIX.$batchId.'.csv', $content);
        // D3: la configuración viaja con el lote, no como parámetro suelto.
        Storage::disk(self::DISK)->put(
            self::PREFIX.$batchId.'.json',
            json_encode(['delimiter' => $delimiter, 'encoding' => $encoding])
        );

        return $batchId;
    }

    /**
     * Analiza el lote sin escribir en la base de datos.
     */
    public function preview(
        string $batchId,
        ?string $delimiter = null,
        ?string $cutoffDate = null,
        bool $deleteAfter = false
    ): AttendanceImportResult {
        $path = $this->resolvePath($batchId);
        $delimiter ??= $this->metadata($batchId)['delimiter'];
        $result = $this->buildResult($path, $delimiter, $cutoffDate ?? $this->defaultCutoff());

        if ($deleteAfter) {
            Storage::disk(self::DISK)->delete($path);
            Storage::disk(self::DISK)->delete(self::PREFIX.$batchId.'.json');
        }

        return $result;
    }

    /**
     * Persiste el lote. La previsualización y la confirmación comparten el
     * mismo pipeline de validación; solo cambia la escritura final.
     */
    public function commit(
        string $batchId,
        ?string $delimiter = null,
        ?string $cutoffDate = null
    ): AttendanceImportResult {
        $path = $this->resolvePath($batchId);
        $delimiter ??= $this->metadata($batchId)['delimiter'];
        $result = $this->buildResult($path, $delimiter, $cutoffDate ?? $this->defaultCutoff());

        if ($result->accepted->isNotEmpty()) {
            $rows = $result->accepted->map(fn (AttendanceCsvRow $row): array => [
                'user_id' => $row->userId,
                'work_id' => $row->workId,
                'card_id' => $row->cardId,
                'device_user' => $row->deviceUser !== '' ? $row->deviceUser : null,
                'date' => $row->date,
                'time' => $row->time,
                'event_at' => $row->eventAt,
                'timestamp' => (string) strtotime((string) $row->eventAt),
                'in_out' => $row->inOut,
                'event_code' => $row->eventCode,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::transaction(function () use ($rows): void {
                foreach ($rows->chunk(200) as $chunk) {
                    DB::table('attendance_marks')->insertOrIgnore($chunk->all());
                }
            });

            $result->inserted = $result->accepted->count();
        }

        Storage::disk(self::DISK)->delete($path);
        Storage::disk(self::DISK)->delete(self::PREFIX.$batchId.'.json');

        return $result;
    }

    public function discard(string $batchId): void
    {
        Storage::disk(self::DISK)->delete($this->resolvePath($batchId));
        Storage::disk(self::DISK)->delete(self::PREFIX.$batchId.'.json');
    }

    /**
     * @return array{delimiter: string, encoding: string}
     */
    private function metadata(string $batchId): array
    {
        $raw = Storage::disk(self::DISK)->get(self::PREFIX.$batchId.'.json');
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return [
            'delimiter' => is_array($data) && isset($data['delimiter']) ? (string) $data['delimiter'] : ',',
            'encoding' => is_array($data) && isset($data['encoding']) ? (string) $data['encoding'] : 'UTF-8',
        ];
    }

    /**
     * Solo acepta ids generados por store(): nunca una ruta del navegador.
     */
    private function resolvePath(string $batchId): string
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $batchId)) {
            throw new InvalidArgumentException('Identificador de lote inválido.');
        }

        $path = self::PREFIX.$batchId.'.csv';
        if (! Storage::disk(self::DISK)->exists($path)) {
            throw new InvalidArgumentException('El lote no existe o ya fue procesado.');
        }

        return $path;
    }

    private function assertDelimiter(string $delimiter): void
    {
        if (mb_strlen($delimiter) !== 1 || in_array($delimiter, ["\n", "\r", "\0"], true)) {
            throw new InvalidArgumentException('El delimitador debe ser un único carácter.');
        }
    }

    private function buildResult(string $path, string $delimiter, ?string $cutoffDate): AttendanceImportResult
    {
        $this->assertDelimiter($delimiter);

        $rows = $this->parse($path, $delimiter);
        $rows->shift(); // primera fila: encabezado

        $accepted = collect();
        $rejected = collect();
        $duplicates = collect();

        if ($rows->isEmpty()) {
            return new AttendanceImportResult($accepted, $rejected, $duplicates);
        }

        $workIds = $rows
            ->pluck(self::COL_WORK_ID)
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn (string $value) => ctype_digit($value))
            ->unique()
            ->all();

        $users = User::query()
            ->whereIn('work_id', $workIds)
            ->get()
            ->keyBy(fn (User $user) => (string) $user->work_id);

        $dates = $rows
            ->pluck(self::COL_DATE)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->all();

        $existing = collect();
        if ($dates !== []) {
            $existing = DB::table('attendance_marks')
                ->select(['work_id', 'event_at', 'event_code'])
                ->whereIn('work_id', $workIds)
                ->whereIn('date', $dates)
                ->get()
                ->map(fn ($mark) => $this->key((string) $mark->work_id, (string) $mark->event_at, (string) $mark->event_code))
                ->flip();
        }

        $seen = collect();

        foreach ($rows as $values) {
            $row = $this->makeRow($values, $users, $cutoffDate);

            if ($row->error !== null) {
                $rejected->push($row);

                continue;
            }

            $key = $this->key($row->workId, (string) $row->eventAt, $row->eventCode);
            if ($seen->has($key) || $existing->has($key)) {
                $row->duplicate = true;
                $row->error = 'Marcación duplicada';
                $duplicates->push($row);

                continue;
            }

            $seen->put($key, true);
            $accepted->push($row);
        }

        return new AttendanceImportResult($accepted, $rejected, $duplicates);
    }

    /**
     * @param  array<int, mixed>  $values
     * @param  Collection<string, User>  $users
     */
    private function makeRow(array $values, Collection $users, ?string $cutoffDate): AttendanceCsvRow
    {
        $deviceUser = $this->unquote((string) ($values[self::COL_USER] ?? ''));
        $workId = trim((string) ($values[self::COL_WORK_ID] ?? ''));
        // D1: el valor alternativo es la propia columna de tarjeta, no la de usuario.
        $cardId = $this->unquote((string) ($values[self::COL_CARD] ?? '')) ?: null;
        $date = trim((string) ($values[self::COL_DATE] ?? ''));
        $time = trim((string) ($values[self::COL_TIME] ?? ''));
        $inOut = trim((string) ($values[self::COL_IN_OUT] ?? '')) ?: null;
        $eventCode = trim((string) ($values[self::COL_EVENT] ?? ''));

        $row = new AttendanceCsvRow(
            deviceUser: $deviceUser,
            workId: $workId,
            cardId: $cardId,
            date: $date,
            time: $time,
            inOut: $inOut,
            eventCode: $eventCode,
        );

        if (count($values) < 7) {
            $row->error = 'Fila incompleta';

            return $row;
        }

        if (! ctype_digit($workId) || (int) $workId < 1) {
            $row->error = 'Identificador de trabajador inválido';

            return $row;
        }

        $parsedDate = $this->parseDate($date);
        $parsedTime = $this->parseTime($time);
        if ($parsedDate === null || $parsedTime === null) {
            $row->error = 'Fecha u hora inválidas';

            return $row;
        }

        $eventAt = $parsedDate.' '.$parsedTime;
        if ($cutoffDate !== null && $parsedDate < $cutoffDate) {
            $row->error = 'Fecha anterior al inicio laboral';

            return $row;
        }

        if (! $users->has($workId)) {
            $row->error = 'Trabajador no registrado';

            return $row;
        }

        if ($eventCode === '') {
            $row->error = 'Código de evento ausente';

            return $row;
        }

        $row->eventAt = $eventAt;
        $row->userId = (int) $users->get($workId)->id;

        return $row;
    }

    private function parse(string $path, string $delimiter): Collection
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, (string) Storage::disk(self::DISK)->get($path));
        rewind($handle);

        $rows = collect();
        while (($values = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if ($values === [null] || array_filter($values, fn ($value) => $value !== null && $value !== '') === []) {
                continue;
            }
            $rows->push($values);
        }
        fclose($handle);

        return $rows;
    }

    private function parseDate(string $date): ?string
    {
        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return null;
        }

        return $parsed && $parsed->format('Y-m-d') === $date ? $date : null;
    }

    private function parseTime(string $time): ?string
    {
        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $time);
            } catch (\Throwable) {
                continue;
            }

            if ($parsed && $parsed->format($format) === $time) {
                return $format === 'H:i' ? $time.':00' : $time;
            }
        }

        return null;
    }

    private function unquote(string $value): string
    {
        return str_starts_with($value, "'") ? substr($value, 1) : $value;
    }

    private function key(string $workId, string $eventAt, string $eventCode): string
    {
        return $workId.'|'.$eventAt.'|'.$eventCode;
    }

    private function defaultCutoff(): ?string
    {
        if (! Schema::hasTable('pescolars') || ! Schema::hasColumn('pescolars', 'date_work')) {
            return null;
        }

        $value = DB::table('pescolars')->orderBy('id')->value('date_work');

        return $value ? substr((string) $value, 0, 10) : null;
    }
}
