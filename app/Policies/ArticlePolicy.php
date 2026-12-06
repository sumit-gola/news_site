<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/**
 * ArticlePolicy — enforces granular authorization for article operations.
 *
 * Article management is restricted to admins.
 */
class ArticlePolicy
{
    /**
     * Determine if user can view the article index.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can view a specific article.
     */
    public function view(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can create an article.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can update an article.
     */
    public function update(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can delete an article.
     */
    public function delete(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can submit article for approval.
     */
    public function submitForApproval(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can approve an article.
     */
    public function approve(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can reject an article.
     */
    public function reject(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can publish an article directly (draft → published).
     */
    public function publish(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can restore a deleted article.
     */
    public function restore(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if user can permanently delete an article.
     */
    public function forceDelete(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }
}
