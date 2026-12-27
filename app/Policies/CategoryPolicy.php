<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    /**
     * Determine if user can view category index.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('categories.view');
    }

    /**
     * Determine if user can view a category.
     */
    public function view(User $user, Category $category): bool
    {
        return $user->hasPermission('categories.view');
    }

    /**
     * Determine if user can create categories.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('categories.create');
    }

    /**
     * Determine if user can update a category.
     */
    public function update(User $user, Category $category): bool
    {
        return $user->hasPermission('categories.edit');
    }

    /**
     * Determine if user can delete a category.
     */
    public function delete(User $user, Category $category): bool
    {
        return $user->hasPermission('categories.delete');
    }

    /**
     * Determine if user can reorder categories.
     */
    public function reorder(User $user): bool
    {
        return $user->hasPermission('categories.edit');
    }
}
