<?php

use App\Services\WeightTrainingService;

it('calculates total set volume from weight and reps', function (float $weight, int $reps, float $expectedVolume): void {
    $service = new WeightTrainingService;

    expect($service->calculateVolume($weight, $reps))->toBe($expectedVolume);
})->with([
    'loaded barbell set' => [80.0, 10, 800.0],
    'fractional weight' => [62.5, 8, 500.0],
    'bodyweight set' => [0.0, 15, 0.0],
]);

it('throws an exception when calculating volume with invalid weight or reps', function (float $weight, int $reps): void {
    $service = new WeightTrainingService;

    expect(fn (): float => $service->calculateVolume($weight, $reps))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'negative weight' => [-10.0, 8],
    'zero reps' => [80.0, 0],
    'negative reps' => [80.0, -5],
]);

it('estimates one rep max using the epley formula', function (float $weight, int $reps, ?float $expectedOneRepMax): void {
    $service = new WeightTrainingService;

    expect($service->calculateEstimatedOneRepMax($weight, $reps))->toBe($expectedOneRepMax);
})->with([
    'single rep equals lifted weight' => [100.0, 1, 100.0],
    'five reps' => [100.0, 5, 116.67],
    'ten reps' => [80.0, 10, 106.67],
    'bodyweight returns null' => [0.0, 12, null],
]);

it('throws an exception when estimating one rep max with invalid weight or reps', function (float $weight, int $reps): void {
    $service = new WeightTrainingService;

    expect(fn (): ?float => $service->calculateEstimatedOneRepMax($weight, $reps))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'negative weight' => [-20.0, 5],
    'zero reps' => [100.0, 0],
]);
