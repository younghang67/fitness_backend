<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserGoal;
use Illuminate\Database\Seeder;

class UserGoalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            if ($user->goals()->exists()) {
                return;
            }

            UserGoal::factory()->for($user)->weightGoal()->create();
            UserGoal::factory()->for($user)->personalRecord()->create();
        });
    }
}
