<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserProfile;

class UserProfilePolicy
{
    public function view(User $user, UserProfile $userProfile): bool
    {
        return $userProfile->user_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, UserProfile $userProfile): bool
    {
        return $userProfile->user_id === $user->id || $user->hasRole('admin');
    }

    public function delete(User $user, UserProfile $userProfile): bool
    {
        return $userProfile->user_id === $user->id || $user->hasRole('admin');
    }
}
