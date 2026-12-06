<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * PagePolicy for admin CMS management.
 */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function duplicate(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }
}
