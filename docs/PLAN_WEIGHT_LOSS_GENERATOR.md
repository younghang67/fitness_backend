# Feature Spec: Rule-Based Weight Loss Plan Generator

## Objective
Build a deterministic, rule-based workout and calorie plan generator in PHP Laravel + PostgreSQL. No AI/ML or external API calls. Users submit predefined profile inputs and receive a structured workout plan matched from reusable templates, with automatic low-impact safety swaps and time-based round scaling.

## Constraints & Architecture
- **Stack:** PHP Laravel API + PostgreSQL.
- **No external dependencies:** Pure PHP/Eloquent logic and SQL schema.
- **Do not break existing tables:** Extend `exercises` safely with nullable/default columns; reuse existing `user_profiles`, `fitness_plans`, `plan_days`, and `plan_exercises`.
- **Keep calculations deterministic:** Use the Mifflin-St Jeor equation for BMR/TDEE.

---

## Phase 1: Database Migrations

### 1.1 Update `exercises` table
Create migration `add_plan_generator_fields_to_exercises_table`:
- `equipment` (`string`, default `'none'`) — allowed: `none`, `basic_home`, `gym`
- `impact_level` (`string`, default `'low'`) — allowed: `low`, `medium`, `high`
- `safe_alternative_id` (`foreignId`, nullable, constrained to `exercises.id`, nullOnDelete)

### 1.2 Create `plan_templates` table
Create migration `create_plan_templates_table`:
- `id` (bigIncrements)
- `name` (string, 100)
- `experience_level` (string, 20) — `beginner` | `intermediate`
- `equipment` (string, 30) — `none` | `basic_home` | `gym`
- `days_per_week` (unsignedTinyInteger) — `3` | `4` | `5`
- `timestamps`
- Add unique index on `['experience_level', 'equipment', 'days_per_week']`

### 1.3 Create `template_exercises` table
Create migration `create_template_exercises_table`:
- `id` (bigIncrements)
- `template_id` (foreignId -> `plan_templates.id`, cascadeOnDelete)
- `day_number` (unsignedTinyInteger) — `1` to `5`
- `exercise_id` (foreignId -> `exercises.id`, cascadeOnDelete)
- `sort_order` (unsignedTinyInteger, default `1`)
- `timestamps`

---

## Phase 2: Eloquent Models & Seeders

### 2.1 Models
Create/update:
- `App\Models\PlanTemplate`: `hasMany(TemplateExercise::class)`
- `App\Models\TemplateExercise`: `belongsTo(PlanTemplate::class)`, `belongsTo(Exercise::class)`
- `App\Models\Exercise`: add `safeAlternative()` (`belongsTo(Exercise::class, 'safe_alternative_id')`) and add new columns to `$fillable`.

### 2.2 Seeders
Create `Database\Seeders\WeightLossTemplateSeeder`:
- Seed base bodyweight exercises with `equipment = 'none'`, `impact_level` (`low` or `high`), and `safe_alternative_id` linked (e.g., Jumping Jacks [`high`] -> Step-Jacks [`low`], Regular Squats -> Chair Squats).
- Seed at least 3 `plan_templates` for `beginner` + `none`:
  - `days_per_week = 3`
  - `days_per_week = 4`
  - `days_per_week = 5`
- Populate `template_exercises` for each day in each template (4–5 exercises per day).
- Make the seeder idempotent (`updateOrCreate` / `firstOrCreate`).

---

## Phase 3: Domain Services

### 3.1 `App\Services\CalorieCalculatorService`
Create a pure PHP class with method `calculate(string $gender, int $age, float $heightCm, float $weightKg, string $activityLevel = 'light'): array`:
- **BMI:** `$weightKg / pow($heightCm / 100, 2)`
- **BMR (Mifflin-St Jeor):**
  - Male: `(10 * $weightKg) + (6.25 * $heightCm) - (5 * $age) + 5`
  - Female: `(10 * $weightKg) + (6.25 * $heightCm) - (5 * $age) - 161`
- **Activity Multipliers:**
  - `sedentary` => `1.2`
  - `light` => `1.375`
  - `moderate` => `1.55`
