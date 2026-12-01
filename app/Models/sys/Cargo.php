<?php

namespace App\Models\sys;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * PLAN-ASISTENCIA-001 · Fase 4. Catálogo de cargos usado como filtro.
 * La tabla `cargos` ya existe en s2627; este modelo es solo de lectura.
 */
class Cargo extends Model
{
    use HasFactory;

    protected $table = 'cargos';

    protected $fillable = ['name', 'descripcion', 'observation', 'status'];

    public static function options(): Collection
    {
        return static::query()->where('status', 'true')->orderBy('name')->pluck('name', 'id');
    }
}
