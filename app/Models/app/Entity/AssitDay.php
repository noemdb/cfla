<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssitDay extends Model
{
    use HasFactory;

    protected $table = 'assit_days';

    protected $fillable = ['assit_week_id', 'name', 'number_day'];

    public function week(): BelongsTo
    {
        return $this->belongsTo(AssitWeek::class, 'assit_week_id');
    }

    public function turns(): HasMany
    {
        return $this->hasMany(AssitTurn::class, 'assit_day_id');
    }
}
