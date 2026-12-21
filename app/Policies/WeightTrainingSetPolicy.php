<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeightTrainingSet;

class WeightTrainingSetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WeightTrainingSet $weightTrainingSet): bool
    {
        return $weightTrainingSet->user_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, WeightTrainingSet $weightTrainingSet): bool
    {
        return $weightTrainingSet->user_id === $user->id;
    }

    public function delete(User $user, WeightTrainingSet $weightTrainingSet): bool
    {
        return $weightTrainingSet->user_id === $user->id;
    }
}
