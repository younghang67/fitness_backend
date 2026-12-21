<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\PlanTemplate;
use App\Models\TemplateExercise;
use Illuminate\Database\Seeder;

class WeightLossTemplateSeeder extends Seeder
{
    /**
     * Seed base bodyweight exercises and beginner weight-loss plan templates idempotently.
     */
    public function run(): void
    {
        $lowImpactExercises = [
            'Step-Jacks' => [
                'description' => 'Low-impact side step with overhead arm raise.',
                'muscle_group' => 'cardio',
            ],
            'Chair Squats' => [
                'description' => 'Controlled squat lowering hips to a chair height and standing back up.',
                'muscle_group' => 'legs',
            ],
            'Marching in Place' => [
                'description' => 'Brisk upright march lifting knees to hip height without jumping.',
                'muscle_group' => 'cardio',
            ],
            'Modified Burpees' => [
                'description' => 'Step-back burpee without a jump at the top.',
                'muscle_group' => 'full_body',
            ],
            'Slow Mountain Climbers' => [
                'description' => 'Controlled alternating knee drives from a high plank position.',
                'muscle_group' => 'core',
            ],
            'Incline Push-Ups' => [
                'description' => 'Upper-body press with hands elevated on a sturdy surface.',
                'muscle_group' => 'upper_body',
            ],
            'Wall Push-Ups' => [
                'description' => 'Beginner-friendly standing press against a wall.',
                'muscle_group' => 'upper_body',
            ],
            'Glute Bridges' => [
                'description' => 'Supine hip extension squeezing glutes at the top.',
                'muscle_group' => 'glutes',
            ],
            'Forearm Plank' => [
                'description' => 'Isometric core hold supported on forearms and toes or knees.',
                'muscle_group' => 'core',
            ],
            'Dead Bug' => [
                'description' => 'Alternating opposite arm and leg extension while keeping lower back braced.',
                'muscle_group' => 'core',
            ],
            'Bird Dog' => [
                'description' => 'Quadruped opposite arm and leg reach for core and back stability.',
                'muscle_group' => 'core',
            ],
            'Reverse Lunges' => [
                'description' => 'Controlled alternating step-back lunges.',
                'muscle_group' => 'legs',
            ],
            'Standing Calf Raises' => [
                'description' => 'Controlled heel raises standing tall with feet hip-width apart.',
                'muscle_group' => 'legs',
            ],
        ];

        $exercises = [];

        foreach ($lowImpactExercises as $name => $meta) {
            $exercises[$name] = Exercise::query()->updateOrCreate(
                ['name' => $name],
                [
                    'description' => $meta['description'],
                    'muscle_group' => $meta['muscle_group'],
                    'equipment' => 'none',
                    'impact_level' => 'low',
                    'safe_alternative_id' => null,
                ],
            );
        }

        $highImpactExercises = [
            'Jumping Jacks' => [
                'description' => 'Full-body plyometric cardio jump spreading legs and raising arms overhead.',
                'muscle_group' => 'cardio',
                'safe_alternative' => 'Step-Jacks',
            ],
            'Regular Squats' => [
                'description' => 'Bodyweight squats performed at a brisk circuit pace.',
                'muscle_group' => 'legs',
                'safe_alternative' => 'Chair Squats',
            ],
            'High Knees' => [
                'description' => 'Fast jogging in place driving knees high toward chest.',
                'muscle_group' => 'cardio',
                'safe_alternative' => 'Marching in Place',
            ],
            'Burpees' => [
                'description' => 'Full-body conditioning movement combining squat thrust and jump.',
                'muscle_group' => 'full_body',
                'safe_alternative' => 'Modified Burpees',
            ],
            'Mountain Climbers' => [
                'description' => 'Fast alternating knee drives in a high plank position.',
                'muscle_group' => 'core',
                'safe_alternative' => 'Slow Mountain Climbers',
            ],
        ];

        foreach ($highImpactExercises as $name => $meta) {
            $exercises[$name] = Exercise::query()->updateOrCreate(
                ['name' => $name],
                [
                    'description' => $meta['description'],
                    'muscle_group' => $meta['muscle_group'],
                    'equipment' => 'none',
                    'impact_level' => 'high',
                    'safe_alternative_id' => $exercises[$meta['safe_alternative']]->id,
                ],
            );
        }

        $templates = [
            [
                'name' => 'Beginner Bodyweight 3-Day Weight Loss',
                'experience_level' => 'beginner',
                'equipment' => 'none',
                'days_per_week' => 3,
                'days' => [
                    1 => ['Jumping Jacks', 'Regular Squats', 'Incline Push-Ups', 'Glute Bridges', 'Forearm Plank'],
                    2 => ['High Knees', 'Reverse Lunges', 'Wall Push-Ups', 'Mountain Climbers', 'Bird Dog'],
                    3 => ['Burpees', 'Regular Squats', 'Incline Push-Ups', 'Dead Bug', 'Standing Calf Raises'],
                ],
            ],
            [
                'name' => 'Beginner Bodyweight 4-Day Weight Loss',
                'experience_level' => 'beginner',
                'equipment' => 'none',
                'days_per_week' => 4,
                'days' => [
                    1 => ['Jumping Jacks', 'Regular Squats', 'Incline Push-Ups', 'Forearm Plank'],
                    2 => ['High Knees', 'Glute Bridges', 'Reverse Lunges', 'Dead Bug', 'Standing Calf Raises'],
                    3 => ['Mountain Climbers', 'Wall Push-Ups', 'Regular Squats', 'Bird Dog'],
                    4 => ['Burpees', 'Jumping Jacks', 'Incline Push-Ups', 'Glute Bridges', 'Forearm Plank'],
                ],
            ],
            [
                'name' => 'Beginner Bodyweight 5-Day Weight Loss',
                'experience_level' => 'beginner',
                'equipment' => 'none',
                'days_per_week' => 5,
                'days' => [
                    1 => ['Jumping Jacks', 'Regular Squats', 'Incline Push-Ups', 'Forearm Plank'],
                    2 => ['High Knees', 'Glute Bridges', 'Reverse Lunges', 'Dead Bug'],
                    3 => ['Mountain Climbers', 'Wall Push-Ups', 'Bird Dog', 'Standing Calf Raises'],
                    4 => ['Burpees', 'Regular Squats', 'Incline Push-Ups', 'Glute Bridges', 'Forearm Plank'],
                    5 => ['Jumping Jacks', 'High Knees', 'Reverse Lunges', 'Dead Bug', 'Bird Dog'],
                ],
            ],
        ];

        foreach ($templates as $templateData) {
            $template = PlanTemplate::query()->updateOrCreate(
                [
                    'experience_level' => $templateData['experience_level'],
                    'equipment' => $templateData['equipment'],
                    'days_per_week' => $templateData['days_per_week'],
                ],
                [
                    'name' => $templateData['name'],
                ],
            );

            foreach ($templateData['days'] as $dayNumber => $exerciseNames) {
                foreach ($exerciseNames as $index => $exerciseName) {
                    $sortOrder = $index + 1;

                    TemplateExercise::query()->updateOrCreate(
                        [
                            'template_id' => $template->id,
                            'day_number' => $dayNumber,
                            'sort_order' => $sortOrder,
                        ],
                        [
                            'exercise_id' => $exercises[$exerciseName]->id,
                        ],
                    );
                }

                TemplateExercise::query()
                    ->where('template_id', $template->id)
                    ->where('day_number', $dayNumber)
                    ->where('sort_order', '>', count($exerciseNames))
                    ->delete();
            }

            TemplateExercise::query()
                ->where('template_id', $template->id)
                ->where('day_number', '>', $templateData['days_per_week'])
                ->delete();
        }
    }
}
