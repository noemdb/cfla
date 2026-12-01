<?php

namespace Tests\Feature\Attendance;

use App\Models\app\Entity\AssitAttendance;
use App\Models\User;
use App\Services\Attendance\ImportAttendanceCsv;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Contrato de la importación: vista previa sin escritura, mapeo correcto de
 * tarjeta (D1), idempotencia por trabajador+evento (D5) y rutas de archivo
 * opacas controladas por el servidor (D4).
 */
class AttendanceImportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function csvFile(string $content, string $delimiter = ','): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('marcajes.csv', $content);
    }

    public function test_preview_parses_rows_without_persisting(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $service = app(ImportAttendanceCsv::class);
        $batchId = $service->store($this->csvFile(
            "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n'CCORTEZ,1024,'T-77,2026-11-20,08:05:00,IN,30038\n"
        ));
        $result = $service->preview($batchId);

        $this->assertCount(1, $result->accepted);
        $this->assertSame('T-77', $result->accepted->first()->cardId);
        $this->assertSame(0, AssitAttendance::where('work_id', '1024')->count());
    }

    public function test_commit_inserts_marks_and_reimport_is_idempotent(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $service = app(ImportAttendanceCsv::class);
        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n'CCORTEZ,1024,T-77,2026-11-20,08:05:00,IN,30038\n";

        $first = $service->commit($service->store($this->csvFile($content)));
        $this->assertSame(1, $first->inserted);

        $second = $service->commit($service->store($this->csvFile($content)));
        $this->assertSame(0, $second->inserted);
        $this->assertSame(1, AssitAttendance::where('work_id', '1024')->count());
    }

    public function test_same_timestamp_for_different_workers_is_not_a_duplicate(): void
    {
        User::factory()->create(['work_id' => 1024]);
        User::factory()->create(['work_id' => 1025]);

        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n"
            . "'CCORTEZ,1024,T-77,2026-11-20,08:05:00,IN,30038\n"
            . "'JPEREZ,1025,T-88,2026-11-20,08:05:00,IN,30038\n";

        $service = app(ImportAttendanceCsv::class);
        $result = $service->commit($service->store($this->csvFile($content)));

        $this->assertSame(2, $result->inserted);
        $this->assertSame(2, AssitAttendance::whereIn('work_id', ['1024', '1025'])->count());
    }

    public function test_unknown_workers_and_dates_before_cutoff_are_rejected(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n"
            . "'CCORTEZ,9999,T-77,2026-11-20,08:05:00,IN,30038\n"
            . "'CCORTEZ,1024,T-77,2020-01-01,08:05:00,IN,30038\n";

        $service = app(ImportAttendanceCsv::class);
        $result = $service->preview(
            $service->store($this->csvFile($content)),
            cutoffDate: '2026-01-01'
        );

        $this->assertCount(0, $result->accepted);
        $this->assertCount(2, $result->rejected);
    }

    public function test_delimiter_is_honoured(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $content = "usuario;work_id;tarjeta;fecha;hora;entrada;codigo\n"
            . "'CCORTEZ;1024;T-77;2026-11-20;08:05:00;IN;30038\n";

        $service = app(ImportAttendanceCsv::class);
        $result = $service->preview(
            $service->store($this->csvFile($content, ';'), delimiter: ';'),
            delimiter: ';'
        );

        $this->assertCount(1, $result->accepted);
        $this->assertSame('1024', $result->accepted->first()->workId);
    }

    public function test_arbitrary_file_paths_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(ImportAttendanceCsv::class)->preview('../../etc/passwd');
    }

    public function test_duplicate_rows_inside_the_same_file_are_counted(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $row = "'CCORTEZ,1024,T-77,2026-11-20,08:05:00,IN,30038\n";
        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n{$row}{$row}";

        $service = app(ImportAttendanceCsv::class);
        $result = $service->preview($service->store($this->csvFile($content)));

        $this->assertCount(1, $result->accepted);
        $this->assertCount(1, $result->duplicates);
    }

    public function test_incomplete_rows_and_invalid_dates_are_rejected(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n"
            . "'CCORTEZ,1024\n"
            . "'CCORTEZ,1024,T-77,fecha-invalida,08:05:00,IN,30038\n";

        $service = app(ImportAttendanceCsv::class);
        $result = $service->preview($service->store($this->csvFile($content)));

        $this->assertCount(2, $result->rejected);
        $this->assertCount(0, $result->accepted);
    }

    public function test_discarded_batch_cannot_be_previewed_again(): void
    {
        $service = app(ImportAttendanceCsv::class);
        $batchId = $service->store($this->csvFile("a,b,c,d,e,f,g\n"));
        $service->discard($batchId);

        $this->expectException(\InvalidArgumentException::class);
        $service->preview($batchId);
    }

    public function test_input_encoding_is_applied_when_storing_the_batch(): void
    {
        User::factory()->create(['work_id' => 1024]);

        $content = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n"
            . "'JOS\xC3\x89,1024,T-77,2026-11-20,08:05:00,IN,30038\n";

        $service = app(ImportAttendanceCsv::class);
        $batchId = $service->store($this->csvFile($content), encoding: 'UTF-8');
        $result = $service->preview($batchId);

        $this->assertCount(1, $result->accepted);
        $this->assertSame('JOSÉ', $result->accepted->first()->deviceUser);
    }
}
