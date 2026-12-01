<?php

namespace App\Livewire\Admin\Attendance;

use App\Models\app\Entity\AssitDay;
use App\Models\app\Entity\AssitHour;
use App\Models\app\Entity\AssitSchedule;
use App\Models\app\Entity\AssitTurn;
use App\Models\app\Entity\AssitWeek;
use App\Models\sys\Cargo;
use App\Models\sys\Rol;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * PLAN-ASISTENCIA-001 · Fase 3.
 *
 * CRUD de la jerarquía horario → semana → día → turno → hora y asignación
 * del horario al rol laboral vigente. No revive los componentes vacíos ni
 * las vistas huérfanas del legado (D13–D19).
 */
class ScheduleComponent extends Component
{
    public $schedules = [];

    public ?int $selectedScheduleId = null;

    /** @var array<string, mixed>|null */
    public ?array $tree = null;

    public string $name = '';

    public int $number_turn = 1;

    public string $description = '';

    public ?string $observations = null;

    public string $frecuency = 'SEMANAL';

    public string $status = 'true';

    public ?int $editingScheduleId = null;

    public string $weekName = '';

    public int $weekNumber = 1;

    public string $dayName = '';

    public int $dayNumber = 1;

    public ?int $selectedWeekId = null;

    public string $turnName = '';

    public int $turnNumber = 1;

    public ?int $selectedDayId = null;

    public int $hourH = 8;

    public int $hourM = 0;

    public bool $hourType = true;

    public ?int $selectedTurnId = null;

    public $workers = [];

    public ?int $workerRolId = null;

    public ?int $workerScheduleId = null;

    public function mount(): void
    {
        Gate::authorize('manage-attendance');
        $this->loadSchedules();

        if ($this->schedules !== []) {
            $this->selectSchedule((int) $this->schedules[0]['id']);
        }

        $this->loadWorkers();
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.admin.attendance.schedule-component', [
            'cargos' => Cargo::options(),
        ]);
    }

    public function selectSchedule(int $id): void
    {
        $schedule = AssitSchedule::with('weeks.days.turns.hours')->findOrFail($id);

        $this->selectedScheduleId = $id;
        $this->name = $schedule->name;
        $this->number_turn = (int) $schedule->number_turn;
        $this->description = (string) $schedule->description;
        $this->observations = $schedule->observations;
        $this->frecuency = $schedule->frecuency;
        $this->status = $schedule->status;
        $this->editingScheduleId = $id;
        $this->tree = $schedule->toArray();
        $this->selectedWeekId = $schedule->weeks->first()?->id;
        $this->selectedDayId = $schedule->weeks->first()?->days->first()?->id;
        $this->selectedTurnId = $schedule->weeks->first()?->days->first()?->turns->first()?->id;
    }

    public function newSchedule(): void
    {
        $this->reset([
            'name', 'description', 'observations', 'number_turn', 'frecuency', 'status',
            'editingScheduleId', 'selectedScheduleId', 'tree',
        ]);
        $this->number_turn = 1;
        $this->frecuency = 'SEMANAL';
        $this->status = 'true';
    }

    public function saveSchedule(): void
    {
        $this->validate([
            'name' => 'required|string|min:3|max:191',
            'number_turn' => 'required|integer|min:1|max:4',
            'description' => 'required|string',
            'observations' => 'nullable|string',
            'frecuency' => 'required|in:SEMANAL,QUINCENAL,MENSUAL',
            'status' => 'required|in:true,false',
        ]);

        $data = [
            'name' => $this->name,
            'number_turn' => $this->number_turn,
            'description' => $this->description,
            'observations' => $this->observations,
            'frecuency' => $this->frecuency,
            'status' => $this->status,
        ];

        $schedule = $this->editingScheduleId
            ? AssitSchedule::findOrFail($this->editingScheduleId)
            : AssitSchedule::create($data);

        if ($this->editingScheduleId) {
            $schedule->update($data);
        }

        $this->loadSchedules();
        $this->selectSchedule($schedule->id);
    }

    /** Baja lógica: conserva el histórico y evita las cascadas del legado. */
    public function toggleStatus(int $id): void
    {
        $schedule = AssitSchedule::findOrFail($id);
        $schedule->update(['status' => $schedule->status === 'true' ? 'false' : 'true']);

        $this->loadSchedules();
        if ($this->selectedScheduleId === $id) {
            $this->selectSchedule($id);
        }
    }

    public function addWeek(): void
    {
        $this->validate([
            'weekName' => 'required|string|min:2|max:191',
            'weekNumber' => 'required|integer|min:1|max:5',
        ]);

        AssitWeek::create([
            'assit_schedule_id' => $this->selectedScheduleId,
            'name' => $this->weekName,
            'number_week' => $this->weekNumber,
        ]);

        $this->reset(['weekName']);
        $this->selectSchedule($this->selectedScheduleId);
    }

    public function addDay(): void
    {
        $this->validate([
            'selectedWeekId' => 'required|exists:assit_weeks,id',
            'dayName' => 'required|string|min:2|max:191',
            'dayNumber' => 'required|integer|min:1|max:7',
        ]);

        AssitDay::create([
            'assit_week_id' => $this->selectedWeekId,
            'name' => $this->dayName,
            'number_day' => $this->dayNumber,
        ]);

        $this->reset(['dayName']);
        $this->selectSchedule($this->selectedScheduleId);
    }

    public function addTurn(): void
    {
        $this->validate([
            'selectedDayId' => 'required|exists:assit_days,id',
            'turnName' => 'required|string|min:2|max:191',
            'turnNumber' => 'required|integer|min:1|max:4',
        ]);

        AssitTurn::create([
            'assit_day_id' => $this->selectedDayId,
            'name' => $this->turnName,
            'number' => $this->turnNumber,
        ]);

        $this->reset(['turnName']);
        $this->selectSchedule($this->selectedScheduleId);
    }

    public function addHour(): void
    {
        $this->validate([
            'selectedTurnId' => 'required|exists:assit_turns,id',
            'hourH' => 'required|integer|min:0|max:23',
            'hourM' => 'required|integer|min:0|max:59',
            'hourType' => 'required|boolean',
        ]);

        AssitHour::create([
            'assit_turn_id' => $this->selectedTurnId,
            'h' => $this->hourH,
            'm' => $this->hourM,
            'type' => $this->hourType,
        ]);

        $this->selectSchedule($this->selectedScheduleId);
    }

    public function assignWorker(): void
    {
        $this->validate([
            'workerRolId' => 'required|exists:rols,id',
            'workerScheduleId' => 'required|exists:assit_schedules,id',
        ]);

        $rol = Rol::findOrFail($this->workerRolId);
        $rol->update(['assit_schedule_id' => $this->workerScheduleId]);

        $this->loadWorkers();
    }

    private function loadSchedules(): void
    {
        $this->schedules = AssitSchedule::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'number_turn'])
            ->toArray();
    }

    private function loadWorkers(): void
    {
        $this->workers = Rol::query()
            ->join('users', 'users.id', '=', 'rols.user_id')
            ->where('rols.status_schedule', true)
            ->where('rols.group', 'imployeds')
            ->whereNotNull('users.work_id')
            ->select('rols.id as rol_id', 'users.id as user_id', 'users.username', 'users.work_id', 'rols.assit_schedule_id')
            ->orderBy('users.username')
            ->get()
            ->toArray();
    }
}
