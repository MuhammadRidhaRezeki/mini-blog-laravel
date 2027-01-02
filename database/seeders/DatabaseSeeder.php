<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Note: no WithoutModelEvents here — the Category and Article
     * `creating` hooks generate slugs (and excerpts) during seeding.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            ArticleSeeder::class,
            CommentSeeder::class,
            TagSeeder::class,
            LikeSeeder::class,
        ]);
    }
}
