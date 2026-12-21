<?php

namespace App\Services;

use App\Enums\GoalDirection;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\WeightTrainingSet;
use Illuminate\Support\Str;

class GoalProgressService
{
    public function __construct(
        private FitnessMetricsService $metrics,
    ) {}

    public function inferDirection(float $startValue, float $targetValue): GoalDirection
    {
        if ($targetValue < $startValue) {
            return GoalDirection::Decrease;
        }

        return GoalDirection::Increase;
    }

    public function isAchieved(GoalDirection $direction, float $currentValue, float $targetValue): bool
    {
        return match ($direction) {
            GoalDirection::Increase => $currentValue >= $targetValue,
            GoalDirection::Decrease => $currentValue <= $targetValue,
        };
    }

    public function calculateProgressPercentage(
        GoalDirection $direction,
        float $startValue,
        float $currentValue,
        float $targetValue,
    ): float {
        $totalDistance = match ($direction) {
            GoalDirection::Increase => $targetValue - $startValue,
            GoalDirection::Decrease => $startValue - $targetValue,
        };

        if ($totalDistance <= 0.0) {
            return $this->isAchieved($direction, $currentValue, $targetValue) ? 100.0 : 0.0;
        }

        $completedDistance = match ($direction) {
            GoalDirection::Increase => $currentValue - $startValue,
            GoalDirection::Decrease => $startValue - $currentValue,
        };

        $percentage = ($completedDistance / $totalDistance) * 100;

        return round(max(0.0, min(100.0, $percentage)), 2);
    }

