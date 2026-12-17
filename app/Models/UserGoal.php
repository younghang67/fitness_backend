<?php

namespace App\Models;

use App\Enums\GoalDirection;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Enums\MeasurementUnit;
use Database\Factories\UserGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'title',
    'exercise_name',
    'direction',
    'start_value',
    'current_value',
    'target_value',
    'unit',
    'status',
    'target_date',
    'achieved_at',
    'notes',
])]
class UserGoal extends Model
{
    /** @use HasFactory<UserGoalFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => GoalStatus::Active->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GoalType::class,
            'direction' => GoalDirection::class,
            'start_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'target_value' => 'decimal:2',
            'unit' => MeasurementUnit::class,
            'status' => GoalStatus::class,
            'target_date' => 'date',
            'achieved_at' => 'datetime',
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
     * @param  Builder<UserGoal>  $query
     * @return Builder<UserGoal>
     */
    #[Scope]
    protected function ofType(Builder $query, GoalType $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * @param  Builder<UserGoal>  $query
     * @return Builder<UserGoal>
     */
    #[Scope]
    protected function withStatus(Builder $query, GoalStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * @param  Builder<UserGoal>  $query
     * @return Builder<UserGoal>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', GoalStatus::Active);
    }

    /**
     * @param  Builder<UserGoal>  $query
     * @return Builder<UserGoal>
     */
    #[Scope]
    protected function filter(
        Builder $query,
        ?string $type = null,
        ?string $status = null,
        ?string $exerciseName = null,
    ): Builder {
        if ($type !== null && $type !== '') {
            $parsedType = GoalType::tryFrom($type);

            if ($parsedType !== null) {
                $query->where('type', $parsedType);
            }
        }

        if ($status !== null && $status !== '') {
            $parsedStatus = GoalStatus::tryFrom($status);

            if ($parsedStatus !== null) {
                $query->where('status', $parsedStatus);
            }
        }

        if ($exerciseName !== null && trim($exerciseName) !== '') {
            $trimmed = trim($exerciseName);
            $query->where('exercise_name', 'like', "%{$trimmed}%");
        }

        return $query;
    }
}
