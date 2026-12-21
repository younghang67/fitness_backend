<?php

use App\Enums\GoalStatus;
use App\Enums\MeasurementUnit;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\WeightTrainingSet;
use Laravel\Sanctum\Sanctum;

describe('authentication', function (): void {
    it('returns 401 when no token is provided', function (): void {
        $set = WeightTrainingSet::factory()->create();

        $this->getJson(route('api.v1.weight-training-sets.index'))->assertUnauthorized();
        $this->postJson(route('api.v1.weight-training-sets.store'), [])->assertUnauthorized();
        $this->getJson(route('api.v1.weight-training-sets.show', $set))->assertUnauthorized();
        $this->patchJson(route('api.v1.weight-training-sets.update', $set), [])->assertUnauthorized();
        $this->deleteJson(route('api.v1.weight-training-sets.destroy', $set))->assertUnauthorized();
    });
});

describe('index', function (): void {
    it('lists only the authenticated user sets and supports filtering', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $benchSet = WeightTrainingSet::factory()
            ->for($user)
            ->exercise('Bench Press', reps: 10, weight: 80.0, unit: MeasurementUnit::Kg, setNumber: 1)
            ->create(['performed_at' => '2026-12-10 09:00:00']);

        $squatSet = WeightTrainingSet::factory()
            ->for($user)
            ->exercise('Back Squat', reps: 5, weight: 225.0, unit: MeasurementUnit::Lb, setNumber: 2)
            ->create(['performed_at' => '2026-12-15 11:30:00']);

        WeightTrainingSet::factory()
            ->for($otherUser)
            ->exercise('Bench Press', reps: 12, weight: 90.0)
            ->create(['performed_at' => '2026-12-16 08:00:00']);

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.weight-training-sets.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $squatSet->id)
            ->assertJsonPath('data.1.id', $benchSet->id);

        $this->getJson(route('api.v1.weight-training-sets.index', ['exercise_name' => 'Bench']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $benchSet->id);

        $this->getJson(route('api.v1.weight-training-sets.index', ['weight_unit' => MeasurementUnit::Lb->value]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $squatSet->id);

        $this->getJson(route('api.v1.weight-training-sets.index', ['min_reps' => 8]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $benchSet->id);

        $this->getJson(route('api.v1.weight-training-sets.index', [
            'performed_from' => '2026-12-14',
            'performed_to' => '2026-12-15',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $squatSet->id);

        $this->getJson(route('api.v1.weight-training-sets.index', ['user_id' => $otherUser->id]))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    });

    it('lists all members sets for an admin and supports filtering by user_id and user_name', function (): void {
        $admin = User::factory()->admin()->create();
        $memberOne = User::factory()->member()->create(['name' => 'Member One']);
        $memberTwo = User::factory()->member()->create(['name' => 'Morgan Reed']);

        $setOne = WeightTrainingSet::factory()->for($memberOne)->exercise('Bench Press', reps: 8, weight: 80.0)->create();
        $setTwo = WeightTrainingSet::factory()->for($memberTwo)->exercise('Deadlift', reps: 5, weight: 140.0)->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.weight-training-sets.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'user_id', 'user' => ['id', 'name', 'email'], 'metrics' => ['volume', 'estimated_one_rep_max']]]]);

        $this->getJson(route('api.v1.weight-training-sets.index', ['user_id' => $memberOne->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $setOne->id)
            ->assertJsonPath('data.0.user.name', 'Member One');

        $this->getJson(route('api.v1.weight-training-sets.index', ['user_name' => 'morgan']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $setTwo->id)
            ->assertJsonPath('data.0.user.name', 'Morgan Reed');
    });
});

describe('store', function (): void {
    it('records a weight training set with reps and computes volume and estimated 1rm', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => '  Bench Press  ',
            'set_number' => 2,
            'reps' => 10,
            'weight' => 80.0,
            'weight_unit' => MeasurementUnit::Kg->value,
            'rpe' => 8.5,
            'rest_seconds' => 90,
            'performed_at' => '2026-12-20T16:30:00Z',
            'notes' => 'Paused on chest',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.exercise_name', 'Bench Press')
            ->assertJsonPath('data.set_number', 2)
            ->assertJsonPath('data.reps', 10)
            ->assertJsonPath('data.weight', 80)
            ->assertJsonPath('data.weight_unit', MeasurementUnit::Kg->value)
            ->assertJsonPath('data.rpe', 8.5)
            ->assertJsonPath('data.rest_seconds', 90)
            ->assertJsonPath('data.notes', 'Paused on chest')
            ->assertJsonPath('data.metrics.volume', 800)
            ->assertJsonPath('data.metrics.estimated_one_rep_max', 106.67);

        $this->assertDatabaseHas('weight_training_sets', [
            'user_id' => $user->id,
            'exercise_name' => 'Bench Press',
            'set_number' => 2,
            'reps' => 10,
            'weight' => 80.00,
            'weight_unit' => MeasurementUnit::Kg->value,
        ]);
    });

    it('records a bodyweight rep set using sensible defaults when optional fields are omitted', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => 'Pull-ups',
            'reps' => 12,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.exercise_name', 'Pull-ups')
            ->assertJsonPath('data.set_number', 1)
            ->assertJsonPath('data.reps', 12)
            ->assertJsonPath('data.weight', 0)
            ->assertJsonPath('data.weight_unit', MeasurementUnit::Kg->value)
            ->assertJsonPath('data.metrics.volume', 0)
            ->assertJsonPath('data.metrics.estimated_one_rep_max', null);

        expect($response->json('data.performed_at'))->not->toBeNull();
    });

    it('syncs active reps personal record goals without regressing on lower rep sets', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Pull-ups', start: 5.0, current: 10.0, target: 15.0, unit: MeasurementUnit::Reps)
            ->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => 'pull-ups',
            'reps' => 8,
        ])->assertCreated();

        expect((float) $goal->fresh()->current_value)->toBe(10.0)
            ->and($goal->fresh()->status)->toBe(GoalStatus::Active);

        $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => 'Pull-ups',
            'reps' => 16,
        ])->assertCreated();

        $goal->refresh();
        expect((float) $goal->current_value)->toBe(16.0)
            ->and($goal->status)->toBe(GoalStatus::Achieved)
            ->and($goal->achieved_at)->not->toBeNull();
    });

    it('syncs active weight personal record goals across kg and lb units', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Bench Press', start: 80.0, current: 90.0, target: 100.0, unit: MeasurementUnit::Kg)
            ->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => 'bench press',
            'reps' => 3,
            'weight' => 225.0,
            'weight_unit' => MeasurementUnit::Lb->value,
        ])->assertCreated();

        $goal->refresh();
        expect((float) $goal->current_value)->toBe(102.06)
            ->and($goal->status)->toBe(GoalStatus::Achieved);
    });

    it('returns 422 when required fields are missing', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.weight-training-sets.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['exercise_name', 'reps']);
    });

    it('rejects non-weight units and invalid rep or rpe values', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.weight-training-sets.store'), [
            'exercise_name' => 'Squat',
            'reps' => 0,
            'weight' => -5,
            'weight_unit' => MeasurementUnit::Reps->value,
            'rpe' => 11,
            'set_number' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'reps',
                'weight',
                'rpe',
                'set_number',
                'weight_unit' => 'Weight training sets must use kg or lb as the weight unit.',
            ]);
    });
});

