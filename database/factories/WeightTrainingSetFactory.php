<?php

namespace Database\Factories;

use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\WeightTrainingSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeightTrainingSet>
 */
class WeightTrainingSetFactory extends Factory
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
            'exercise_name' => fake()->randomElement([
                'Bench Press',
                'Back Squat',
                'Deadlift',
                'Overhead Press',
                'Barbell Row',
            ]),
            'set_number' => fake()->numberBetween(1, 5),
            'reps' => fake()->numberBetween(5, 12),
            'weight' => fake()->randomFloat(2, 20, 140),
            'weight_unit' => MeasurementUnit::Kg,
            'rpe' => fake()->optional()->randomFloat(1, 6, 9.5),
            'rest_seconds' => fake()->optional()->randomElement([60, 90, 120, 180]),
            'performed_at' => now(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function exercise(
        string $exerciseName,
        int $reps = 8,
        float $weight = 80.0,
        MeasurementUnit $unit = MeasurementUnit::Kg,
        int $setNumber = 1,
    ): static {
        return $this->state(fn (array $attributes) => [
            'exercise_name' => $exerciseName,
            'set_number' => $setNumber,
            'reps' => $reps,
            'weight' => $weight,
            'weight_unit' => $unit,
        ]);
    }

    public function bodyweight(string $exerciseName = 'Pull-ups', int $reps = 10, int $setNumber = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'exercise_name' => $exerciseName,
            'set_number' => $setNumber,
            'reps' => $reps,
            'weight' => 0.0,
            'weight_unit' => MeasurementUnit::Kg,
        ]);
    }
}
