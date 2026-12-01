<?php

namespace App\Services\Attendance;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Fila normalizada del CSV del dispositivo biométrico. No persiste por sí sola:
 * la construye ImportAttendanceCsv y la consume la vista de previsualización.
 */
final class AttendanceCsvRow
{
    public function __construct(
        public string $deviceUser,
        public string $workId,
        public ?string $cardId,
        public string $date,
        public string $time,
        public ?string $inOut,
        public string $eventCode,
        public ?string $eventAt = null,
        public ?int $userId = null,
        public ?string $error = null,
        public bool $duplicate = false,
    ) {
    }

    public function eventLabel(): string
    {
        return $this->eventCode === '30038' ? 'Huella Dactilar' : 'Otros';
    }

    public function toArray(): array
    {
        return [
            'device_user' => $this->deviceUser,
            'work_id' => $this->workId,
            'card_id' => $this->cardId,
            'date' => $this->date,
            'time' => $this->time,
            'in_out' => $this->inOut,
            'event_code' => $this->eventCode,
            'event_label' => $this->eventLabel(),
            'event_at' => $this->eventAt,
            'error' => $this->error,
            'duplicate' => $this->duplicate,
        ];
    }
}
