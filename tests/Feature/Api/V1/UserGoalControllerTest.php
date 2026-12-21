<?php

use App\Enums\GoalDirection;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\UserProfile;
use Laravel\Sanctum\Sanctum;

describe('authentication', function (): void {
    it('returns 401 when no token is provided', function (): void {
        $goal = UserGoal::factory()->create();

        $this->getJson(route('api.v1.goals.index'))->assertUnauthorized();
        $this->postJson(route('api.v1.goals.store'), [])->assertUnauthorized();
        $this->getJson(route('api.v1.goals.show', $goal))->assertUnauthorized();
        $this->patchJson(route('api.v1.goals.update', $goal), [])->assertUnauthorized();
        $this->deleteJson(route('api.v1.goals.destroy', $goal))->assertUnauthorized();
    });
});

describe('index', function (): void {
    it('lists only the authenticated user goals and supports filtering by type, status, and exercise name', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $weightGoal = UserGoal::factory()->for($user)->weightGoal()->create();
        $benchPr = UserGoal::factory()->for($user)->personalRecord('Bench Press')->create();
        $squatPr = UserGoal::factory()->for($user)->personalRecord('Back Squat')->achieved()->create();
        UserGoal::factory()->for($otherUser)->personalRecord('Bench Press')->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.goals.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson(route('api.v1.goals.index', ['type' => GoalType::Weight->value]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $weightGoal->id);

        $this->getJson(route('api.v1.goals.index', [
            'type' => GoalType::PersonalRecord->value,
            'status' => GoalStatus::Achieved->value,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $squatPr->id);

        $this->getJson(route('api.v1.goals.index', ['exercise_name' => 'Bench']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $benchPr->id);

        $this->getJson(route('api.v1.goals.index', ['user_id' => $otherUser->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data');
    });

    it('lists all members goals for an admin and supports filtering by user_id and user_name', function (): void {
        $admin = User::factory()->admin()->create();
        $memberOne = User::factory()->member()->create(['name' => 'Alex Rivera']);
        $memberTwo = User::factory()->member()->create(['name' => 'Jordan Blake']);

        $goalOne = UserGoal::factory()->for($memberOne)->weightGoal()->create();
        $goalTwo = UserGoal::factory()->for($memberTwo)->personalRecord('Deadlift')->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.goals.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'user_id', 'user' => ['id', 'name', 'email']]]]);

        $this->getJson(route('api.v1.goals.index', ['user_id' => $memberOne->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $goalOne->id)
            ->assertJsonPath('data.0.user.name', 'Alex Rivera');

        $this->getJson(route('api.v1.goals.index', ['user_name' => 'jordan']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $goalTwo->id)
            ->assertJsonPath('data.0.user.name', 'Jordan Blake');
    });
});

describe('store', function (): void {
    it('creates a weight goal defaulting start_value from profile weight and infers decrease direction', function (): void {
        $user = User::factory()->create();
        UserProfile::factory()->for($user)->create(['weight_kg' => 84.0]);

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.goals.store'), [
            'type' => GoalType::Weight->value,
            'title' => 'Summer Cut',
            'target_value' => 76.0,
            'unit' => MeasurementUnit::Kg->value,
            'target_date' => now()->addMonths(2)->toDateString(),
            'notes' => 'Steady 0.5kg/week deficit',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', GoalType::Weight->value)
            ->assertJsonPath('data.direction', GoalDirection::Decrease->value)
            ->assertJsonPath('data.start_value', 84)
            ->assertJsonPath('data.current_value', 84)
            ->assertJsonPath('data.target_value', 76)
            ->assertJsonPath('data.status', GoalStatus::Active->value)
            ->assertJsonPath('data.progress.progress_percentage', 0)
            ->assertJsonPath('data.progress.remaining_value', 8)
            ->assertJsonPath('data.progress.is_achieved', false);

        $this->assertDatabaseHas('user_goals', [
            'user_id' => $user->id,
            'title' => 'Summer Cut',
            'direction' => GoalDirection::Decrease->value,
        ]);
    });

    it('creates a personal record goal and calculates progress', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.goals.store'), [
            'type' => GoalType::PersonalRecord->value,
            'title' => '100kg Bench Press',
            'exercise_name' => 'Bench Press',
            'start_value' => 80.0,
            'current_value' => 90.0,
            'target_value' => 100.0,
            'unit' => MeasurementUnit::Kg->value,
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', GoalType::PersonalRecord->value)
            ->assertJsonPath('data.exercise_name', 'Bench Press')
            ->assertJsonPath('data.direction', GoalDirection::Increase->value)
            ->assertJsonPath('data.progress.progress_percentage', 50)
            ->assertJsonPath('data.progress.remaining_value', 10)
            ->assertJsonPath('data.progress.is_achieved', false);
    });

    it('automatically marks a goal as achieved on creation when current value already meets target', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson(route('api.v1.goals.store'), [
            'type' => GoalType::PersonalRecord->value,
            'title' => '15 Pull-ups',
            'exercise_name' => 'Pull-ups',
            'start_value' => 8,
            'current_value' => 15,
            'target_value' => 15,
            'unit' => MeasurementUnit::Reps->value,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', GoalStatus::Achieved->value)
            ->assertJsonPath('data.progress.progress_percentage', 100)
            ->assertJsonPath('data.progress.is_achieved', true);

        expect($response->json('data.achieved_at'))->not->toBeNull();
    });

    it('returns 422 when required fields are missing', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.goals.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'title', 'start_value', 'target_value', 'unit']);
    });

    it('rejects non-weight units and exercise names on weight goals', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.goals.store'), [
            'type' => GoalType::Weight->value,
            'title' => 'Invalid Weight Goal',
            'exercise_name' => 'Deadlift',
            'start_value' => 85,
            'target_value' => 75,
            'unit' => MeasurementUnit::Reps->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'exercise_name',
                'unit' => 'Weight goals must use kg or lb as the measurement unit.',
            ]);
    });

    it('requires exercise_name on personal record goals', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.goals.store'), [
            'type' => GoalType::PersonalRecord->value,
            'title' => 'PR Without Exercise',
            'start_value' => 60,
            'target_value' => 100,
            'unit' => MeasurementUnit::Kg->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['exercise_name']);
    });
});

