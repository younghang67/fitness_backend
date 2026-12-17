<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::updateOrCreate(
            ['email' => 'asdf@gmail.com'],
            [
                'name' => 'admin',
                'password' => 'asdfasdf',
                'email_verified_at' => now(),
            ],
        );

        $admin->syncRoles([$adminRole]);
    }
}
