<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Marcación biométrica. El modelo expone la lectura de los reportes; la
 * escritura se hace exclusivamente desde el servicio de importación.
 */
class AssitAttendance extends Model
{
    use HasFactory;

    protected $table = 'attendance_marks';

    protected $fillable = [
        'user_id',
        'work_id',
        'card_id',
        'device_user',
        'date',
        'time',
        'event_at',
        'timestamp',
        'in_out',
        'event_code',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'event_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function getEventLabelAttribute(): string
    {
        return $this->event_code === '30038' ? 'Huella Dactilar' : 'Otros';
    }
}
