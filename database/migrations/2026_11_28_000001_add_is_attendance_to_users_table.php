<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Fase 1.
 *
 * Habilita el acceso dedicado al módulo de asistencia, independiente de los
 * roles laborales en `rols` y de los flags administrativos existentes.
 * Aditiva y conservadora: todos los usuarios actuales quedan sin el flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_attendance')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_attendance')
                    ->default(false)
                    ->after('is_student');
            });
        }
    }

    public function down(): void
    {
        // Solo se ejecutaría mediante una migración reversa explícita;
        // nunca se invoca migrate:rollback sobre la BD de producción.
        if (Schema::hasColumn('users', 'is_attendance')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('is_attendance');
            });
        }
    }
};
