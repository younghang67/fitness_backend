<?php

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

describe('register', function (): void {
    it('creates a user account and issues a sanctum bearer token', function (): void {
        $response = $this->postJson(route('api.v1.auth.register'), [
            'name' => 'Alex Rivera',
            'email' => 'alex@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'device_name' => 'ios-app',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Alex Rivera')
            ->assertJsonPath('data.email', 'alex@example.com')
            ->assertJsonPath('data.role', 'member')
            ->assertJsonPath('data.roles', ['member'])
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'roles', 'created_at'], 'token']);

        $user = User::where('email', 'alex@example.com')->first();
        expect($user)->not->toBeNull()
            ->and($user->hasRole('member'))->toBeTrue()
            ->and(Hash::check('StrongPass123!', $user->password))->toBeTrue()
            ->and($user->tokens()->count())->toBe(1);
    });

    it('rejects registration with missing required fields', function (): void {
        $this->postJson(route('api.v1.auth.register'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    });

    it('rejects registration with a duplicate email', function (): void {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson(route('api.v1.auth.register'), [
            'name' => 'Another User',
            'email' => 'taken@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    });
});

describe('login', function (): void {
    it('authenticates a user and returns a sanctum bearer token', function (): void {
        $user = User::factory()->member()->create([
            'email' => 'athlete@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response = $this->postJson(route('api.v1.auth.login'), [
            'email' => 'athlete@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'member')
            ->assertJsonPath('data.roles', ['member'])
            ->assertJsonStructure(['data', 'token']);

        expect($user->tokens()->count())->toBe(1);
    });

    it('returns 422 when credentials are invalid', function (): void {
        User::factory()->create([
            'email' => 'athlete@example.com',
            'password' => 'SecretPass123!',
        ]);

        $this->postJson(route('api.v1.auth.login'), [
            'email' => 'athlete@example.com',
            'password' => 'WrongPassword!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The provided credentials are incorrect.']);
    });

    it('returns 403 when a deactivated user attempts to log in', function (): void {
        $user = User::factory()->member()->deactivated()->create([
            'email' => 'inactive@example.com',
            'password' => 'SecretPass123!',
        ]);

        $this->postJson(route('api.v1.auth.login'), [
            'email' => 'inactive@example.com',
            'password' => 'SecretPass123!',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated.');

        expect($user->tokens()->count())->toBe(0);
    });

    it('returns 429 after exceeding login rate limit', function (): void {
        User::factory()->create([
            'email' => 'throttled@example.com',
            'password' => 'SecretPass123!',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('api.v1.auth.login'), [
                'email' => 'throttled@example.com',
                'password' => 'WrongPassword!',
            ])->assertUnprocessable();
        }

        $this->postJson(route('api.v1.auth.login'), [
            'email' => 'throttled@example.com',
            'password' => 'WrongPassword!',
        ])->assertTooManyRequests();
    });
});

describe('me and logout', function (): void {
    it('returns 401 when unauthenticated', function (): void {
        $this->getJson(route('api.v1.auth.me'))->assertUnauthorized();
        $this->postJson(route('api.v1.auth.logout'))->assertUnauthorized();
    });

    it('returns the authenticated user with their profile and role', function (): void {
        $user = User::factory()->admin()->create();
        UserProfile::factory()->for($user)->create([
            'height_cm' => 178.0,
            'weight_kg' => 76.5,
        ]);

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.roles', ['admin'])
            ->assertJsonPath('data.profile.height_cm', 178)
            ->assertJsonPath('data.profile.weight_kg', 76.5);
    });

    it('returns 403 when a deactivated user accesses protected endpoints', function (): void {
        $user = User::factory()->member()->deactivated()->create();

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.auth.me'))
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated.');
    });

    it('revokes the current access token on logout', function (): void {
        $user = User::factory()->create();
        $plainTextToken = $user->createToken('test-device')->plainTextToken;

        $this->withToken($plainTextToken)
            ->postJson(route('api.v1.auth.logout'))
            ->assertNoContent();

        expect($user->tokens()->count())->toBe(0);
    });
});
