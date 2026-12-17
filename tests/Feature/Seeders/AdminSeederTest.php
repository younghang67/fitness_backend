<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds an admin user with the admin role', function (): void {
    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'asdf@gmail.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('admin')
        ->and(Hash::check('asdfasdf', $admin->password))->toBeTrue()
        ->and($admin->getRoleNames()->all())->toBe(['admin']);
});

it('updates an existing user with the same email to admin role idempotently', function (): void {
    $existing = User::factory()->member()->create([
        'name' => 'Test User',
        'email' => 'asdf@gmail.com',
    ]);

    $this->seed(AdminSeeder::class);

    $existing->refresh();

    expect(User::where('email', 'asdf@gmail.com')->count())->toBe(1)
        ->and($existing->name)->toBe('admin')
        ->and(Hash::check('asdfasdf', $existing->password))->toBeTrue()
        ->and($existing->getRoleNames()->all())->toBe(['admin']);
});
