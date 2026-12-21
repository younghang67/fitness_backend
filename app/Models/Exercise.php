<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'muscle_group',
        'equipment',
        'impact_level',
        'safe_alternative_id',
    ];

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function safeAlternative(): BelongsTo
    {
        return $this->belongsTo(self::class, 'safe_alternative_id');
    }

    /**
     * @return HasMany<TemplateExercise, $this>
     */
    public function templateExercises(): HasMany
    {
        return $this->hasMany(TemplateExercise::class);
    }

    /**
     * @return HasMany<PlanExercise, $this>
     */
    public function planExercises(): HasMany
    {
        return $this->hasMany(PlanExercise::class);
    }
}
