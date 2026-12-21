# Fitness API — Application Documentation

## 1. Overview

**Fitness API** is a RESTful backend built with **Laravel 13**, **PHP 8.3+**, **PostgreSQL** (with SQLite in-memory testing), **Laravel Sanctum**, and **Spatie Laravel Permission**. It powers a fitness tracking platform with member self-service, admin oversight, deterministic fitness metrics, automatic goal synchronization, weight training logging, and a rule-based weight loss workout & calorie plan generator.

---

## 2. Tech Stack

| Layer | Technology | Notes |
| --- | --- | --- |
| Runtime | PHP `^8.3` | Tested on PHP `8.4` |
| Framework | Laravel `^13.17` | API routes, Eloquent ORM, Form Requests, Resources, Policies |
| Authentication | Laravel Sanctum `^4.0` | Bearer personal access tokens + `EnsureUserIsActive` middleware |
| Authorization | Spatie Laravel Permission `^8.6` | `admin` and `member` roles (`web` guard) + Eloquent Policies |
| Database | PostgreSQL (runtime) / SQLite (tests) | Configured via `.env` and `phpunit.xml` |
| Testing | Pest `^5.4` + Pest Laravel `^5.0` | Feature & Unit test suites |
| Code Style | Laravel Pint `^1.33` | Automated PHP formatting |

---

## 3. Architecture & Core Modules

### 3.1 Authentication & Account Status
- Token-based authentication via Laravel Sanctum (`Authorization: Bearer <token>`).
- Login (`POST /api/v1/auth/login`) is rate-limited to **5 attempts/minute** per email + IP (`throttle:login`).
- `EnsureUserIsActive` middleware blocks deactivated accounts (`deactivated_at !== null`) across protected endpoints with `403 Forbidden`.
- Admins can deactivate/reactivate other accounts; deactivation immediately revokes all active Sanctum tokens.

### 3.2 Roles & Policies
- Two roles seeded by `RoleSeeder`: `admin` and `member`.
- Fine-grained authorization enforced by policies in `app/Policies/`:
  - `UserPolicy`: Admins can list, autocomplete, create, view, deactivate/activate, and delete users; only account owners can edit their own account details.
  - `UserProfilePolicy`: Owners manage their own profile; admins can view any member's profile.
  - `UserGoalPolicy` & `WeightTrainingSetPolicy`: Admins have read-only visibility across all users' goals and sets; only owners can update or delete their own records.

### 3.3 User Profiles & Fitness Metrics (`FitnessMetricsService`)
- One profile per user (`user_profiles`), storing date of birth, height (`cm`), weight (`kg`), body fat percentage, gender, activity level, and experience level.
- Automatically computes `age`, `bmi`, `bmi_category`, Mifflin-St Jeor `bmr`, and `tdee`.
- Creating or updating profile `weight_kg` automatically syncs active `weight` goals (handling `kg` ↔ `lb` conversion).

### 3.4 Goals & Progress Tracking (`GoalProgressService`)
- Supports `weight` goals (`kg` / `lb`) and `personal_record` goals (`kg`, `lb`, `reps`, `seconds`, `minutes`, `meters`, `kilometers`).
- Supports `increase` and `decrease` directions and `active`, `achieved`, `paused`, and `abandoned` statuses.
- Computes `progress_percentage`, `remaining_value`, and `is_achieved`; automatically transitions `active` ↔ `achieved` and stamps `achieved_at`.

### 3.5 Weight Training Logs (`WeightTrainingService`)
- Tracks individual sets (`exercise_name`, `set_number`, `reps`, `weight`, `weight_unit`, `rpe`, `rest_seconds`, `performed_at`, `notes`).
- Computes `volume` (`weight * reps`) and Epley `estimated_one_rep_max`.
- Recording or updating a set automatically advances matching active `personal_record` goals (case-insensitive exercise match).

