<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * PLAN-ASISTENCIA-001 · Fase 5. Registro informativo, sin efecto en marcaciones.
 */
class AttendanceNote extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'attendance_notes';

    protected $fillable = [
        'user_id', 'date', 'time_start', 'time_end', 'type', 'description', 'created_by',
    ];

    protected $casts = ['date' => 'date:Y-m-d'];

    public function worker(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function rangeLabel(): string
    {
        if (! $this->time_start && ! $this->time_end) {
            return 'Día completo';
        }

        return sprintf('%s – %s', $this->time_start ?? '—', $this->time_end ?? '—');
    }
}
