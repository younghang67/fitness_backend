<?php

namespace App\Services;

use InvalidArgumentException;

class CalorieCalculatorService
{
    private const array ACTIVITY_MULTIPLIERS = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
    ];

    private const array MIN_CALORIE_FLOORS = [
        'male' => 1500,
        'female' => 1200,
    ];

    /**
     * Calculate deterministic BMI, BMR, TDEE, calorie target, protein target, and low-impact safety flag.
     *
     * @return array{
     *     bmi: float,
     *     needs_low_impact: bool,
     *     bmr: int,
     *     tdee: int,
     *     target_calories: int,
     *     protein_grams: int
     * }
     */
    public function calculate(
        string $gender,
        int $age,
        float $heightCm,
        float $weightKg,
        string $activityLevel = 'light',
    ): array {
        if (! in_array($gender, ['male', 'female'], true)) {
            throw new InvalidArgumentException("Unsupported gender [{$gender}]. Expected 'male' or 'female'.");
        }

        if ($age <= 0 || $heightCm <= 0 || $weightKg <= 0) {
            throw new InvalidArgumentException('Age, height, and weight must be positive numbers.');
        }

        if (! array_key_exists($activityLevel, self::ACTIVITY_MULTIPLIERS)) {
            throw new InvalidArgumentException("Unsupported activity level [{$activityLevel}].");
        }

        $heightMeters = $heightCm / 100;
        $bmi = round($weightKg / ($heightMeters ** 2), 2);
        $needsLowImpact = $bmi >= 30.0;

        $genderOffset = $gender === 'male' ? 5 : -161;
        $rawBmr = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age) + $genderOffset;
        $bmr = (int) round($rawBmr);

        $multiplier = self::ACTIVITY_MULTIPLIERS[$activityLevel];
        $tdee = (int) round($rawBmr * $multiplier);

        $minFloor = self::MIN_CALORIE_FLOORS[$gender];
        $targetCalories = max($minFloor, $tdee - 500);
        $proteinGrams = (int) round($weightKg * 1.2);

        return [
            'bmi' => $bmi,
            'needs_low_impact' => $needsLowImpact,
            'bmr' => $bmr,
            'tdee' => $tdee,
            'target_calories' => $targetCalories,
            'protein_grams' => $proteinGrams,
        ];
    }
}
