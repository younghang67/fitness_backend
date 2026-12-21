<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateExercise extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'template_id',
        'day_number',
        'exercise_id',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PlanTemplate, $this>
     */
    public function planTemplate(): BelongsTo
    {
        return $this->belongsTo(PlanTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<PlanTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(PlanTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
