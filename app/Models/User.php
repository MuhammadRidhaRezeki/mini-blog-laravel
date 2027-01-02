<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Roles available in the system.
     *
     * - admin: manages categories and every article, and promotes authors.
     * - author: writes, edits and publishes their own articles.
     *
     * Self-registration always creates an author account; the admin
     * account is created by the seeder.
     *
     * @var list<string>
     */
    public const ROLES = ['admin', 'author'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Articles written by this user.
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Articles this user saved to their private reading list,
     * most recently saved first.
     */
    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'bookmarks')
            ->withTimestamps()
            ->orderByPivot('created_at', 'desc');
    }

    /**
     * Whether this user has saved the given article.
     */
    public function hasBookmarked(Article $article): bool
    {
        return $this->bookmarks()->whereKey($article->id)->exists();
    }

    /**
     * Articles this user has liked, most recently liked first.
     */
    public function likedArticles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_likes')
            ->withTimestamps()
            ->orderByPivot('created_at', 'desc');
    }

    /**
     * Whether this user has liked the given article.
     */
    public function hasLiked(Article $article): bool
    {
        return $this->likedArticles()->whereKey($article->id)->exists();
    }

    /**
     * Comments written by this user.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Articles by this user that are live on the public blog
     * (published and not future-dated).
     */
    public function publishedArticles(): HasMany
    {
        return $this->articles()->published();
    }

    /**
     * Comments left on this user's live articles — the public
     * "comments received" stat on the author profile. Comments
     * on drafts or future-dated articles never count, matching
     * what a visitor can actually read.
     */
    public function commentsReceived(): HasManyThrough
    {
        return $this->hasManyThrough(Comment::class, Article::class)
            ->where('articles.status', 'published')
            ->whereNotNull('articles.published_at')
            ->where('articles.published_at', '<=', now());
    }

    /**
     * Up-to-two-letter initials for the avatar circle on the
     * author directory and profile (no uploaded avatars).
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        $initials = collect($words)
            ->filter()
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : '?';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return $this->role === 'author';
    }
}
