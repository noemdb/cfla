<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssitHour extends Model
{
    use HasFactory;

    protected $table = 'assit_hours';

    protected $fillable = ['assit_turn_id', 'h', 'm', 'type'];

    protected $casts = ['type' => 'boolean'];

    public function turn(): BelongsTo
    {
        return $this->belongsTo(AssitTurn::class, 'assit_turn_id');
    }

    public function label(): string
    {
        return sprintf(
            '%02d:%02d · %s',
            $this->h,
            $this->m,
            $this->type ? 'Entrada' : 'Salida'
        );
    }
}
