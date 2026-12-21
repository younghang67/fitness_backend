<?php

use App\Models\Exercise;
use App\Models\FitnessPlan;
use App\Models\PlanTemplate;
use App\Models\TemplateExercise;
use App\Models\User;
use Database\Seeders\WeightLossTemplateSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(WeightLossTemplateSeeder::class);
});

it('requires authentication to generate a plan', function (): void {
    $this->postJson('/api/plans/generate', [
        'gender' => 'male',
        'age' => 30,
        'height_cm' => 180,
        'weight_kg' => 80,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => '30_min',
        'days_per_week' => 3,
    ])->assertUnauthorized();
});

it('generates a weight loss plan with expected days, exercises, and calorie summary', function (int $daysPerWeek, array $expectedExerciseCounts): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/plans/generate', [
        'gender' => 'male',
        'age' => 30,
        'height_cm' => 180,
        'weight_kg' => 80,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => '30_min',
        'days_per_week' => $daysPerWeek,
        'activity_level' => 'light',
    ]);

    $response->assertCreated()
        ->assertJsonPath('calorie_summary.bmi', 24.69)
        ->assertJsonPath('calorie_summary.needs_low_impact', false)
        ->assertJsonPath('calorie_summary.bmr', 1780)
        ->assertJsonPath('calorie_summary.tdee', 2448)
        ->assertJsonPath('calorie_summary.target_calories', 1948)
        ->assertJsonPath('calorie_summary.protein_grams', 96)
        ->assertJsonPath('plan.days_per_week', $daysPerWeek)
        ->assertJsonCount($daysPerWeek, 'plan.days');

    $days = $response->json('plan.days');
    foreach ($expectedExerciseCounts as $index => $expectedCount) {
        expect($days[$index]['day_number'])->toBe($index + 1)
            ->and($days[$index]['exercises'])->toHaveCount($expectedCount);
    }

    expect(FitnessPlan::query()->where('user_id', $user->id)->count())->toBe(1);
})->with([
    '3 days per week' => [3, [5, 5, 5]],
    '4 days per week' => [4, [4, 5, 4, 5]],
    '5 days per week' => [5, [4, 4, 4, 5, 5]],
]);

it('swaps high-impact exercises to their safe alternatives when bmi is 30 or above', function (): void {
    $normalUser = User::factory()->create();
    $obeseUser = User::factory()->create();

    Sanctum::actingAs($normalUser);
    $normalResponse = $this->postJson('/api/plans/generate', [
        'gender' => 'male',
        'age' => 32,
        'height_cm' => 180,
        'weight_kg' => 80,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => '30_min',
        'days_per_week' => 3,
    ])->assertCreated();

    $normalDayOneNames = collect($normalResponse->json('plan.days.0.exercises'))
        ->pluck('exercise.name')
        ->all();

    expect($normalDayOneNames)->toContain('Jumping Jacks', 'Regular Squats');

    Sanctum::actingAs($obeseUser);
    $obeseResponse = $this->postJson('/api/plans/generate', [
        'gender' => 'male',
        'age' => 32,
        'height_cm' => 170,
        'weight_kg' => 100,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => '30_min',
        'days_per_week' => 3,
    ])->assertCreated();

    $obeseResponse->assertJsonPath('calorie_summary.needs_low_impact', true)
        ->assertJsonPath('calorie_summary.bmi', 34.6);

    $allExercises = collect($obeseResponse->json('plan.days'))
        ->flatMap(fn (array $day): array => $day['exercises']);

    $allImpactLevels = $allExercises->pluck('exercise.impact_level')->unique()->values()->all();
    $obeseDayOneNames = collect($obeseResponse->json('plan.days.0.exercises'))
        ->pluck('exercise.name')
        ->all();
    $allExerciseNames = $allExercises->pluck('exercise.name')->all();

    expect($allImpactLevels)->not->toContain('high')
        ->and($obeseDayOneNames)->toContain('Step-Jacks', 'Chair Squats')
        ->and($obeseDayOneNames)->not->toContain('Jumping Jacks', 'Regular Squats')
        ->and($allExerciseNames)->toContain('Marching in Place', 'Slow Mountain Climbers', 'Modified Burpees');
});

it('maps free_time to exact circuit rounds, work_sec, and rest_sec', function (string $freeTime, int $rounds, int $workSec, int $restSec): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/plans/generate', [
        'gender' => 'female',
        'age' => 28,
        'height_cm' => 165,
        'weight_kg' => 65,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => $freeTime,
        'days_per_week' => 3,
    ])->assertCreated();

    $exercises = collect($response->json('plan.days'))
        ->flatMap(fn (array $day): array => $day['exercises']);

    expect($exercises)->not->toBeEmpty();

    foreach ($exercises as $planExercise) {
        expect($planExercise['rounds'])->toBe($rounds)
            ->and($planExercise['work_sec'])->toBe($workSec)
            ->and($planExercise['rest_sec'])->toBe($restSec);
    }
})->with([
    '15 minutes' => ['15_min', 2, 30, 20],
    '30 minutes' => ['30_min', 3, 40, 20],
    '45 minutes' => ['45_min', 4, 45, 15],
]);

it('returns 422 for invalid enum values and out-of-range inputs', function (array $overrides, string $invalidField): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $payload = array_merge([
        'gender' => 'male',
        'age' => 30,
        'height_cm' => 180,
        'weight_kg' => 80,
        'experience_level' => 'beginner',
        'equipment' => 'none',
        'free_time' => '30_min',
        'days_per_week' => 3,
        'activity_level' => 'light',
    ], $overrides);

    $this->postJson('/api/plans/generate', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$invalidField]);
})->with([
    'invalid gender' => [['gender' => 'non_binary'], 'gender'],
    'invalid experience_level' => [['experience_level' => 'expert'], 'experience_level'],
    'invalid equipment' => [['equipment' => 'kettlebell'], 'equipment'],
    'invalid free_time' => [['free_time' => '60_min'], 'free_time'],
    'invalid days_per_week' => [['days_per_week' => 6], 'days_per_week'],
    'invalid activity_level' => [['activity_level' => 'very_active'], 'activity_level'],
    'age below minimum' => [['age' => 12], 'age'],
    'height above maximum' => [['height_cm' => 250], 'height_cm'],
    'weight below minimum' => [['weight_kg' => 20], 'weight_kg'],
]);

it('returns 422 without creating a plan when no matching template exists', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/plans/generate', [
        'gender' => 'male',
        'age' => 30,
        'height_cm' => 180,
        'weight_kg' => 80,
        'experience_level' => 'intermediate',
        'equipment' => 'gym',
        'free_time' => '30_min',
        'days_per_week' => 3,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['experience_level']);

    expect(FitnessPlan::query()->count())->toBe(0);
});

it('seeds weight loss templates idempotently when run multiple times', function (): void {
    $exerciseCount = Exercise::query()->count();
    $templateCount = PlanTemplate::query()->count();
    $templateExerciseCount = TemplateExercise::query()->count();

    $this->seed(WeightLossTemplateSeeder::class);

    expect(Exercise::query()->count())->toBe($exerciseCount)
        ->and(PlanTemplate::query()->count())->toBe($templateCount)
        ->and(TemplateExercise::query()->count())->toBe($templateExerciseCount);
});
