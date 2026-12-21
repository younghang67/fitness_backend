<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FitnessPlan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'plan_template_id',
        'name',
        'experience_level',
        'equipment',
        'free_time',
        'days_per_week',
        'bmi',
        'needs_low_impact',
        'bmr',
        'tdee',
        'target_calories',
        'protein_grams',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_per_week' => 'integer',
            'bmi' => 'float',
            'needs_low_impact' => 'boolean',
            'bmr' => 'integer',
            'tdee' => 'integer',
            'target_calories' => 'integer',
            'protein_grams' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PlanTemplate, $this>
     */
    public function planTemplate(): BelongsTo
    {
        return $this->belongsTo(PlanTemplate::class);
    }

    /**
     * @return HasMany<PlanDay, $this>
     */
    public function days(): HasMany
    {
        return $this->hasMany(PlanDay::class)->orderBy('day_number');
    }
}
