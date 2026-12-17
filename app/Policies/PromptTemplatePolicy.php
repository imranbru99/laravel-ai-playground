<?php

namespace App\Policies;

use App\Models\PromptTemplate;
use App\Models\User;

class PromptTemplatePolicy
{
    public function view(?User $user, PromptTemplate $template): bool
    {
        if ($template->is_public || $template->isSystem()) {
            return true;
        }

        return $user instanceof User && $user->id === $template->user_id;
    }

    public function update(User $user, PromptTemplate $template): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $template->user_id === $user->id;
    }

    public function delete(User $user, PromptTemplate $template): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $template->user_id === $user->id;
    }
}
