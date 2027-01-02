<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;

    /**
     * Publication statuses.
     *
     * - draft: visible only to its author (and the admin) on the dashboard.
     * - published: visible to everyone on the public blog — unless
     *   `published_at` is in the future, in which case the article is
     *   scheduled: hidden everywhere public until that moment, then
     *   live automatically (no cron job flips a flag; the published
     *   scope simply starts matching it).
     *
     * @var list<string>
     */
    public const STATUSES = ['draft', 'published'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'cover_image',
        'body',
        'status',
        'category_id',
        'user_id',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * The author of the article.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The category of the article.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Comments left on the article, oldest first (conversation order).
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->oldest();
    }

    /**
     * Tags on the article, alphabetical by name.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * Readers who saved this article to their reading list.
     * Bookmarks are private: this relation is never shown publicly,
     * it exists so the pivot has both sides (and cascades cleanly).
     */
    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks')
            ->withTimestamps();
    }

    /**
     * Readers who liked this article. Unlike bookmarks, the like
     * count is public: it is shown on the home-page card and the
     * article page (via withCount('likedBy') / loadCount()).
     */
    public function likedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'article_likes')
            ->withTimestamps();
    }

    /**
     * Only published articles.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Only draft articles.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Only scheduled articles: marked published, but their publish
     * moment is still in the future, so they are not public yet.
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '>', now());
    }

    /**
     * Full-text-ish search over title, excerpt and body.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', $term)
                ->orWhere('excerpt', 'like', $term)
                ->orWhere('body', 'like', $term);
        });
    }

    /**
     * Public URL of the cover image, or null when the article has none.
     * The file lives on the public disk; run `php artisan storage:link`
     * once so /storage/... resolves.
     */
    public function coverUrl(): ?string
    {
        return $this->cover_image
            ? Storage::disk('public')->url($this->cover_image)
            : null;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    /**
     * Marked published but not public yet: the publish moment is
     * still ahead. It goes live on its own when the time arrives.
     */
    public function isScheduled(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    /**
     * The state a reader/author actually sees: 'draft', 'scheduled'
     * or 'published' (live). The stored status stays draft/published;
     * 'scheduled' is derived from the publish date.
     */
    public function publicationState(): string
    {
        return match (true) {
            $this->isScheduled() => 'scheduled',
            $this->isPublished() => 'published',
            default => 'draft',
        };
    }

    /**
     * Render the Markdown body as safe HTML.
     *
     * Raw HTML in the body is stripped and unsafe link schemes
     * (javascript:, data:, ...) are neutralised, so an author can
     * never inject markup or script into a reader's page. Comments
     * deliberately stay plain text; only article bodies are Markdown.
     */
    public function bodyHtml(): string
    {
        return Str::markdown($this->body ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * The body as plain text (Markdown syntax removed), for excerpts
     * and reading-time estimates.
     */
    public function plainTextBody(): string
    {
        $text = strip_tags($this->bodyHtml());

        return trim(preg_replace('/\s+/', ' ', html_entity_decode($text, ENT_QUOTES, 'UTF-8')));
    }

    /**
     * Estimated reading time in whole minutes (200 words per minute).
     */
    public function readingTimeMinutes(): int
    {
        $words = str_word_count($this->plainTextBody());

        return max(1, (int) ceil($words / 200));
    }

    /**
     * Generate the URL slug from the title when it is not set explicitly,
     * and fill the excerpt from the body when it is empty.
     */
    protected static function booted(): void
    {
        static::creating(function (Article $article) {
            $article->slug ??= Str::slug($article->title);

            if (empty($article->excerpt)) {
                $article->excerpt = Str::limit($article->plainTextBody(), 160);
            }

            if ($article->status === 'published' && $article->published_at === null) {
                $article->published_at = now();
            }
        });

        // The cover file belongs to the article: deleting the article
        // must not leave an orphaned upload on the public disk.
        static::deleting(function (Article $article) {
            if ($article->cover_image) {
                Storage::disk('public')->delete($article->cover_image);
            }
        });
    }
}
