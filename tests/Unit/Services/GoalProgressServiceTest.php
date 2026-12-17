<?php

use App\Enums\GoalDirection;
use App\Services\FitnessMetricsService;
use App\Services\GoalProgressService;

it('infers goal direction from start and target values', function (float $start, float $target, GoalDirection $expected): void {
    $service = new GoalProgressService(new FitnessMetricsService);

    expect($service->inferDirection($start, $target))->toBe($expected);
})->with([
    'target greater than start' => [80.0, 100.0, GoalDirection::Increase],
    'target equal to start' => [80.0, 80.0, GoalDirection::Increase],
    'target lower than start' => [85.0, 75.0, GoalDirection::Decrease],
]);

it('detects whether a goal is achieved', function (
    GoalDirection $direction,
    float $current,
    float $target,
    bool $expected,
): void {
    $service = new GoalProgressService(new FitnessMetricsService);

    expect($service->isAchieved($direction, $current, $target))->toBe($expected);
})->with([
    'increase below target' => [GoalDirection::Increase, 95.0, 100.0, false],
    'increase at target' => [GoalDirection::Increase, 100.0, 100.0, true],
    'increase above target' => [GoalDirection::Increase, 105.0, 100.0, true],
    'decrease above target' => [GoalDirection::Decrease, 76.0, 75.0, false],
    'decrease at target' => [GoalDirection::Decrease, 75.0, 75.0, true],
    'decrease below target' => [GoalDirection::Decrease, 74.0, 75.0, true],
]);

it('calculates progress percentage clamped between 0 and 100', function (
    GoalDirection $direction,
    float $start,
    float $current,
    float $target,
    float $expected,
): void {
    $service = new GoalProgressService(new FitnessMetricsService);

    expect($service->calculateProgressPercentage($direction, $start, $current, $target))->toBe($expected);
})->with([
    'increase halfway' => [GoalDirection::Increase, 80.0, 90.0, 100.0, 50.0],
    'increase regressed below start' => [GoalDirection::Increase, 80.0, 75.0, 100.0, 0.0],
    'increase exceeded target' => [GoalDirection::Increase, 80.0, 110.0, 100.0, 100.0],
    'decrease 30 percent' => [GoalDirection::Decrease, 85.0, 82.0, 75.0, 30.0],
    'decrease gained weight' => [GoalDirection::Decrease, 85.0, 88.0, 75.0, 0.0],
    'decrease exceeded target' => [GoalDirection::Decrease, 85.0, 72.0, 75.0, 100.0],
    'zero distance already achieved' => [GoalDirection::Increase, 75.0, 75.0, 75.0, 100.0],
    'zero distance not achieved' => [GoalDirection::Increase, 75.0, 70.0, 75.0, 0.0],
]);

it('calculates non-negative remaining distance to target', function (
    GoalDirection $direction,
    float $current,
    float $target,
    float $expected,
): void {
    $service = new GoalProgressService(new FitnessMetricsService);

    expect($service->calculateRemainingValue($direction, $current, $target))->toBe($expected);
})->with([
    'increase remaining' => [GoalDirection::Increase, 87.5, 100.0, 12.5],
    'increase surpassed' => [GoalDirection::Increase, 105.0, 100.0, 0.0],
    'decrease remaining' => [GoalDirection::Decrease, 82.25, 75.0, 7.25],
    'decrease surpassed' => [GoalDirection::Decrease, 73.0, 75.0, 0.0],
]);
