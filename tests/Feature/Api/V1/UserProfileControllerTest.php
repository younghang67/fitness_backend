<?php

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use App\Enums\GoalStatus;
use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\UserProfile;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

describe('authentication', function (): void {
    it('returns 401 when no token is provided', function (): void {
        $this->getJson(route('api.v1.profile.show'))->assertUnauthorized();
        $this->postJson(route('api.v1.profile.store'), [])->assertUnauthorized();
        $this->patchJson(route('api.v1.profile.update'), [])->assertUnauthorized();
        $this->deleteJson(route('api.v1.profile.destroy'))->assertUnauthorized();
    });
});

describe('show', function (): void {
    it('returns the authenticated user profile with calculated fitness metrics', function (): void {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create();
        UserProfile::factory()->for($user)->create([
            'date_of_birth' => '1996-06-15',
            'height_cm' => 180.00,
            'weight_kg' => 80.00,
            'body_fat_percentage' => 16.50,
            'gender' => Gender::Male,
            'activity_level' => ActivityLevel::ModeratelyActive,
            'experience_level' => ExperienceLevel::Intermediate,
        ]);

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.height_cm', 180)
            ->assertJsonPath('data.weight_kg', 80)
            ->assertJsonPath('data.body_fat_percentage', 16.5)
            ->assertJsonPath('data.metrics.age', 30)
            ->assertJsonPath('data.metrics.bmi', 24.69)
            ->assertJsonPath('data.metrics.bmi_category', 'normal')
            ->assertJsonPath('data.metrics.bmr', 1780)
            ->assertJsonPath('data.metrics.tdee', 2759);

        Carbon::setTestNow();
    });

    it('returns 404 when the authenticated user has no profile', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.profile.show'))->assertNotFound();
    });
});

describe('store', function (): void {
    it('creates a profile for the authenticated user and syncs active weight goals', function (): void {
        $user = User::factory()->create();
        $weightGoal = UserGoal::factory()
            ->for($user)
            ->weightGoal(start: 85.0, current: 85.0, target: 75.0)
            ->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.profile.store'), [
            'date_of_birth' => '1995-03-10',
            'height_cm' => 175.5,
            'weight_kg' => 81.2,
            'body_fat_percentage' => 18.0,
            'gender' => Gender::Female->value,
            'activity_level' => ActivityLevel::VeryActive->value,
            'experience_level' => ExperienceLevel::Advanced->value,
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.height_cm', 175.5)
            ->assertJsonPath('data.weight_kg', 81.2)
            ->assertJsonStructure(['data' => ['metrics' => ['age', 'bmi', 'bmi_category', 'bmr', 'tdee']]]);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'activity_level' => ActivityLevel::VeryActive->value,
            'experience_level' => ExperienceLevel::Advanced->value,
        ]);

        expect((float) $weightGoal->fresh()->current_value)->toBe(81.2);
    });

    it('returns 409 when creating a second profile for the same user', function (): void {
        $user = User::factory()->create();
        UserProfile::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.profile.store'), [
            'date_of_birth' => '1995-03-10',
            'height_cm' => 175.5,
            'weight_kg' => 81.2,
            'activity_level' => ActivityLevel::Sedentary->value,
            'experience_level' => ExperienceLevel::Beginner->value,
        ])
            ->assertConflict()
            ->assertJsonPath('message', 'User profile already exists.');
    });

    it('returns 422 when required fields are missing', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.profile.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date_of_birth',
                'height_cm',
                'weight_kg',
                'activity_level',
                'experience_level',
            ]);
    });

    it('returns 422 for out-of-range measurements and invalid enum values', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.profile.store'), [
            'date_of_birth' => now()->addDay()->toDateString(),
            'height_cm' => 20,
            'weight_kg' => 700,
            'body_fat_percentage' => 95,
            'gender' => 'invalid-gender',
            'activity_level' => 'invalid-level',
            'experience_level' => 'invalid-exp',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date_of_birth',
                'height_cm',
                'weight_kg',
                'body_fat_percentage',
                'gender',
                'activity_level',
                'experience_level',
            ]);
    });
});

describe('update', function (): void {
    it('partially updates profile weight and syncs active weight goals including unit conversion and achievement', function (): void {
        $user = User::factory()->create();
        UserProfile::factory()->for($user)->create([
            'height_cm' => 180.0,
            'weight_kg' => 82.0,
        ]);

        $kgGoal = UserGoal::factory()
            ->for($user)
            ->weightGoal(start: 85.0, current: 82.0, target: 75.0, unit: MeasurementUnit::Kg)
            ->create();

        $lbGoal = UserGoal::factory()
            ->for($user)
            ->weightGoal(start: 185.0, current: 180.0, target: 160.0, unit: MeasurementUnit::Lb)
            ->create();

        $pausedGoal = UserGoal::factory()
            ->for($user)
            ->weightGoal(start: 85.0, current: 82.0, target: 75.0, unit: MeasurementUnit::Kg)
            ->paused()
            ->create();

        $prGoal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Bench Press', start: 80.0, current: 90.0, target: 100.0)
            ->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.profile.update'), [
            'weight_kg' => 75.0,
        ])
            ->assertOk()
            ->assertJsonPath('data.weight_kg', 75);

        $kgGoal->refresh();
        $lbGoal->refresh();
        $pausedGoal->refresh();
        $prGoal->refresh();

        expect((float) $kgGoal->current_value)->toBe(75.0)
            ->and($kgGoal->status)->toBe(GoalStatus::Achieved)
            ->and($kgGoal->achieved_at)->not->toBeNull()
            ->and((float) $lbGoal->current_value)->toBe(165.35)
            ->and($lbGoal->status)->toBe(GoalStatus::Active)
            ->and((float) $pausedGoal->current_value)->toBe(82.0)
            ->and($pausedGoal->status)->toBe(GoalStatus::Paused)
            ->and((float) $prGoal->current_value)->toBe(90.0);
    });

    it('returns 404 when updating a non-existent profile', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.profile.update'), [
            'weight_kg' => 74.0,
        ])->assertNotFound();
    });
});

describe('destroy', function (): void {
    it('deletes the authenticated user profile', function (): void {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.profile.destroy'))
            ->assertNoContent();

        $this->assertDatabaseMissing('user_profiles', ['id' => $profile->id]);
    });

    it('returns 404 when deleting a non-existent profile', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.profile.destroy'))->assertNotFound();
    });
});
