<?php

namespace App\Services;

use App\Enums\ActivityLevel;
use App\Enums\Gender;
use App\Enums\MeasurementUnit;
use App\Models\UserProfile;
use InvalidArgumentException;

class FitnessMetricsService
{
    private const float KG_TO_LB_FACTOR = 2.20462262;

    public function calculateBmi(float $weightKg, float $heightCm): float
    {
        if ($weightKg <= 0 || $heightCm <= 0) {
            throw new InvalidArgumentException('Weight and height must be positive numbers.');
        }

        $heightMeters = $heightCm / 100;

        return round($weightKg / ($heightMeters * $heightMeters), 2);
    }

    public function classifyBmi(float $bmi): string
    {
        return match (true) {
            $bmi < 18.5 => 'underweight',
            $bmi < 25.0 => 'normal',
            $bmi < 30.0 => 'overweight',
            default => 'obese',
        };
    }

    /**
     * Calculate Basal Metabolic Rate (kcal/day) using the Mifflin-St Jeor equation.
     */
    public function calculateBmr(float $weightKg, float $heightCm, int $age, ?Gender $gender = null): int
    {
        $base = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);

        $offset = match ($gender) {
            Gender::Male => 5,
            Gender::Female => -161,
            default => -78,
        };

        return (int) round($base + $offset);
    }

    /**
     * Calculate Total Daily Energy Expenditure (kcal/day).
     */
    public function calculateTdee(int $bmr, ActivityLevel $activityLevel): int
    {
        return (int) round($bmr * $activityLevel->tdeeMultiplier());
    }

    public function convertWeightFromKg(float $weightKg, MeasurementUnit $unit): float
    {
        return $this->convertWeight($weightKg, MeasurementUnit::Kg, $unit);
    }

    public function convertWeight(float $weight, MeasurementUnit $from, MeasurementUnit $to): float
    {
        if (! $from->isWeightUnit()) {
            throw new InvalidArgumentException("Unit [{$from->value}] is not a weight unit.");
        }

        if (! $to->isWeightUnit()) {
            throw new InvalidArgumentException("Unit [{$to->value}] is not a weight unit.");
        }

        if ($from === $to) {
            return round($weight, 2);
        }

        return match ($to) {
            MeasurementUnit::Lb => round($weight * self::KG_TO_LB_FACTOR, 2),
            MeasurementUnit::Kg => round($weight / self::KG_TO_LB_FACTOR, 2),
            default => throw new InvalidArgumentException("Unit [{$to->value}] is not a weight unit."),
        };
    }

    /**
     * @return array{age: int, bmi: float, bmi_category: string, bmr: int, tdee: int}
     */
    public function forProfile(UserProfile $profile): array
    {
        $weightKg = (float) $profile->weight_kg;
        $heightCm = (float) $profile->height_cm;
        $age = $profile->date_of_birth->age;

        $bmi = $this->calculateBmi($weightKg, $heightCm);
        $bmr = $this->calculateBmr($weightKg, $heightCm, $age, $profile->gender);
        $tdee = $this->calculateTdee($bmr, $profile->activity_level);

        return [
            'age' => $age,
            'bmi' => $bmi,
            'bmi_category' => $this->classifyBmi($bmi),
            'bmr' => $bmr,
            'tdee' => $tdee,
        ];
    }
}