- **TDEE:** `round($bmr * $multiplier)`
- **Target Calories:** `max($minFloor, $tdee - 500)` where `$minFloor` is `1500` (male) or `1200` (female).
- **Protein Target (g):** `round($weightKg * 1.2)` (safe moderate range for weight loss).
- Return: `['bmi', 'needs_low_impact', 'bmr', 'tdee', 'target_calories', 'protein_grams']`.

### 3.2 `App\Services\PlanGeneratorService`
Inject `CalorieCalculatorService`. Create method `generate(User $user, array $input): FitnessPlan`:
- Wrap in `DB::transaction()`.
- Step 1: Run `CalorieCalculatorService::calculate(...)`.
- Step 2: Query `PlanTemplate` matching `experience_level`, `equipment`, and `days_per_week` with eager-loaded `templateExercises.exercise.safeAlternative`. Throw a clear exception or return 422 if no template matches.
- Step 3: Map `free_time` to circuit timing:
  - `'15_min'` => `['rounds' => 2, 'work_sec' => 30, 'rest_sec' => 20]`
  - `'30_min'` => `['rounds' => 3, 'work_sec' => 40, 'rest_sec' => 20]`
  - `'45_min'` => `['rounds' => 4, 'work_sec' => 45, 'rest_sec' => 15]`
- Step 4: Create `FitnessPlan` record for `$user` (store `target_calories`, `protein_grams`, etc. if columns exist, or return in metadata).
- Step 5: Group `templateExercises` by `day_number`. For each day:
  - Create `PlanDay` record.
  - For each exercise (ordered by `sort_order`):
    - If `$needsLowImpact` (`bmi >= 30`) AND `$exercise->impact_level === 'high'` AND `$exercise->safe_alternative_id !== null`, substitute `$exercise->safeAlternative`.
    - Create `PlanExercise` record with `exercise_id`, `sort_order`, and timing (`rounds`, `work_sec`, `rest_sec`).
- Return the newly created `FitnessPlan` loaded with `days.exercises.exercise`.

---

## Phase 4: API Endpoint & Validation

### 4.1 Form Request: `App\Http\Requests\GeneratePlanRequest`
Validate:
- `gender`: `required|in:male,female`
- `age`: `required|integer|min:16|max:85`
- `height_cm`: `required|numeric|min:120|max:230`
- `weight_kg`: `required|numeric|min:35|max:250`
- `experience_level`: `required|in:beginner,intermediate`
- `equipment`: `required|in:none,basic_home,gym`
- `free_time`: `required|in:15_min,30_min,45_min`
- `days_per_week`: `required|integer|in:3,4,5`
- `activity_level`: `sometimes|in:sedentary,light,moderate`

### 4.2 Controller & Route
- Create `App\Http\Controllers\PlanGeneratorController@store` (authenticated route `POST /api/plans/generate`).
- Calls `PlanGeneratorService::generate($request->user(), $request->validated())`.
- Returns HTTP `201` with JSON containing calorie summary and the full generated workout plan.

---

## Phase 5: Verification & Tests
Create Feature & Unit tests using PHPUnit/Pest:
1. **Unit test (`CalorieCalculatorServiceTest`):** Verify exact BMI, BMR, TDEE, safe calorie floor (1500/1200), and `needs_low_impact` flag when BMI >= 30.
2. **Feature test (`PlanGeneratorTest`):**
   - `POST /api/plans/generate` returns `201` with expected number of days and exercises.
   - Verify a user with BMI >= 30 gets `safe_alternative_id` exercises instead of `high` impact ones.
   - Verify `free_time` maps to the exact `rounds`, `work_sec`, and `rest_sec`.
   - Verify invalid enum values return `422`.

## Execution Order for CLI Agent
1. Inspect existing migrations/models (`exercises`, `fitness_plans`, `plan_days`, `plan_exercises`) to align column names before generating files.
2. Run Phase 1 migrations and execute `php artisan migrate`.
3. Implement Phase 2 models and seeders, then run `php artisan db:seed --class=WeightLossTemplateSeeder`.
4. Implement Phase 3 services.
5. Implement Phase 4 request, controller, and route.
6. Implement Phase 5 tests and run `php artisan test`.