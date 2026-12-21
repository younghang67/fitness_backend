<?php

use App\Enums\ActivityLevel;
use App\Enums\Gender;
use App\Enums\MeasurementUnit;
use App\Services\FitnessMetricsService;

it('calculates bmi from weight in kg and height in cm', function (): void {
    $service = new FitnessMetricsService;

    expect($service->calculateBmi(80.0, 180.0))->toBe(24.69);
});

it('throws an exception when weight or height is not positive', function (float $weight, float $height): void {
    $service = new FitnessMetricsService;

    expect(fn (): float => $service->calculateBmi($weight, $height))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'zero weight' => [0.0, 180.0],
    'negative weight' => [-70.0, 180.0],
    'zero height' => [70.0, 0.0],
    'negative height' => [70.0, -170.0],
]);

it('classifies bmi into standard categories', function (float $bmi, string $expectedCategory): void {
    $service = new FitnessMetricsService;

    expect($service->classifyBmi($bmi))->toBe($expectedCategory);
})->with([
    'underweight boundary' => [18.49, 'underweight'],
    'normal lower boundary' => [18.5, 'normal'],
    'normal upper boundary' => [24.99, 'normal'],
    'overweight lower boundary' => [25.0, 'overweight'],
    'overweight upper boundary' => [29.99, 'overweight'],
    'obese boundary' => [30.0, 'obese'],
]);

it('calculates bmr using the mifflin-st jeor equation', function (?Gender $gender, int $expectedBmr): void {
    $service = new FitnessMetricsService;

    expect($service->calculateBmr(80.0, 180.0, 30, $gender))->toBe($expectedBmr);
})->with([
    'male' => [Gender::Male, 1780],
    'female' => [Gender::Female, 1614],
    'non-binary midpoint' => [Gender::NonBinary, 1697],
    'unspecified midpoint' => [null, 1697],
]);

it('calculates tdee from bmr and activity level', function (ActivityLevel $level, int $expectedTdee): void {
    $service = new FitnessMetricsService;

    expect($service->calculateTdee(1780, $level))->toBe($expectedTdee);
})->with([
    'sedentary' => [ActivityLevel::Sedentary, 2136],
    'lightly active' => [ActivityLevel::LightlyActive, 2448],
    'moderately active' => [ActivityLevel::ModeratelyActive, 2759],
    'very active' => [ActivityLevel::VeryActive, 3071],
    'extra active' => [ActivityLevel::ExtraActive, 3382],
]);

it('converts kilograms to supported weight units', function (MeasurementUnit $unit, float $expected): void {
    $service = new FitnessMetricsService;

    expect($service->convertWeightFromKg(75.0, $unit))->toBe($expected);
})->with([
    'kilograms' => [MeasurementUnit::Kg, 75.0],
    'pounds' => [MeasurementUnit::Lb, 165.35],
]);

it('rejects converting kilograms to a non-weight unit', function (): void {
    $service = new FitnessMetricsService;

    expect(fn (): float => $service->convertWeightFromKg(75.0, MeasurementUnit::Reps))
        ->toThrow(InvalidArgumentException::class);
});

it('converts weights between kg and lb', function (float $weight, MeasurementUnit $from, MeasurementUnit $to, float $expected): void {
    $service = new FitnessMetricsService;

    expect($service->convertWeight($weight, $from, $to))->toBe($expected);
})->with([
    'kg to kg' => [100.0, MeasurementUnit::Kg, MeasurementUnit::Kg, 100.0],
    'lb to lb' => [225.0, MeasurementUnit::Lb, MeasurementUnit::Lb, 225.0],
    'kg to lb' => [100.0, MeasurementUnit::Kg, MeasurementUnit::Lb, 220.46],
    'lb to kg' => [220.46, MeasurementUnit::Lb, MeasurementUnit::Kg, 100.0],
]);

it('rejects weight conversion when source unit is not a weight unit', function (): void {
    $service = new FitnessMetricsService;

    expect(fn (): float => $service->convertWeight(10.0, MeasurementUnit::Reps, MeasurementUnit::Kg))
        ->toThrow(InvalidArgumentException::class);
});
