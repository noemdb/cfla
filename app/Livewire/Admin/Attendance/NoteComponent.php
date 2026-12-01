<?php

namespace App\Livewire\Admin\Attendance;

use App\Models\app\Entity\AttendanceNote;
use App\Models\User;
use App\Services\Binnacle;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * PLAN-ASISTENCIA-001 · Fase 5.
 *
 * Permisos y observaciones informativos. Puede registrarlos cualquier usuario
 * con acceso al módulo (admin o is_attendance), sin aprobación previa pero con
 * auditoría de cada alta y anulación.
 */
class NoteComponent extends Component
{
    public $notes = [];

    public $workers = [];

    public ?int $user_id = null;

    public ?string $date = null;

    public ?string $time_start = null;

    public ?string $time_end = null;

    public string $type = 'PERMISO';

    public string $description = '';

    public function mount(): void
    {
        Gate::authorize('manage-attendance');
        $this->loadWorkers();
        $this->loadNotes();
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.admin.attendance.note-component');
    }

    public function create(): void
    {
        $this->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'time_start' => 'nullable|date_format:H:i',
            'time_end' => 'nullable|date_format:H:i|after:time_start',
            'type' => 'required|in:PERMISO,OBSERVACION',
            'description' => 'required|string|min:3|max:1000',
        ]);

        $note = AttendanceNote::create([
            'user_id' => $this->user_id,
            'date' => $this->date,
            'time_start' => $this->time_start,
            'time_end' => $this->time_end,
            'type' => $this->type,
            'description' => $this->description,
            'created_by' => auth()->id(),
        ]);

        Binnacle::log('attendance_note_created', [
            'category' => 'user_action',
            'title' => 'Registro de asistencia creado',
            'description' => sprintf('%s para %s (%s)', $this->type, optional($note->worker)->username, $this->date),
            'subject' => $note->worker,
            'metadata' => [
                'note_id' => $note->id,
                'type' => $this->type,
                'date' => $this->date,
                'actor_id' => auth()->id(),
            ],
        ]);

        $this->reset(['date', 'time_start', 'time_end', 'description']);
        $this->type = 'PERMISO';
        $this->loadNotes();
    }

    public function annul(int $id): void
    {
        $note = AttendanceNote::findOrFail($id);
        $note->delete();

        Binnacle::log('attendance_note_annulled', [
            'category' => 'user_action',
            'title' => 'Registro de asistencia anulado',
            'description' => sprintf('Se anuló el registro %d de %s', $note->id, optional($note->worker)->username),
            'subject' => $note->worker,
            'metadata' => [
                'note_id' => $note->id,
                'actor_id' => auth()->id(),
            ],
        ]);

        $this->loadNotes();
    }

    private function loadWorkers(): void
    {
        $this->workers = User::query()
            ->whereNotNull('work_id')
            ->orderBy('username')
            ->limit(500)
            ->pluck('username', 'id')
            ->toArray();
    }

    private function loadNotes(): void
    {
        $this->notes = AttendanceNote::query()
            ->with(['worker', 'author'])
            ->orderByDesc('date')
            ->limit(200)
            ->get()
            ->map(fn (AttendanceNote $note) => [
                'id' => $note->id,
                'worker' => $note->worker?->username,
                'date' => $note->date->format('Y-m-d'),
                'range' => $note->rangeLabel(),
                'type' => $note->type,
                'description' => $note->description,
                'author' => $note->author?->username,
            ])
            ->all();
    }
}
