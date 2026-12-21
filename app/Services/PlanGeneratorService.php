<?php

namespace App\Services;

use App\Models\FitnessPlan;
use App\Models\PlanTemplate;
use App\Models\TemplateExercise;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PlanGeneratorService
{
    /**
     * @var array<string, array{rounds: int, work_sec: int, rest_sec: int}>
     */
    private const array CIRCUIT_TIMINGS = [
        '15_min' => ['rounds' => 2, 'work_sec' => 30, 'rest_sec' => 20],
        '30_min' => ['rounds' => 3, 'work_sec' => 40, 'rest_sec' => 20],
        '45_min' => ['rounds' => 4, 'work_sec' => 45, 'rest_sec' => 15],
    ];

    public function __construct(
        private readonly CalorieCalculatorService $calorieCalculator,
    ) {}

    /**
     * Generate and persist a deterministic rule-based weight loss plan for the given user.
     *
     * @param  array{
     *     gender: string,
     *     age: int|numeric-string,
     *     height_cm: float|int|numeric-string,
     *     weight_kg: float|int|numeric-string,
     *     experience_level: string,
     *     equipment: string,
     *     free_time: string,
     *     days_per_week: int|numeric-string,
     *     activity_level?: string
     * }  $input
     */
    public function generate(User $user, array $input): FitnessPlan
    {
        return DB::transaction(function () use ($user, $input): FitnessPlan {
            $calories = $this->calorieCalculator->calculate(
                gender: (string) $input['gender'],
                age: (int) $input['age'],
                heightCm: (float) $input['height_cm'],
                weightKg: (float) $input['weight_kg'],
                activityLevel: (string) ($input['activity_level'] ?? 'light'),
            );

            $template = PlanTemplate::query()
                ->with('templateExercises.exercise.safeAlternative')
                ->where('experience_level', $input['experience_level'])
                ->where('equipment', $input['equipment'])
                ->where('days_per_week', (int) $input['days_per_week'])
                ->first();

            if ($template === null) {
                throw ValidationException::withMessages([
                    'experience_level' => ['No workout plan template matches the selected experience level, equipment, and days per week.'],
                ]);
            }

            $freeTime = (string) $input['free_time'];
            if (! array_key_exists($freeTime, self::CIRCUIT_TIMINGS)) {
                throw new InvalidArgumentException("Unsupported free_time [{$freeTime}].");
            }

            $timing = self::CIRCUIT_TIMINGS[$freeTime];

            /** @var FitnessPlan $plan */
            $plan = $user->fitnessPlans()->create([
                'plan_template_id' => $template->id,
                'name' => $template->name,
                'experience_level' => $template->experience_level,
                'equipment' => $template->equipment,
                'free_time' => $freeTime,
                'days_per_week' => $template->days_per_week,
                'bmi' => $calories['bmi'],
                'needs_low_impact' => $calories['needs_low_impact'],
                'bmr' => $calories['bmr'],
                'tdee' => $calories['tdee'],
                'target_calories' => $calories['target_calories'],
                'protein_grams' => $calories['protein_grams'],
            ]);

            $needsLowImpact = $calories['needs_low_impact'];

            /** @var Collection<int, Collection<int, TemplateExercise>> $groupedByDay */
            $groupedByDay = $template->templateExercises
                ->groupBy('day_number')
                ->sortKeys();

            foreach ($groupedByDay as $dayNumber => $templateExercises) {
                $planDay = $plan->days()->create([
                    'day_number' => (int) $dayNumber,
                    'name' => "Day {$dayNumber}",
                ]);

                $orderedExercises = $templateExercises->sortBy('sort_order');

                foreach ($orderedExercises as $templateExercise) {
                    $exercise = $templateExercise->exercise;

                    if (
                        $needsLowImpact
                        && $exercise->impact_level === 'high'
                        && $exercise->safe_alternative_id !== null
                        && $exercise->safeAlternative !== null
                    ) {
                        $exercise = $exercise->safeAlternative;
                    }

                    $planDay->exercises()->create([
                        'exercise_id' => $exercise->id,
                        'sort_order' => $templateExercise->sort_order,
                        'rounds' => $timing['rounds'],
                        'work_sec' => $timing['work_sec'],
                        'rest_sec' => $timing['rest_sec'],
                    ]);
                }
            }

            return $plan->load('days.exercises.exercise');
        });
    }
}
