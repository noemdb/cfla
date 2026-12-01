<?php

namespace App\Livewire\Admin\Attendance;

use App\Services\Attendance\ImportAttendanceCsv;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Carga → previsualización → confirmación. El archivo se envía al servicio,
 * que guarda la ruta en servidor; el navegador solo conoce un id de lote.
 */
class ImportComponent extends Component
{
    use WithFileUploads;

    public $file;

    public ?string $batchId = null;

    public string $delimiter = ',';

    public string $encoding = 'UTF-8';

    /** @var array<int, array<string, mixed>> */
    public array $acceptedRows = [];

    /** @var array<int, array<string, mixed>> */
    public array $rejectedRows = [];

    /** @var array<int, array<string, mixed>> */
    public array $duplicateRows = [];

    /** @var array<string, int> */
    public array $counts = [];

    public ?string $message = null;

    public function mount(): void
    {
        Gate::authorize('manage-attendance');
    }

    public function updatedDelimiter(): void
    {
        $this->configurationChanged();
    }

    public function updatedEncoding(): void
    {
        $this->configurationChanged();
    }

    public function generatePreview(): void
    {
        $this->validateOnly('file', [
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $this->clearPreview();
        $this->message = null;

        $this->batchId = app(ImportAttendanceCsv::class)->store(
            $this->file,
            $this->delimiter,
            $this->encoding
        );

        $this->runPreview();
    }

    public function confirm(): void
    {
        if (! $this->batchId) {
            return;
        }

        $result = app(ImportAttendanceCsv::class)->commit($this->batchId);

        $this->message = sprintf(
            'Lote procesado: %d marcaciones insertadas, %d duplicadas y %d rechazadas.',
            $result->inserted,
            $result->duplicates->count(),
            $result->rejected->count()
        );

        $this->batchId = null;
        $this->file = null;
        $this->clearPreview();
    }

    public function cancel(): void
    {
        if ($this->batchId) {
            app(ImportAttendanceCsv::class)->discard($this->batchId);
        }

        $this->batchId = null;
        $this->file = null;
        $this->message = 'Lote descartado; no se registraron marcaciones.';
        $this->clearPreview();
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.admin.attendance.import-component');
    }

    private function runPreview(): void
    {
        $result = app(ImportAttendanceCsv::class)->preview($this->batchId);

        $this->acceptedRows = $result->accepted->map(fn ($row) => $row->toArray())->all();
        $this->rejectedRows = $result->rejected->map(fn ($row) => $row->toArray())->all();
        $this->duplicateRows = $result->duplicates->map(fn ($row) => $row->toArray())->all();
        $this->counts = [
            'accepted' => $result->accepted->count(),
            'rejected' => $result->rejected->count(),
            'duplicates' => $result->duplicates->count(),
            'total' => $result->totalRows(),
        ];
    }

    private function clearPreview(): void
    {
        $this->acceptedRows = [];
        $this->rejectedRows = [];
        $this->duplicateRows = [];
        $this->counts = [];
    }

    private function configurationChanged(): void
    {
        if ($this->batchId) {
            app(ImportAttendanceCsv::class)->discard($this->batchId);
        }

        $this->batchId = null;
        $this->file = null;
        $this->clearPreview();
        $this->message = 'La configuración cambió. Vuelve a seleccionar el archivo.';
    }
}
