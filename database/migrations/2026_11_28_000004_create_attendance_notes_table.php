<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Fase 5.
 *
 * Permisos y observaciones de asistencia: registros informativos asociados a
 * un trabajador y a una fecha/rango horario. No modifican marcaciones ni
 * generan ausencias. Tabla nueva y aditiva.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_notes')) {
            return;
        }

        Schema::create('attendance_notes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id')->comment('Trabajador');
            $table->date('date');
            $table->time('time_start')->nullable();
            $table->time('time_end')->nullable();
            $table->string('type', 20)->comment('PERMISO u OBSERVACION');
            $table->text('description');
            $table->unsignedInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_id', 'date'], 'attendance_notes_worker_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_notes');
    }
};
