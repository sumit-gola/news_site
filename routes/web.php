<?php

use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\MediaController as ApiMediaController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorImageController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

// ── Admin Routes ──────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {

    // User Management
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::post('users', [UserController::class, 'store'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:users.create')->name('users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:users.edit')->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:users.delete')->name('users.destroy');
    Route::delete('users', [UserController::class, 'bulkDestroy'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:users.delete')->name('users.bulk-destroy');
    Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:users.edit')->name('users.toggle-status');

    // Role & Permission Management
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:roles.create')->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:roles.edit')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware(\App\Http\Middleware\ManageAccess::class)->middleware('permission:roles.delete')->name('roles.destroy');

    // Admin publishing shortcut
    Route::get('articles', [ArticleController::class, 'adminIndex'])->name('articles.index');
    Route::patch('articles/bulk-action', [ArticleController::class, 'bulkAction'])->middleware('permission:articles.approve,articles.publish,articles.delete,articles.manage_own,articles.delete_own,articles.publish_own')->name('articles.bulk-action');
    Route::post('articles/{article}/publish', [ArticleController::class, 'publish'])->name('articles.publish');

    // Comment Management
    Route::get('comments/dashboard', [AdminCommentController::class, 'dashboard'])->middleware('permission:comments.manage')->name('comments.dashboard');
    Route::get('comments', [AdminCommentController::class, 'index'])->middleware('permission:comments.manage')->name('comments.index');
    Route::patch('comments/bulk-action', [AdminCommentController::class, 'bulkAction'])->middleware('permission:comments.manage')->name('comments.bulk-action');
    Route::put('comments/{comment}', [AdminCommentController::class, 'update'])->middleware('permission:comments.manage')->name('comments.update');
    Route::patch('comments/{comment}/approve', [AdminCommentController::class, 'approve'])->middleware('permission:comments.manage')->name('comments.approve');
    Route::patch('comments/{comment}/reject', [AdminCommentController::class, 'reject'])->middleware('permission:comments.manage')->name('comments.reject');
    Route::patch('comments/{comment}/spam', [AdminCommentController::class, 'spam'])->middleware('permission:comments.manage')->name('comments.spam');
    Route::patch('comments/{comment}/restore', [AdminCommentController::class, 'restore'])->middleware('permission:comments.manage')->name('comments.restore');
    Route::delete('comments/{comment}/force', [AdminCommentController::class, 'forceDestroy'])->middleware('permission:comments.manage')->name('comments.force-destroy');
    Route::delete('comments/{comment}', [AdminCommentController::class, 'destroy'])->middleware('permission:comments.manage')->name('comments.destroy');

    // Media Library
    Route::get('media', [MediaController::class, 'index'])->middleware('permission:media.view')->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->middleware('permission:media.upload')->name('media.store');
    Route::put('media/{media}', [MediaController::class, 'update'])->middleware('permission:media.edit')->name('media.update');
    Route::delete('media/bulk', [MediaController::class, 'bulkDestroy'])->middleware('permission:media.delete')->name('media.bulk-destroy');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->middleware('permission:media.delete')->name('media.destroy');
});

// Editorial routes
Route::middleware(['auth'])->group(function () {

    // ── Category Management ──
    Route::get('categories', [CategoryController::class, 'index'])->middleware('permission:categories.view')->name('categories.index');
    Route::get('categories/create', [CategoryController::class, 'create'])->middleware('permission:categories.create')->name('categories.create');
    Route::post('categories', [CategoryController::class, 'store'])->middleware('permission:categories.create')->name('categories.store');
    Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->middleware('permission:categories.edit')->name('categories.edit');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->middleware('permission:categories.edit')->name('categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete')->name('categories.destroy');
    Route::post('categories/reorder', [CategoryController::class, 'reorder'])->middleware('permission:categories.edit')->name('categories.reorder');
    Route::get('categories/list', [CategoryController::class, 'list'])->middleware('permission:categories.view')->name('categories.list');

    // ── Editor Image Upload ──
    Route::post('editor/images/upload', [EditorImageController::class, 'upload'])->middleware('permission:media.upload')->name('editor.images.upload');

    // ── CMS Page Management ──
    Route::get('pages', [PageController::class, 'index'])->name('pages.index');
    Route::get('pages/create', [PageController::class, 'create'])->name('pages.create');
    Route::post('pages', [PageController::class, 'store'])->name('pages.store');
    Route::get('pages/{page:slug}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('pages/{page:slug}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('pages/{page:slug}', [PageController::class, 'destroy'])->name('pages.destroy');
    Route::post('pages/{page:slug}/duplicate', [PageController::class, 'duplicate'])->name('pages.duplicate');
    Route::patch('pages/{page:slug}/publish', [PageController::class, 'publish'])->name('pages.publish');
    Route::patch('pages/{page:slug}/unpublish', [PageController::class, 'unpublish'])->name('pages.unpublish');

    // ── Article Management ──
    Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('articles/create', [ArticleController::class, 'create'])->name('articles.create');
    Route::post('articles/check-headline', [ArticleController::class, 'checkHeadline'])->middleware('throttle:30,1')->name('articles.check-headline');
    Route::post('articles/preview', [ArticleController::class, 'preview'])->name('articles.preview');
    Route::post('articles', [ArticleController::class, 'store'])->name('articles.store');
    Route::get('articles/{article}', [ArticleController::class, 'show'])->name('articles.show');
    Route::get('articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
    Route::post('articles/{article}/preview', [ArticleController::class, 'previewEdit'])->name('articles.preview-edit');
    Route::put('articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
    Route::delete('articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
    Route::post('articles/{article}/submit', [ArticleController::class, 'submit'])->name('articles.submit');
    Route::post('articles/{article}/approve', [ArticleController::class, 'approve'])->name('articles.approve');
    Route::post('articles/{article}/reject', [ArticleController::class, 'reject'])->name('articles.reject');
});

require __DIR__.'/settings.php';

Route::middleware(['auth'])->get('/api/media', [ApiMediaController::class, 'index'])->middleware('permission:media.view')->name('api.media.index');
