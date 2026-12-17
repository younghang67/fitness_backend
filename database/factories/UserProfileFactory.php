<?php

namespace Database\Factories;

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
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
            'date_of_birth' => fake()->dateTimeBetween('-55 years', '-18 years')->format('Y-m-d'),
            'height_cm' => fake()->randomFloat(2, 150, 200),
            'weight_kg' => fake()->randomFloat(2, 50, 110),
            'body_fat_percentage' => fake()->optional(0.7)->randomFloat(2, 10, 32),
            'gender' => fake()->randomElement(Gender::cases()),
            'activity_level' => fake()->randomElement(ActivityLevel::cases()),
            'experience_level' => fake()->randomElement(ExperienceLevel::cases()),
        ];
    }
}
