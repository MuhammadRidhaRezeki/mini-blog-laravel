<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;

class LikeSeeder extends Seeder
{
    /**
     * Seed a few likes on published articles so the like counts
     * are not all zero on a fresh install. Drafts get none: likes
     * only exist on the public article page, and nobody likes
     * their own article here, matching how the demo data reads.
     */
    public function run(): void
    {
        $ridha = User::where('email', 'ridha@miniblog.test')->firstOrFail();
        $aisyah = User::where('email', 'aisyah@miniblog.test')->firstOrFail();
        $admin = User::where('email', 'admin@miniblog.test')->firstOrFail();

        $likes = [
            'getting-started-with-laravel-12' => [$aisyah, $admin],
            'eloquent-relationships-without-the-magic' => [$aisyah, $admin],
            'your-first-crud-articles-from-scratch' => [$ridha],
            'why-every-blog-needs-slugs-not-ids-in-urls' => [$admin],
            'a-checklist-before-you-publish' => [$aisyah, $admin],
        ];

        foreach ($likes as $slug => $users) {
            $article = Article::where('slug', $slug)->firstOrFail();

            foreach ($users as $user) {
                $user->likedArticles()->syncWithoutDetaching([$article->id]);
            }
        }
    }
}
