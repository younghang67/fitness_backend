<?php

use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

describe('authentication', function (): void {
    it('returns 401 when no token is provided', function (): void {
        $user = User::factory()->create();

        $this->getJson(route('api.v1.users.index'))->assertUnauthorized();
        $this->postJson(route('api.v1.users.store'), [])->assertUnauthorized();
        $this->getJson(route('api.v1.users.show', $user))->assertUnauthorized();
        $this->getJson(route('api.v1.users.profile.show', $user))->assertUnauthorized();
        $this->getJson(route('api.v1.users.goals.index', $user))->assertUnauthorized();
        $this->patchJson(route('api.v1.users.update', $user), [])->assertUnauthorized();
        $this->deleteJson(route('api.v1.users.destroy', $user))->assertUnauthorized();
    });
});

describe('index', function (): void {
    it('lists paginated users with profiles and goals for an admin', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create(['name' => 'Jamie Fox']);
        UserProfile::factory()->for($member)->create(['weight_kg' => 78.5]);
        UserGoal::factory()->for($member)->weightGoal()->create(['title' => 'Lean Down']);
        User::factory()->member()->create(['name' => 'Sam Taylor']);

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.users.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'role', 'roles', 'profile', 'goals', 'goals_count']], 'links', 'meta']);

        $this->getJson(route('api.v1.users.index', ['role' => 'member']))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(route('api.v1.users.index', ['search' => 'Jamie']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $member->id)
            ->assertJsonPath('data.0.profile.weight_kg', 78.5)
            ->assertJsonPath('data.0.goals_count', 1)
            ->assertJsonPath('data.0.goals.0.title', 'Lean Down');
    });

    it('returns 403 when a regular user lists accounts', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.users.index'))->assertForbidden();
    });
});

describe('store', function (): void {
    it('creates a user account for an admin', function (): void {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->postJson(route('api.v1.users.store'), [
            'name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Jordan Lee')
            ->assertJsonPath('data.email', 'jordan@example.com')
            ->assertJsonPath('data.role', 'member')
            ->assertJsonPath('data.roles', ['member']);

        $this->assertDatabaseHas('users', [
            'name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
        ]);
    });

    it('returns 403 when a regular user attempts to create another user', function (): void {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.users.store'), [
            'name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertForbidden();
    });

    it('returns 422 when required fields are missing', function (): void {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->postJson(route('api.v1.users.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    });
});

describe('show', function (): void {
    it('allows a user to view their own account', function (): void {
        $user = User::factory()->member()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.users.show', $user))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'member')
            ->assertJsonPath('data.roles', ['member']);
    });

    it('allows an admin to view a member account with profile and goals', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        UserProfile::factory()->for($member)->create(['height_cm' => 175.0]);
        $goal = UserGoal::factory()->for($member)->personalRecord('Deadlift')->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.users.show', $member))
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.role', 'member')
            ->assertJsonPath('data.profile.height_cm', 175)
            ->assertJsonPath('data.goals_count', 1)
            ->assertJsonPath('data.goals.0.id', $goal->id);
    });

    it('returns 403 when a regular user views another account', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.users.show', $otherUser))->assertForbidden();
    });
});

describe('member profile and goals', function (): void {
    it('allows an admin to view a member profile', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        UserProfile::factory()->for($member)->create(['height_cm' => 182.0, 'weight_kg' => 80.0]);

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.users.profile.show', $member))
            ->assertOk()
            ->assertJsonPath('data.user_id', $member->id)
            ->assertJsonPath('data.height_cm', 182)
            ->assertJsonStructure(['data' => ['metrics' => ['age', 'bmi', 'bmi_category', 'bmr', 'tdee']]]);
    });

    it('returns 404 when an admin views a profile for a member who has none', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.users.profile.show', $member))->assertNotFound();
    });

    it('returns 403 when a regular user views another member profile', function (): void {
        $member = User::factory()->member()->create();
        $otherMember = User::factory()->member()->create();
        UserProfile::factory()->for($otherMember)->create();

        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.users.profile.show', $otherMember))->assertForbidden();
    });

    it('allows an admin to list and filter a member goals', function (): void {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();
        $otherMember = User::factory()->member()->create();

        $weightGoal = UserGoal::factory()->for($member)->weightGoal()->create();
        $prGoal = UserGoal::factory()->for($member)->personalRecord('Bench Press')->achieved()->create();
        UserGoal::factory()->for($otherMember)->weightGoal()->create();

        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.users.goals.index', $member))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(route('api.v1.users.goals.index', [
            'user' => $member,
            'type' => GoalType::Weight->value,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $weightGoal->id);

        $this->getJson(route('api.v1.users.goals.index', [
            'user' => $member,
            'status' => GoalStatus::Achieved->value,
            'exercise_name' => 'Bench',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $prGoal->id);
    });

    it('returns 403 when a regular user lists another member goals', function (): void {
        $member = User::factory()->member()->create();
        $otherMember = User::factory()->member()->create();
        UserGoal::factory()->for($otherMember)->create();

        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.users.goals.index', $otherMember))->assertForbidden();
    });
});

describe('update', function (): void {
    it('allows a user to update their own account', function (): void {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.users.update', $user), [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new@example.com');

        $user->refresh();
        expect($user->name)->toBe('New Name')
            ->and($user->email)->toBe('new@example.com')
            ->and(Hash::check('NewSecret123!', $user->password))->toBeTrue();
    });

    it('returns 422 when updating to an email owned by another user', function (): void {
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);
        $user = User::factory()->create(['email' => 'mine@example.com']);

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.users.update', $user), [
            'email' => $existingUser->email,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    });

    it('returns 403 when a regular user updates another account', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.users.update', $otherUser), [
            'name' => 'Hacked Name',
        ])->assertForbidden();
    });
});

describe('destroy', function (): void {
    it('deletes own account along with tokens, profile, and goals', function (): void {
        $user = User::factory()->create();
        $user->createToken('mobile');
        $profile = UserProfile::factory()->for($user)->create();
        $goal = UserGoal::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.users.destroy', $user))
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('user_profiles', ['id' => $profile->id]);
        $this->assertDatabaseMissing('user_goals', ['id' => $goal->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    });

    it('returns 403 when a regular user tries to delete another account', function (): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.users.destroy', $otherUser))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherUser->id]);
    });

    it('allows an admin to delete another user account', function (): void {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        Sanctum::actingAs($admin);

        $this->deleteJson(route('api.v1.users.destroy', $target))
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    });
});
