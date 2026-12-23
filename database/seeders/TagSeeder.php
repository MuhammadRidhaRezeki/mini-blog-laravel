<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    /**
     * Tag the seeded articles so the tag filter and sidebar are not
     * empty on a fresh install. Drafts are tagged too — their tags only
     * join the public counts once the article is published.
     */
    public function run(): void
    {
        $tags = [
            'getting-started-with-laravel-12' => ['Laravel', 'Setup', 'SQLite'],
            'eloquent-relationships-without-the-magic' => ['Eloquent', 'Database', 'Laravel'],
            'your-first-crud-articles-from-scratch' => ['CRUD', 'Tutorial', 'Blade'],
            'why-every-blog-needs-slugs-not-ids-in-urls' => ['SEO', 'URLs'],
            'seeders-that-make-demos-believable' => ['Database', 'Seeders'],
            'a-checklist-before-you-publish' => ['Publishing', 'Writing'],
            'draft-adding-comments-to-the-blog' => ['Comments'],
            'draft-php-83-features-worth-using' => ['PHP 8.3'],
        ];

        foreach ($tags as $slug => $names) {
            Article::where('slug', $slug)->firstOrFail()
                ->tags()->sync(Tag::idsForNames($names));
        }
    }
}
