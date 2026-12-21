<?php

namespace App\Models;

use App\Enums\MeasurementUnit;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Database\Factories\WeightTrainingSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'exercise_name',
    'set_number',
    'reps',
    'weight',
    'weight_unit',
    'rpe',
    'rest_seconds',
    'performed_at',
    'notes',
])]
class WeightTrainingSet extends Model
{
    /** @use HasFactory<WeightTrainingSetFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'set_number' => 1,
        'weight' => 0,
        'weight_unit' => MeasurementUnit::Kg->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'reps' => 'integer',
            'weight' => 'decimal:2',
            'weight_unit' => MeasurementUnit::class,
            'rpe' => 'decimal:1',
            'rest_seconds' => 'integer',
            'performed_at' => 'datetime',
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
     * @param  Builder<WeightTrainingSet>  $query
     * @return Builder<WeightTrainingSet>
     */
    #[Scope]
    protected function filter(
        Builder $query,
        ?string $exerciseName = null,
        ?string $weightUnit = null,
        ?int $minReps = null,
        ?string $performedFrom = null,
        ?string $performedTo = null,
    ): Builder {
        if ($exerciseName !== null && trim($exerciseName) !== '') {
            $trimmed = trim($exerciseName);
            $query->where('exercise_name', 'like', "%{$trimmed}%");
        }

        if ($weightUnit !== null && $weightUnit !== '') {
            $parsedUnit = MeasurementUnit::tryFrom($weightUnit);

            if ($parsedUnit !== null && $parsedUnit->isWeightUnit()) {
                $query->where('weight_unit', $parsedUnit);
            }
        }

        if ($minReps !== null && $minReps > 0) {
            $query->where('reps', '>=', $minReps);
        }

        if ($performedFrom !== null && trim($performedFrom) !== '') {
            $from = $this->parseDateBoundary(trim($performedFrom), endOfDay: false);

            if ($from !== null) {
                $query->where('performed_at', '>=', $from);
            }
        }

        if ($performedTo !== null && trim($performedTo) !== '') {
            $to = $this->parseDateBoundary(trim($performedTo), endOfDay: true);

            if ($to !== null) {
                $query->where('performed_at', '<=', $to);
            }
        }

        return $query;
    }

    private function parseDateBoundary(string $value, bool $endOfDay): ?CarbonImmutable
    {
        try {
            $parsed = CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return $endOfDay ? $parsed->endOfDay() : $parsed->startOfDay();
        }

        return $parsed;
    }
}
