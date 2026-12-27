<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /**
     * Determine if user can view the article index.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('articles.view');
    }

    /**
     * Determine if user can view a specific article.
     */
    public function view(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.view');
    }

    /**
     * Determine if user can create an article.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('articles.create');
    }

    /**
     * Determine if user can update an article.
     */
    public function update(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.edit')
            || ($user->hasPermission('articles.edit_own')
                && $article->user_id === $user->id
                && in_array($article->status, ['draft', 'rejected'], true));
    }

    /**
     * Determine if user can delete an article.
     */
    public function delete(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.delete');
    }

    /**
     * Determine if user can submit article for approval.
     */
    public function submitForApproval(User $user, Article $article): bool
    {
        return $this->update($user, $article);
    }

    /**
     * Determine if user can approve an article.
     */
    public function approve(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.approve') && $user->hasPermission('articles.publish');
    }

    /**
     * Determine if user can reject an article.
     */
    public function reject(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.approve');
    }

    /**
     * Determine if user can publish an article directly (draft → published).
     */
    public function publish(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.publish');
    }

    /**
     * Determine if user can restore a deleted article.
     */
    public function restore(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.delete');
    }

    /**
     * Determine if user can permanently delete an article.
     */
    public function forceDelete(User $user, Article $article): bool
    {
        return $user->hasPermission('articles.delete');
    }
}
