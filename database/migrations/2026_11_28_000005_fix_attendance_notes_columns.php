<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Fase 5 (corrección de esquema).
 *
 * La migración 000004 se ejecutó parcialmente en s2627: `users.id` es
 * INT UNSIGNED, por lo que la FK con BIGINT falló y la tabla quedó sin
 * índices. Esta migración corrige los tipos y añade el índice, sin borrar
 * ni recrear la tabla (está vacía).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_notes')) {
            return;
        }

        $userColumn = DB::select("SHOW COLUMNS FROM attendance_notes WHERE Field = 'user_id'");
        if ($userColumn && str_contains(strtolower($userColumn[0]->Type), 'bigint')) {
            DB::statement('ALTER TABLE attendance_notes MODIFY user_id INT UNSIGNED NOT NULL, MODIFY created_by INT UNSIGNED NULL');
        }

        $indexes = collect(DB::select('SHOW INDEX FROM attendance_notes'))->pluck('Key_name')->all();
        if (! in_array('attendance_notes_worker_date_index', $indexes, true)) {
            Schema::table('attendance_notes', function (Blueprint $table): void {
                $table->index(['user_id', 'date'], 'attendance_notes_worker_date_index');
            });
        }
    }

    public function down(): void
    {
        // Corrección aditiva: no se revierte para no dejar la tabla sin índice.
    }
};
