<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssitTurn extends Model
{
    use HasFactory;

    protected $table = 'assit_turns';

    protected $fillable = ['assit_day_id', 'name', 'number'];

    public function day(): BelongsTo
    {
        return $this->belongsTo(AssitDay::class, 'assit_day_id');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(AssitHour::class, 'assit_turn_id');
    }
}
