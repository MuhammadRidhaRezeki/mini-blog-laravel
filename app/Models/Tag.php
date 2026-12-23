<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    /** Most tags a single article may carry. */
    public const MAX_PER_ARTICLE = 10;

    /** Longest a single tag name may be, in characters. */
    public const MAX_NAME_LENGTH = 40;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * Articles carrying this tag.
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    /**
     * Published articles carrying this tag (for public counts).
     */
    public function publishedArticles(): BelongsToMany
    {
        return $this->articles()->published();
    }

    /**
     * Parse the comma-separated tag field from the article form into a
     * clean list of names: trimmed, inner whitespace collapsed, a leading
     * "#" dropped, empties removed, and duplicates folded together by
     * slug — so "Web Dev", "web-dev" and "#web dev" are one tag, keeping
     * the first spelling the author typed.
     *
     * @return list<string>
     */
    public static function parseNames(?string $input): array
    {
        $names = [];

        foreach (explode(',', (string) $input) as $part) {
            $name = Str::of($part)->trim()->ltrim('#')->squish()->toString();
            $slug = Str::slug($name);

            if ($name === '' || $slug === '' || isset($names[$slug])) {
                continue;
            }

            $names[$slug] = $name;
        }

        return array_values($names);
    }

    /**
     * Resolve tag names to ids, creating any tag that does not exist yet.
     * Identity is the slug, so an existing tag is reused (and keeps its
     * original display name) however the author capitalised it this time.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    public static function idsForNames(array $names): array
    {
        return collect($names)
            ->map(fn (string $name) => static::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            )->id)
            ->all();
    }

    /**
     * Generate the URL slug from the name when it is not set explicitly.
     */
    protected static function booted(): void
    {
        static::creating(function (Tag $tag) {
            $tag->slug ??= Str::slug($tag->name);
        });
    }
}