describe('show', function (): void {
    it('shows a user goal with progress summary to its owner', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Deadlift', start: 100.0, current: 120.0, target: 140.0)
            ->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.goals.show', $goal))
            ->assertOk()
            ->assertJsonPath('data.id', $goal->id)
            ->assertJsonPath('data.progress.progress_percentage', 50)
            ->assertJsonPath('data.progress.remaining_value', 20);
    });

    it('allows an admin to view any member goal with owner summary', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create(['name' => 'Jane Doe']);
        $goal = UserGoal::factory()->for($member)->personalRecord('Squat')->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.goals.show', $goal))
            ->assertOk()
            ->assertJsonPath('data.id', $goal->id)
            ->assertJsonPath('data.user.id', $member->id)
            ->assertJsonPath('data.user.name', 'Jane Doe');
    });

    it('returns 403 when viewing another user goal', function (): void {
        $user = User::factory()->create();
        $otherGoal = UserGoal::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.goals.show', $otherGoal))->assertForbidden();
    });
});

describe('update', function (): void {
    it('marks a personal record goal achieved when current_value reaches target_value', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Squat', start: 100.0, current: 120.0, target: 140.0)
            ->create();

        Sanctum::actingAs($user);

        $response = $this->patchJson(route('api.v1.goals.update', $goal), [
            'current_value' => 145.0,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.current_value', 145)
            ->assertJsonPath('data.status', GoalStatus::Achieved->value)
            ->assertJsonPath('data.progress.progress_percentage', 100)
            ->assertJsonPath('data.progress.remaining_value', 0)
            ->assertJsonPath('data.progress.is_achieved', true);

        expect($goal->fresh()->status)->toBe(GoalStatus::Achieved)
            ->and($goal->fresh()->achieved_at)->not->toBeNull();
    });

    it('reactivates an achieved goal when the target is raised beyond current_value', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Squat', start: 100.0, current: 140.0, target: 140.0)
            ->achieved()
            ->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.goals.update', $goal), [
            'target_value' => 160.0,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', GoalStatus::Active->value)
            ->assertJsonPath('data.achieved_at', null)
            ->assertJsonPath('data.progress.remaining_value', 20);
    });

    it('rejects changing a weight goal to a non-weight unit', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()->for($user)->weightGoal()->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.goals.update', $goal), [
            'unit' => MeasurementUnit::Minutes->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit']);
    });

    it('returns 403 when updating another user goal', function (): void {
        $user = User::factory()->create();
        $otherGoal = UserGoal::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.goals.update', $otherGoal), [
            'current_value' => 99.0,
        ])->assertForbidden();
    });

    it('returns 403 when an admin tries to update another user goal or personal record', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $memberPr = UserGoal::factory()->for($member)->personalRecord('Bench Press', current: 90.0)->create();

        Sanctum::actingAs($admin);

        $this->patchJson(route('api.v1.goals.update', $memberPr), [
            'current_value' => 110.0,
        ])->assertForbidden();

        expect((float) $memberPr->fresh()->current_value)->toBe(90.0);
    });
});

describe('destroy', function (): void {
    it('deletes a goal owned by the authenticated user', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.goals.destroy', $goal))
            ->assertNoContent();

        $this->assertDatabaseMissing('user_goals', ['id' => $goal->id]);
    });

    it('returns 403 when deleting another user goal', function (): void {
        $user = User::factory()->create();
        $otherGoal = UserGoal::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.goals.destroy', $otherGoal))->assertForbidden();

        $this->assertDatabaseHas('user_goals', ['id' => $otherGoal->id]);
    });

    it('returns 403 when an admin tries to delete another user goal or personal record', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $memberGoal = UserGoal::factory()->for($member)->personalRecord('Deadlift')->create();

        Sanctum::actingAs($admin);

        $this->deleteJson(route('api.v1.goals.destroy', $memberGoal))->assertForbidden();

        $this->assertDatabaseHas('user_goals', ['id' => $memberGoal->id]);
    });
});
