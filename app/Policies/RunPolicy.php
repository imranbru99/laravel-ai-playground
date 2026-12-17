<?php

namespace App\Policies;

use App\Models\Run;
use App\Models\User;

class RunPolicy
{
    public function view(User $user, Run $run): bool
    {
        return $user->id === $run->user_id;
    }

    public function delete(User $user, Run $run): bool
    {
        return $user->id === $run->user_id;
    }
}
