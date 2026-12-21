<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * Seed a few comments on published articles so the comment
     * section is not empty on a fresh install. Drafts get none:
     * comments only exist on the public article page.
     */
    public function run(): void
    {
        $ridha = User::where('email', 'ridha@miniblog.test')->firstOrFail();
        $aisyah = User::where('email', 'aisyah@miniblog.test')->firstOrFail();
        $admin = User::where('email', 'admin@miniblog.test')->firstOrFail();

        $comments = [
            'getting-started-with-laravel-12' => [
                [$aisyah, 'Followed this on a fresh laptop and had the blog running before my coffee went cold. The SQLite default really does keep the setup boring.'],
                [$admin, 'Good write-up. One tip: run `php artisan about` after setup to confirm the PHP and Laravel versions match what you expect.'],
            ],
            'eloquent-relationships-without-the-magic' => [
                [$ridha, 'The hasMany / belongsTo pair is exactly how articles and comments relate in this blog — worth reading before slice 3.'],
            ],
            'why-every-blog-needs-slugs-not-ids-in-urls' => [
                [$aisyah, 'Readable URLs also make shared links self-explaining. I would only add: keep the slug stable after publishing, or old links break.'],
                [$ridha, 'Agreed — that is why editing a title here does not regenerate the slug.'],
            ],
            'a-checklist-before-you-publish' => [
                [$admin, 'Printing this one for the wall. The excerpt check alone saves every article card on the home page.'],
            ],
        ];

        foreach ($comments as $slug => $rows) {
            $article = Article::where('slug', $slug)->firstOrFail();

            foreach ($rows as [$user, $body]) {
                Comment::create([
                    'article_id' => $article->id,
                    'user_id' => $user->id,
                    'body' => $body,
                ]);
            }
        }
    }
}
