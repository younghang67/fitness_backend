<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanDay extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'fitness_plan_id',
        'day_number',
        'name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<FitnessPlan, $this>
     */
    public function fitnessPlan(): BelongsTo
    {
        return $this->belongsTo(FitnessPlan::class);
    }

    /**
     * @return HasMany<PlanExercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(PlanExercise::class)->orderBy('sort_order');
    }
}