describe('show', function (): void {
    it('shows a recorded set with computed metrics to its owner', function (): void {
        $user = User::factory()->create();
        $set = WeightTrainingSet::factory()
            ->for($user)
            ->exercise('Deadlift', reps: 5, weight: 120.0, unit: MeasurementUnit::Kg, setNumber: 3)
            ->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.weight-training-sets.show', $set))
            ->assertOk()
            ->assertJsonPath('data.id', $set->id)
            ->assertJsonPath('data.exercise_name', 'Deadlift')
            ->assertJsonPath('data.reps', 5)
            ->assertJsonPath('data.metrics.volume', 600)
            ->assertJsonPath('data.metrics.estimated_one_rep_max', 140);
    });

    it('allows an admin to view any member set with owner summary', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create(['name' => 'Alex Lifter']);
        $set = WeightTrainingSet::factory()->for($member)->exercise('Overhead Press', reps: 6, weight: 55.0)->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.weight-training-sets.show', $set))
            ->assertOk()
            ->assertJsonPath('data.id', $set->id)
            ->assertJsonPath('data.user.id', $member->id)
            ->assertJsonPath('data.user.name', 'Alex Lifter');
    });

    it('returns 403 when viewing another user set', function (): void {
        $user = User::factory()->create();
        $otherSet = WeightTrainingSet::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.weight-training-sets.show', $otherSet))->assertForbidden();
    });
});

