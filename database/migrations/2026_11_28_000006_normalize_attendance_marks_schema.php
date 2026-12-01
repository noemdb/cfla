<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Corrección de esquema (entornos parcialmente migrados).
 *
 * En s2627 la migración 000003 falló al crear la FK (BIGINT vs INT UNSIGNED)
 * y la tabla quedó creada sin la restricción. En lat72 ocurrió lo mismo.
 * Esta migración normaliza el tipo y añade la FK/índices sin borrar datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_marks')) {
            return;
        }

        $users = collect(DB::select("SHOW COLUMNS FROM users WHERE Field = 'id'"))->first();
        $marks = collect(DB::select("SHOW COLUMNS FROM attendance_marks WHERE Field = 'user_id'"))->first();

        $usersBig = str_starts_with(strtolower((string) ($users->Type ?? 'bigint')), 'bigint');
        $marksBig = str_starts_with(strtolower((string) ($marks->Type ?? 'bigint')), 'bigint');

        if ($marks && $usersBig !== $marksBig) {
            DB::statement(sprintf(
                'ALTER TABLE attendance_marks MODIFY user_id %s UNSIGNED NULL',
                $usersBig ? 'BIGINT' : 'INT'
            ));
        }

        $foreignKeys = collect(DB::select(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance_marks'
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        ))->pluck('CONSTRAINT_NAME')->all();

        if (! in_array('attendance_marks_user_id_foreign', $foreignKeys, true)) {
            Schema::table('attendance_marks', function (Blueprint $table): void {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Corrección aditiva: no se revierte.
    }
};
