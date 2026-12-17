<?php

use App\Models\User;
use App\Models\UserGoal;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Gate;

describe('UserPolicy', function (): void {
    test('admins can perform all actions on any user', function (): void {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        expect(Gate::forUser($admin)->allows('viewAny', User::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('create', User::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $target))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $target))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('delete', $target))->toBeTrue();
    });

    test('regular users can manage only their own account', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        expect(Gate::forUser($user)->allows('viewAny', User::class))->toBeFalse()
            ->and(Gate::forUser($user)->allows('create', User::class))->toBeFalse()
            ->and(Gate::forUser($user)->allows('view', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('update', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('delete', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('view', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('update', $otherUser))->toBeFalse()
            ->and(Gate::forUser($user)->allows('delete', $otherUser))->toBeFalse();
    });
});

describe('UserProfilePolicy', function (): void {
    test('owners and admins can manage a user profile while other users cannot', function (): void {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $profile = UserProfile::factory()->for($owner)->create();

        expect(Gate::forUser($owner)->allows('create', UserProfile::class))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('view', $profile))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('update', $profile))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('delete', $profile))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $profile))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $profile))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('delete', $profile))->toBeTrue()
            ->and(Gate::forUser($otherUser)->allows('view', $profile))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $profile))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $profile))->toBeFalse();
    });
});

describe('UserGoalPolicy', function (): void {
    test('owners and admins can manage a user goal while other users cannot', function (): void {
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
            ->and(Gate::forUser($admin)->allows('update', $goal))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('delete', $goal))->toBeTrue()
            ->and(Gate::forUser($otherUser)->allows('view', $goal))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $goal))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $goal))->toBeFalse();
    });
});