    public function calculateRemainingValue(
        GoalDirection $direction,
        float $currentValue,
        float $targetValue,
    ): float {
        $remaining = match ($direction) {
            GoalDirection::Increase => $targetValue - $currentValue,
            GoalDirection::Decrease => $currentValue - $targetValue,
        };

        return round(max(0.0, $remaining), 2);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForCreate(User $user, array $data): array
    {
        $type = $data['type'] instanceof GoalType ? $data['type'] : GoalType::from((string) $data['type']);
        $unit = isset($data['unit'])
            ? ($data['unit'] instanceof MeasurementUnit ? $data['unit'] : MeasurementUnit::from((string) $data['unit']))
            : MeasurementUnit::Kg;

        if (! isset($data['start_value']) && $type === GoalType::Weight) {
            $profileWeightKg = $user->profile?->weight_kg;

            if ($profileWeightKg !== null) {
                $data['start_value'] = $this->metrics->convertWeightFromKg((float) $profileWeightKg, $unit);
            }
        }

        $startValue = (float) $data['start_value'];
        $currentValue = array_key_exists('current_value', $data) && $data['current_value'] !== null
            ? (float) $data['current_value']
            : $startValue;
        $targetValue = (float) $data['target_value'];

        $direction = isset($data['direction'])
            ? ($data['direction'] instanceof GoalDirection ? $data['direction'] : GoalDirection::from((string) $data['direction']))
            : $this->inferDirection($startValue, $targetValue);

        $status = isset($data['status'])
            ? ($data['status'] instanceof GoalStatus ? $data['status'] : GoalStatus::from((string) $data['status']))
            : GoalStatus::Active;

        $achievedAt = null;

        if ($status === GoalStatus::Active && $this->isAchieved($direction, $currentValue, $targetValue)) {
            $status = GoalStatus::Achieved;
            $achievedAt = now();
        } elseif ($status === GoalStatus::Achieved) {
            $achievedAt = now();
        }

        $data['type'] = $type;
        $data['unit'] = $unit;
        $data['start_value'] = $startValue;
        $data['current_value'] = $currentValue;
        $data['target_value'] = $targetValue;
        $data['direction'] = $direction;
        $data['status'] = $status;
        $data['achieved_at'] = $achievedAt;

        if ($type === GoalType::Weight) {
            $data['exercise_name'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForUpdate(UserGoal $goal, array $data): array
    {
        $type = isset($data['type'])
            ? ($data['type'] instanceof GoalType ? $data['type'] : GoalType::from((string) $data['type']))
            : $goal->type;

        $startValue = array_key_exists('start_value', $data) ? (float) $data['start_value'] : (float) $goal->start_value;
        $currentValue = array_key_exists('current_value', $data) ? (float) $data['current_value'] : (float) $goal->current_value;
        $targetValue = array_key_exists('target_value', $data) ? (float) $data['target_value'] : (float) $goal->target_value;

        if (isset($data['direction'])) {
            $direction = $data['direction'] instanceof GoalDirection
                ? $data['direction']
                : GoalDirection::from((string) $data['direction']);
        } elseif (array_key_exists('start_value', $data) || array_key_exists('target_value', $data)) {
            $direction = $this->inferDirection($startValue, $targetValue);
        } else {
            $direction = $goal->direction;
        }

        $statusProvided = array_key_exists('status', $data) && $data['status'] !== null;
        $status = $statusProvided
            ? ($data['status'] instanceof GoalStatus ? $data['status'] : GoalStatus::from((string) $data['status']))
            : $goal->status;

        $achievedAt = $goal->achieved_at;

        if (! $statusProvided || in_array($status, [GoalStatus::Active, GoalStatus::Achieved], true)) {
            $achieved = $this->isAchieved($direction, $currentValue, $targetValue);

            if ($status === GoalStatus::Active && $achieved) {
                $status = GoalStatus::Achieved;
                $achievedAt = now();
            } elseif ($status === GoalStatus::Achieved && ! $achieved && ! $statusProvided) {
                $status = GoalStatus::Active;
                $achievedAt = null;
            } elseif ($status === GoalStatus::Achieved && $achievedAt === null) {
                $achievedAt = now();
            } elseif ($status === GoalStatus::Active) {
                $achievedAt = null;
            }
        } else {
            $achievedAt = null;
        }

        $data['direction'] = $direction;
        $data['status'] = $status;
        $data['achieved_at'] = $achievedAt;

        if ($type === GoalType::Weight) {
            $data['exercise_name'] = null;
        }

        return $data;
    }

    public function syncWeightGoalsForUser(User $user, float $weightKg): int
    {
        $syncedCount = 0;

        $user->goals()
            ->ofType(GoalType::Weight)
            ->active()
            ->each(function (UserGoal $goal) use ($weightKg, &$syncedCount): void {
                $convertedWeight = $this->metrics->convertWeightFromKg($weightKg, $goal->unit);
                $attributes = $this->prepareForUpdate($goal, [
                    'current_value' => $convertedWeight,
                ]);

                $goal->update($attributes);
                $syncedCount++;
            });

        return $syncedCount;
    }

    public function syncPersonalRecordGoalsForSet(User $user, WeightTrainingSet $set): int
    {
        $syncedCount = 0;
        $normalizedExerciseName = Str::lower(trim($set->exercise_name));

        $user->goals()
            ->ofType(GoalType::PersonalRecord)
            ->active()
            ->whereRaw('LOWER(TRIM(exercise_name)) = ?', [$normalizedExerciseName])
            ->each(function (UserGoal $goal) use ($set, &$syncedCount): void {
                if ($goal->direction !== GoalDirection::Increase) {
                    return;
                }

                $recordedValue = null;

                if ($goal->unit === MeasurementUnit::Reps) {
                    $recordedValue = (float) $set->reps;
                } elseif ($goal->unit->isWeightUnit() && (float) $set->weight > 0.0) {
                    $recordedValue = $this->metrics->convertWeight(
                        (float) $set->weight,
                        $set->weight_unit,
                        $goal->unit,
                    );
                }

                if ($recordedValue === null || $recordedValue <= (float) $goal->current_value) {
                    return;
                }

                $attributes = $this->prepareForUpdate($goal, [
                    'current_value' => $recordedValue,
                ]);

                $goal->update($attributes);
                $syncedCount++;
            });

        return $syncedCount;
    }

    /**
     * @return array{progress_percentage: float, remaining_value: float, is_achieved: bool}
     */
    public function summaryForGoal(UserGoal $goal): array
    {
        $start = (float) $goal->start_value;
        $current = (float) $goal->current_value;
        $target = (float) $goal->target_value;

        return [
            'progress_percentage' => $this->calculateProgressPercentage($goal->direction, $start, $current, $target),
            'remaining_value' => $this->calculateRemainingValue($goal->direction, $current, $target),
            'is_achieved' => $this->isAchieved($goal->direction, $current, $target),
        ];
    }
}
