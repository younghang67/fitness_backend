<?php

namespace Database\Seeders;

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;

class UserProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()
            ->doesntHave('profile')
            ->each(function (User $user): void {
                UserProfile::factory()->for($user)->create([
                    'gender' => Gender::Male,
                    'activity_level' => ActivityLevel::ModeratelyActive,
                    'experience_level' => ExperienceLevel::Intermediate,
                ]);
            });
    }
}