describe('update', function (): void {
    it('updates a recorded set, recalculates metrics, and syncs matching pr goals', function (): void {
        $user = User::factory()->create();
        $goal = UserGoal::factory()
            ->for($user)
            ->personalRecord('Pull-ups', start: 5.0, current: 10.0, target: 12.0, unit: MeasurementUnit::Reps)
            ->create();
        $set = WeightTrainingSet::factory()
            ->for($user)
            ->bodyweight('Pull-ups', reps: 8)
            ->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.weight-training-sets.update', $set), [
            'reps' => 13,
            'weight' => 10.0,
            'rpe' => 9.0,
            'notes' => 'Added 10kg belt',
        ])
            ->assertOk()
            ->assertJsonPath('data.reps', 13)
            ->assertJsonPath('data.weight', 10)
            ->assertJsonPath('data.rpe', 9)
            ->assertJsonPath('data.notes', 'Added 10kg belt')
            ->assertJsonPath('data.metrics.volume', 130);

        $goal->refresh();
        expect((float) $goal->current_value)->toBe(13.0)
            ->and($goal->status)->toBe(GoalStatus::Achieved);
    });

    it('returns 403 when an admin tries to update another user set', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $memberGoal = UserGoal::factory()
            ->for($member)
            ->personalRecord('Bench Press', start: 60.0, current: 80.0, target: 100.0, unit: MeasurementUnit::Kg)
            ->create();
        $set = WeightTrainingSet::factory()
            ->for($member)
            ->exercise('Bench Press', reps: 5, weight: 80.0)
            ->create();

        Sanctum::actingAs($admin);

        $this->patchJson(route('api.v1.weight-training-sets.update', $set), [
            'weight' => 100.0,
        ])->assertForbidden();

        expect((float) $set->fresh()->weight)->toBe(80.0)
            ->and((float) $memberGoal->fresh()->current_value)->toBe(80.0)
            ->and($memberGoal->fresh()->status)->toBe(GoalStatus::Active);
    });

    it('rejects updating a set with a non-weight unit', function (): void {
        $user = User::factory()->create();
        $set = WeightTrainingSet::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.weight-training-sets.update', $set), [
            'weight_unit' => MeasurementUnit::Seconds->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'weight_unit' => 'Weight training sets must use kg or lb as the weight unit.',
            ]);
    });

    it('returns 403 when updating another user set', function (): void {
        $user = User::factory()->create();
        $otherSet = WeightTrainingSet::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.weight-training-sets.update', $otherSet), [
            'reps' => 20,
        ])->assertForbidden();
    });
});

describe('destroy', function (): void {
    it('deletes a recorded set owned by the authenticated user', function (): void {
        $user = User::factory()->create();
        $set = WeightTrainingSet::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.weight-training-sets.destroy', $set))
            ->assertNoContent();

        $this->assertDatabaseMissing('weight_training_sets', ['id' => $set->id]);
    });

    it('returns 403 when deleting another user set', function (): void {
        $user = User::factory()->create();
        $otherSet = WeightTrainingSet::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.weight-training-sets.destroy', $otherSet))->assertForbidden();

        $this->assertDatabaseHas('weight_training_sets', ['id' => $otherSet->id]);
    });

    it('returns 403 when an admin tries to delete another user set', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $memberSet = WeightTrainingSet::factory()->for($member)->create();

        Sanctum::actingAs($admin);

        $this->deleteJson(route('api.v1.weight-training-sets.destroy', $memberSet))->assertForbidden();

        $this->assertDatabaseHas('weight_training_sets', ['id' => $memberSet->id]);
    });
});
