<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserApiKey;

class UserApiKeyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, UserApiKey $apiKey): bool
    {
        return $user->id === $apiKey->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, UserApiKey $apiKey): bool
    {
        return $user->id === $apiKey->user_id;
    }

    public function delete(User $user, UserApiKey $apiKey): bool
    {
        return $user->id === $apiKey->user_id;
    }
}