### 3.6 Rule-Based Weight Loss Plan Generator
A deterministic, database-driven workout and nutrition planner with zero external AI/API dependencies:
- **`CalorieCalculatorService`**:
  - **BMI**: `weight_kg / (height_cm / 100)^2` (rounded to 2 decimals)
  - **Low-impact safety flag**: `needs_low_impact = true` when `bmi >= 30.0`
  - **BMR** (Mifflin-St Jeor): `10 * weight_kg + 6.25 * height_cm - 5 * age + (+5 male | -161 female)`
  - **TDEE**: `round(bmr * multiplier)` (`sedentary: 1.2`, `light: 1.375`, `moderate: 1.55`)
  - **Target Calories**: `max(floor, tdee - 500)` (`1500` kcal male floor, `1200` kcal female floor)
  - **Protein Target**: `round(weight_kg * 1.2)` grams/day
- **`PlanGeneratorService`**:
  - Runs inside `DB::transaction()`.
  - Matches a `PlanTemplate` by `experience_level`, `equipment`, and `days_per_week` (returns `422` if no template exists).
  - Scales circuit timing from `free_time`:
    - `15_min`: `2` rounds, `30s` work, `20s` rest
    - `30_min`: `3` rounds, `40s` work, `20s` rest
    - `45_min`: `4` rounds, `45s` work, `15s` rest
  - Automatically substitutes any `high`-impact exercise with its `safe_alternative_id` low-impact counterpart when `needs_low_impact` is `true` (e.g., `Jumping Jacks` → `Step-Jacks`, `Regular Squats` → `Chair Squats`).
  - Persists `FitnessPlan`, `PlanDay`, and `PlanExercise` records and returns the full plan with calorie summary.

---

## 4. Database Schema & Models

| Table | Model | Purpose |
| --- | --- | --- |
| `users` | `App\Models\User` | Accounts, credentials, `deactivated_at`, Spatie roles, Sanctum tokens |
| `user_profiles` | `App\Models\UserProfile` | 1:1 user body stats, gender, activity & experience levels |
| `user_goals` | `App\Models\UserGoal` | Weight & personal record goals with progress tracking |
| `weight_training_sets` | `App\Models\WeightTrainingSet` | Logged resistance training sets |
| `exercises` | `App\Models\Exercise` | Exercise library with `equipment`, `impact_level`, and `safe_alternative_id` |
| `plan_templates` | `App\Models\PlanTemplate` | Reusable templates keyed uniquely by `(experience_level, equipment, days_per_week)` |
| `template_exercises` | `App\Models\TemplateExercise` | Ordered exercises per day belonging to a `plan_template` |
| `fitness_plans` | `App\Models\FitnessPlan` | User-generated plans storing template metadata and calculated calorie/protein targets |
| `plan_days` | `App\Models\PlanDay` | Day records (`day_number`, `name`) within a `fitness_plan` |
| `plan_exercises` | `App\Models\PlanExercise` | Exercise prescriptions (`exercise_id`, `sort_order`, `rounds`, `work_sec`, `rest_sec`) per `plan_day` |

---

## 5. API Endpoints

All API routes are prefixed with `/api`, return JSON (`Accept: application/json`), and protect authenticated endpoints with `auth:sanctum` and `EnsureUserIsActive`.

### Authentication
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Public | Register a new user account and issue a Sanctum token |
| `POST` | `/api/v1/auth/login` | Public (rate-limited) | Authenticate credentials and issue a Sanctum token |
| `GET` | `/api/v1/auth/me` | Authenticated | Get the authenticated user with profile |
| `POST` | `/api/v1/auth/logout` | Authenticated | Revoke the current access token |
| `GET` | `/api/user` | Authenticated | Legacy scaffold endpoint returning the authenticated user |

