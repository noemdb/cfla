<?php

namespace App\Models\app\Entity;

use App\Models\sys\Rol;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * PLAN-ASISTENCIA-001 · Fases 3 y 4.
 * Horario laboral. La tabla es la existente en s2627; no se crea ni se altera.
 */
class AssitSchedule extends Model
{
    use HasFactory;

    protected $table = 'assit_schedules';

    protected $fillable = [
        'name', 'number_turn', 'description', 'observations', 'frecuency', 'status',
    ];

    public function weeks(): HasMany
    {
        return $this->hasMany(AssitWeek::class);
    }

    public function active(): bool
    {
        return $this->status === 'true';
    }

    public static function options(): Collection
    {
        return static::query()->where('status', 'true')->orderBy('name')->pluck('name', 'id');
    }

    /**
     * Trabajadores con rol vigente, apto para asistencia y con este horario.
     * Una sola definición compartida por asignación y reportes (defecto D19).
     */
    public function assignedWorkers(): Collection
    {
        $today = Carbon::today()->toDateString();

        return Rol::query()
            ->join('users', 'users.id', '=', 'rols.user_id')
            ->where('rols.assit_schedule_id', $this->id)
            ->where('rols.status_schedule', true)
            ->where('rols.group', 'imployeds')
            ->whereDate('rols.finicial', '<=', $today)
            ->whereDate('rols.ffinal', '>=', $today)
            ->whereNotNull('users.work_id')
            ->select('users.*', 'rols.id as rol_id', 'rols.cargo_id', 'rols.area')
            ->orderBy('rols.area')
            ->get();
    }
}
