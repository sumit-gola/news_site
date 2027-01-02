<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    private function withinScope(User $user, Article $article): bool
    {
        return $user->isAdmin() || $article->user_id === $user->id;
    }

    private function ownDraft(User $user, Article $article): bool
    {
        return $article->user_id === $user->id
            && in_array($article->status, ['draft', 'rejected'], true);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('articles.view')
            || $user->hasPermission('articles.view_own')
            || $user->hasPermission('articles.manage_own');
    }

    public function view(User $user, Article $article): bool
    {
        return $this->viewAny($user) && ($article->user_id === $user->id
            || $user->canViewAllArticles());
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('articles.create') || $user->hasPermission('articles.manage_own');
    }

    public function update(User $user, Article $article): bool
    {
        return ($this->withinScope($user, $article) && $user->hasPermission('articles.edit'))
            || ($this->ownDraft($user, $article)
                && ($user->hasPermission('articles.edit_own') || $user->hasPermission('articles.manage_own')));
    }

    public function changeAuthor(User $user, Article $article): bool
    {
        return $user->isAdmin() && $user->hasPermission('articles.edit');
    }

    public function delete(User $user, Article $article): bool
    {
        return ($this->withinScope($user, $article) && $user->hasPermission('articles.delete'))
            || ($this->ownDraft($user, $article)
                && ($user->hasPermission('articles.delete_own') || $user->hasPermission('articles.manage_own')));
    }

    public function submitForApproval(User $user, Article $article): bool
    {
        return $this->update($user, $article);
    }

    public function approve(User $user, Article $article): bool
    {
        return $this->reject($user, $article) && $user->hasPermission('articles.publish');
    }

    public function reject(User $user, Article $article): bool
    {
        return $user->isAdmin() && $user->hasPermission('articles.approve');
    }

    public function publish(User $user, Article $article): bool
    {
        return ($this->withinScope($user, $article) && $user->hasPermission('articles.publish'))
            || ($article->user_id === $user->id && $user->hasPermission('articles.publish_own'));
    }

    public function restore(User $user, Article $article): bool
    {
        return $this->delete($user, $article);
    }

    public function forceDelete(User $user, Article $article): bool
    {
        return $user->isAdmin() && $user->hasPermission('articles.delete');
    }
}
