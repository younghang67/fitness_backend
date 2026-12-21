<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole('admin');
    }

    public function view(User $authUser, User $target): bool
    {
        return $authUser->is($target) || $authUser->hasRole('admin');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole('admin');
    }

    public function update(User $authUser, User $target): bool
    {
        return $authUser->is($target);
    }

    public function deactivate(User $authUser, User $target): bool
    {
        return $authUser->hasRole('admin') && ! $authUser->is($target);
    }

    public function activate(User $authUser, User $target): bool
    {
        return $authUser->hasRole('admin') && ! $authUser->is($target);
    }

    public function delete(User $authUser, User $target): bool
    {
        return $authUser->is($target) || $authUser->hasRole('admin');
    }
}