### Users Management
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `GET` | `/api/v1/users` | Admin | Paginated list of users (filterable by `role`, `search`, `status`) |
| `GET` | `/api/v1/users/autocomplete` | Admin | Lightweight user search suggestions (`search`/`q`, `role`, `limit`) |
| `POST` | `/api/v1/users` | Admin | Create a new user account |
| `GET` | `/api/v1/users/{user}` | Owner or Admin | Get user account details with roles, profile, and goals |
| `PUT` / `PATCH` | `/api/v1/users/{user}` | Owner only | Update own user account details |
| `PATCH` | `/api/v1/users/{user}/deactivate` | Admin (other users) | Deactivate a user account and revoke all tokens |
| `PATCH` | `/api/v1/users/{user}/activate` | Admin (other users) | Reactivate a deactivated user account |
| `DELETE` | `/api/v1/users/{user}` | Owner or Admin | Delete a user account and cascade related records |
| `GET` | `/api/v1/users/{user}/profile` | Owner or Admin | View a specific user's profile and computed metrics |
| `GET` | `/api/v1/users/{user}/goals` | Owner or Admin | Paginated list of a specific user's goals |
| `GET` | `/api/v1/users/{user}/weight-training-sets` | Owner or Admin | Paginated list of a specific user's weight training sets |

### Own Profile (Singleton)
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `GET` | `/api/v1/profile` | Authenticated | Get own profile with computed BMI/BMR/TDEE metrics |
| `POST` | `/api/v1/profile` | Authenticated | Create own profile (1 per user; syncs active weight goals) |
| `PUT` / `PATCH` | `/api/v1/profile` | Authenticated | Update own profile (syncs active weight goals on weight change) |
| `DELETE` | `/api/v1/profile` | Authenticated | Delete own profile |

### User Goals
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `GET` | `/api/v1/goals` | Authenticated | List own goals (or all members' goals for Admin) with filters |
| `POST` | `/api/v1/goals` | Authenticated | Create a `weight` or `personal_record` goal |
| `GET` | `/api/v1/goals/{goal}` | Owner or Admin | Get a goal with computed progress summary |
| `PUT` / `PATCH` | `/api/v1/goals/{goal}` | Owner only | Update a goal and re-evaluate achievement status |
| `DELETE` | `/api/v1/goals/{goal}` | Owner only | Delete a goal |

### Weight Training Sets
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `GET` | `/api/v1/weight-training-sets` | Authenticated | List own sets (or all members' sets for Admin) with filters |
| `POST` | `/api/v1/weight-training-sets` | Authenticated | Record a training set and sync matching active PR goals |
| `GET` | `/api/v1/weight-training-sets/{weight_training_set}` | Owner or Admin | Get a recorded set with computed volume and estimated 1RM |
| `PUT` / `PATCH` | `/api/v1/weight-training-sets/{weight_training_set}` | Owner only | Update a recorded set and sync matching active PR goals |
| `DELETE` | `/api/v1/weight-training-sets/{weight_training_set}` | Owner only | Delete a recorded set |

### Weight Loss Plan Generator
| Method | Endpoint | Auth / Access | Description |
| --- | --- | --- | --- |
| `POST` | `/api/plans/generate` | Authenticated | Generate & persist a rule-based weight loss workout and calorie plan (`201 Created`) |
| `POST` | `/api/v1/plans/generate` | Authenticated | Versioned alias of `POST /api/plans/generate` |

For full request schemas, query parameters, enum tables, and JSON payload examples, see [docs/API.md](./API.md).

---

## 6. Setup, Seeding & Verification

### Initial Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

### Seeders
Running `php artisan db:seed` executes:
1. `RoleSeeder` — seeds `admin` and `member` roles.
2. `AdminSeeder` — seeds the default admin user (`asdf@gmail.com`).
3. `UserProfileSeeder`, `UserGoalSeeder`, `WeightTrainingSetSeeder` — sample fitness tracking data.
4. `WeightLossTemplateSeeder` — idempotently seeds bodyweight exercises (with `safe_alternative_id` links) and 3-, 4-, and 5-day beginner bodyweight templates. Run standalone with:
   ```bash
   php artisan db:seed --class=WeightLossTemplateSeeder
   ```

### Running Tests & Formatting
```bash
# Run full Pest test suite (uses SQLite :memory:)
php artisan test

# Check / fix PHP code formatting
./vendor/bin/pint --test
./vendor/bin/pint

# Inspect all registered routes
php artisan route:list --path=api/
```
