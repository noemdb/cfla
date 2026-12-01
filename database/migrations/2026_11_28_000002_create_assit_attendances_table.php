<?php

use Illuminate\Database\Migrations\Migration;

/**
 * PLAN-ASISTENCIA-001 · Fase 2 (verificación de esquema real).
 *
 * En la BD de producción `assit_attendances` YA EXISTE con el esquema legacy
 * (timestamp varchar UNIQUE global). No se crea, altera ni migra esa tabla:
 * el módulo nuevo escribe en `attendance_marks` (migración 000003), dejando
 * el histórico intacto y evitando el defecto D5 sin cambios destructivos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intencionalmente vacía: la tabla legacy se conserva tal cual.
    }

    public function down(): void
    {
        // Nada que reversar.
    }
};
