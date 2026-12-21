<?php

use App\Services\CalorieCalculatorService;

it('calculates exact bmi, bmr, tdee, target calories, and protein for a male user', function (): void {
    $service = new CalorieCalculatorService;

    $result = $service->calculate(
        gender: 'male',
        age: 30,
        heightCm: 180.0,
        weightKg: 80.0,
    );

    expect($result)->toBe([
        'bmi' => 24.69,
        'needs_low_impact' => false,
        'bmr' => 1780,
        'tdee' => 2448,
        'target_calories' => 1948,
        'protein_grams' => 96,
    ]);
});

it('calculates exact metrics for a female user with moderate activity level', function (): void {
    $service = new CalorieCalculatorService;

    $result = $service->calculate(
        gender: 'female',
        age: 28,
        heightCm: 165.0,
        weightKg: 65.0,
        activityLevel: 'moderate',
    );

    expect($result)->toBe([
        'bmi' => 23.88,
        'needs_low_impact' => false,
        'bmr' => 1380,
        'tdee' => 2139,
        'target_calories' => 1639,
        'protein_grams' => 78,
    ]);
});

it('enforces the 1500 calorie safety floor for male users', function (): void {
    $service = new CalorieCalculatorService;

    $result = $service->calculate(
        gender: 'male',
        age: 65,
        heightCm: 165.0,
        weightKg: 55.0,
        activityLevel: 'sedentary',
    );

    expect($result['bmr'])->toBe(1261)
        ->and($result['tdee'])->toBe(1514)
        ->and($result['target_calories'])->toBe(1500)
        ->and($result['protein_grams'])->toBe(66);
});

it('enforces the 1200 calorie safety floor for female users', function (): void {
    $service = new CalorieCalculatorService;

    $result = $service->calculate(
        gender: 'female',
        age: 60,
        heightCm: 155.0,
        weightKg: 48.0,
        activityLevel: 'sedentary',
    );

    expect($result['bmr'])->toBe(988)
        ->and($result['tdee'])->toBe(1185)
        ->and($result['target_calories'])->toBe(1200)
        ->and($result['protein_grams'])->toBe(58);
});

it('sets needs_low_impact when bmi is 30 or above', function (float $heightCm, float $weightKg, float $expectedBmi, bool $expectedLowImpact): void {
    $service = new CalorieCalculatorService;

    $result = $service->calculate(
        gender: 'male',
        age: 35,
        heightCm: $heightCm,
        weightKg: $weightKg,
    );

    expect($result['bmi'])->toBe($expectedBmi)
        ->and($result['needs_low_impact'])->toBe($expectedLowImpact);
})->with([
    'just below obese threshold' => [180.0, 97.1, 29.97, false],
    'exactly at obese threshold' => [180.0, 97.2, 30.0, true],
    'above obese threshold' => [170.0, 100.0, 34.6, true],
]);

it('rejects invalid gender or activity level', function (string $gender, string $activityLevel): void {
    $service = new CalorieCalculatorService;

    expect(fn (): array => $service->calculate($gender, 30, 175.0, 75.0, $activityLevel))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'invalid gender' => ['other', 'light'],
    'invalid activity level' => ['male', 'extreme'],
]);
