<?php

namespace Database\Factories;

use App\Enums\GoalDirection;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\UserGoal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserGoal>
 */
class UserGoalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => GoalType::Weight,
            'title' => 'Target Body Weight',
            'exercise_name' => null,
            'direction' => GoalDirection::Decrease,
            'start_value' => 85.00,
            'current_value' => 82.00,
            'target_value' => 75.00,
            'unit' => MeasurementUnit::Kg,
            'status' => GoalStatus::Active,
            'target_date' => now()->addMonths(3)->toDateString(),
            'achieved_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function weightGoal(
        float $start = 85.0,
        float $current = 82.0,
        float $target = 75.0,
        MeasurementUnit $unit = MeasurementUnit::Kg,
    ): static {
        return $this->state(fn (array $attributes) => [
            'type' => GoalType::Weight,
            'title' => sprintf('Reach %.1f %s', $target, $unit->value),
            'exercise_name' => null,
            'direction' => $target < $start ? GoalDirection::Decrease : GoalDirection::Increase,
            'start_value' => $start,
            'current_value' => $current,
            'target_value' => $target,
            'unit' => $unit,
        ]);
    }

    public function personalRecord(
        string $exerciseName = 'Bench Press',
        float $start = 80.0,
        float $current = 90.0,
        float $target = 100.0,
        MeasurementUnit $unit = MeasurementUnit::Kg,
    ): static {
        return $this->state(fn (array $attributes) => [
            'type' => GoalType::PersonalRecord,
            'title' => sprintf('%s %.1f %s PR', $exerciseName, $target, $unit->value),
            'exercise_name' => $exerciseName,
            'direction' => $target < $start ? GoalDirection::Decrease : GoalDirection::Increase,
            'start_value' => $start,
            'current_value' => $current,
            'target_value' => $target,
            'unit' => $unit,
        ]);
    }

    public function achieved(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_value' => $attributes['target_value'],
            'status' => GoalStatus::Achieved,
            'achieved_at' => now(),
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GoalStatus::Paused,
            'achieved_at' => null,
        ]);
    }

    public function abandoned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GoalStatus::Abandoned,
            'achieved_at' => null,
        ]);
    }
}
