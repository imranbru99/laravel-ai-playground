<?php

namespace App\Policies;

use App\Models\Comparison;
use App\Models\User;

class ComparisonPolicy
{
    public function view(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }

    public function update(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }

    public function delete(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }
}
