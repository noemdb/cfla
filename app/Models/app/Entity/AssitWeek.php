<?php

namespace App\Models\app\Entity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssitWeek extends Model
{
    use HasFactory;

    protected $table = 'assit_weeks';

    protected $fillable = ['assit_schedule_id', 'name', 'number_week'];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssitSchedule::class, 'assit_schedule_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(AssitDay::class, 'assit_week_id');
    }
}
