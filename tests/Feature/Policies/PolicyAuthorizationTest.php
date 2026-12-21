<?php

use App\Models\User;
use App\Models\UserGoal;
use App\Models\UserProfile;
use App\Models\WeightTrainingSet;
use Illuminate\Support\Facades\Gate;

describe('UserPolicy', function (): void {
    test('admins can list, create, view, deactivate, activate, and delete other users, but cannot edit other users info', function (): void {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        expect(Gate::forUser($admin)->allows('viewAny', User::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('create', User::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $target))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $admin))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $target))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('deactivate', $target))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('activate', $target))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('deactivate', $admin))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('activate', $admin))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $target))->toBeTrue();
    });

    test('regular users can manage only their own account and cannot deactivate accounts', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        expect(Gate::forUser($user)->allows('viewAny', User::class))->toBeFalse()
            ->and(Gate::forUser($user)->allows('create', User::class))->toBeFalse()
            ->and(Gate::forUser($user)->allows('view', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('update', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('delete', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('deactivate', $user))->toBeFalse()
            ->and(Gate::forUser($user)->allows('activate', $user))->toBeFalse()
            ->and(Gate::forUser($user)->allows('view', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('update', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('deactivate', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('activate', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('delete', $otherUser))->toBeFalse();
    });
});

describe('UserProfilePolicy', function (): void {
    test('owners can manage their profile while admins have read-only access and other users have no access', function (): void {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $profile = UserProfile::factory()->for($owner)->create();

        expect(Gate::forUser($owner)->allows('create', UserProfile::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('view', $profile))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('update', $profile))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('delete', $profile))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $profile))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $profile))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $profile))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('view', $profile))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $profile))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $profile))->toBeFalse();
    });
});

describe('UserGoalPolicy', function (): void {
    test('owners can manage their goals while admins can only view other users goals and prs', function (): void {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $goal = UserGoal::factory()->for($owner)->create();

        expect(Gate::forUser($owner)->allows('viewAny', UserGoal::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('create', UserGoal::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('view', $goal))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('update', $goal))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('delete', $goal))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $goal))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $goal))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $goal))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('view', $goal))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $goal))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $goal))->toBeFalse();
    });
});

describe('WeightTrainingSetPolicy', function (): void {
    test('owners can manage their weight training sets while admins can only view other users sets', function (): void {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $set = WeightTrainingSet::factory()->for($owner)->create();

        expect(Gate::forUser($owner)->allows('viewAny', WeightTrainingSet::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('create', WeightTrainingSet::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('view', $set))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('update', $set))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('delete', $set))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $set))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $set))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $set))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('view', $set))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $set))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $set))->toBeFalse();
    });
});
