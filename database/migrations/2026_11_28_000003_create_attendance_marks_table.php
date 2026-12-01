<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Fase 2.
 *
 * Tabla nueva y aditiva para las marcaciones del módulo reimplementado.
 * La tabla legacy `assit_attendances` se conserva sin cambios.
 *
 * Identidad del evento: (work_id, event_at, event_code), no el timestamp
 * global del legado (defecto D5).
 *
 * El tipo de la FK se resuelve en runtime: en s2627 users.id es
 * INT UNSIGNED, mientras que en una instalación Laravel 10 estándar es
 * BIGINT UNSIGNED. Así la migración es portable entre entornos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_marks')) {
            return;
        }

        $keyType = $this->usersKeyType();

        Schema::create('attendance_marks', function (Blueprint $table) use ($keyType): void {
            $table->id();
            $table->{$keyType}('user_id')->nullable()->comment('Trabajador resuelto');
            $table->string('work_id', 64)->comment('Identificador del dispositivo');
            $table->string('card_id', 64)->nullable()->comment('Número de tarjeta');
            $table->string('device_user', 64)->nullable()->comment('Usuario del dispositivo');
            $table->date('date');
            $table->time('time');
            $table->dateTime('event_at')->comment('Fecha y hora normalizadas del evento');
            $table->string('timestamp', 32)->nullable()->comment('Marca UNIX del dispositivo (legado)');
            $table->string('in_out', 32)->nullable()->comment('Entrada / salida');
            $table->string('event_code', 32);
            $table->timestamps();

            $table->unique(['work_id', 'event_at', 'event_code'], 'attendance_marks_event_unique');
            $table->index(['work_id', 'date'], 'attendance_marks_worker_date_index');
            $table->index(['date', 'event_code'], 'attendance_marks_date_event_index');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Reversión explícita y confirmada; nunca desde rollback masivo.
        Schema::dropIfExists('attendance_marks');
    }

    private function usersKeyType(): string
    {
        $column = collect(DB::select("SHOW COLUMNS FROM users WHERE Field = 'id'"))->first();
        $type = strtolower((string) ($column->Type ?? 'bigint'));

        return str_contains($type, 'bigint') ? 'unsignedBigInteger' : 'unsignedInteger';
    }
};
