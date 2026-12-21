<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanExercise extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'plan_day_id',
        'exercise_id',
        'sort_order',
        'rounds',
        'work_sec',
        'rest_sec',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'rounds' => 'integer',
            'work_sec' => 'integer',
            'rest_sec' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PlanDay, $this>
     */
    public function planDay(): BelongsTo
    {
        return $this->belongsTo(PlanDay::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
