<?php

namespace Database\Seeders;

use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\WeightTrainingSet;
use Illuminate\Database\Seeder;

class WeightTrainingSetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            if ($user->weightTrainingSets()->exists()) {
                return;
            }

            WeightTrainingSet::factory()
                ->for($user)
                ->exercise('Bench Press', reps: 8, weight: 80.0, unit: MeasurementUnit::Kg, setNumber: 1)
                ->create();

            WeightTrainingSet::factory()
                ->for($user)
                ->exercise('Back Squat', reps: 5, weight: 100.0, unit: MeasurementUnit::Kg, setNumber: 1)
                ->create();
        });
    }
}
