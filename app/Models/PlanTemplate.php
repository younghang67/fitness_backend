<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanTemplate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'experience_level',
        'equipment',
        'days_per_week',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_per_week' => 'integer',
        ];
    }

    /**
     * @return HasMany<TemplateExercise, $this>
     */
    public function templateExercises(): HasMany
    {
        return $this->hasMany(TemplateExercise::class, 'template_id')
            ->orderBy('day_number')
            ->orderBy('sort_order');
    }

    /**
     * @return HasMany<FitnessPlan, $this>
     */
    public function fitnessPlans(): HasMany
    {
        return $this->hasMany(FitnessPlan::class);
    }
}
