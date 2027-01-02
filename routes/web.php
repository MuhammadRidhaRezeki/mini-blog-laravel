<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\MyArticleController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'index'])->name('home');
Route::get('/articles/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/feed', FeedController::class)->name('feed.rss');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
// Generated (not a static file) so the Sitemap line is absolute.
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');
Route::get('/authors/{author}', [AuthorController::class, 'show'])->name('authors.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Article management: authors manage their own, admins manage all.
    // These live under /my-articles, so there is no clash with the
    // public /articles/{slug} route.
    Route::resource('my-articles', MyArticleController::class)
        ->except(['show'])
        ->parameters(['my-articles' => 'article']);
    Route::post('/my-articles/{article}/toggle-publish', [MyArticleController::class, 'togglePublish'])
        ->name('my-articles.toggle-publish');

    // Category management: admins only (enforced in the controller).
    Route::resource('categories', CategoryController::class)
        ->except(['show']);

    // Comments: any logged-in reader may post on a published article;
    // deletion rights are checked in the controller.
    Route::post('/articles/{article:slug}/comments', [CommentController::class, 'store'])
        ->name('articles.comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
        ->name('comments.destroy');

    // Bookmarks: a private reading list per reader. Saving is
    // idempotent; the list shows live articles only.
    Route::get('/bookmarks', [BookmarkController::class, 'index'])
        ->name('bookmarks.index');
    Route::post('/articles/{article:slug}/bookmark', [BookmarkController::class, 'store'])
        ->name('articles.bookmark.store');
    Route::delete('/articles/{article:slug}/bookmark', [BookmarkController::class, 'destroy'])
        ->name('articles.bookmark.destroy');

    // Likes: a public thumbs-up per reader. Liking is idempotent;
    // the count is shown to everyone, guests included.
    Route::post('/articles/{article:slug}/like', [LikeController::class, 'store'])
        ->name('articles.like.store');
    Route::delete('/articles/{article:slug}/like', [LikeController::class, 'destroy'])
        ->name('articles.like.destroy');
});
