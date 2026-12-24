<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ridha = User::where('email', 'ridha@miniblog.test')->firstOrFail();
        $aisyah = User::where('email', 'aisyah@miniblog.test')->firstOrFail();

        $category = fn (string $slug) => Category::where('slug', $slug)->firstOrFail()->id;

        $articles = [
            [
                'user_id' => $ridha->id,
                'category_id' => $category('laravel'),
                'title' => 'Getting started with Laravel 12',
                'excerpt' => 'Install Laravel, run the migrations, and serve your first page — the whole setup in under ten minutes.',
                'body' => <<<'BODY'
                    Laravel 12 keeps the setup boring on purpose: one `composer create-project`
                    command, a SQLite database file, and `php artisan serve`.

                    ## The four commands

                    ```bash
                    composer create-project laravel/laravel mini-blog
                    cd mini-blog
                    php artisan migrate
                    php artisan serve
                    ```

                    Open http://localhost:8000 and you are looking at a working application.
                    From there the structure is always the same: routes in `routes/web.php`,
                    logic in controllers, data in Eloquent models, and HTML in Blade views.
                    Everything in this blog follows that shape, so reading the code is the
                    fastest way to learn how it fits together.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subDays(9),
            ],
            [
                'user_id' => $ridha->id,
                'category_id' => $category('php'),
                'title' => 'Eloquent relationships without the magic',
                'excerpt' => 'hasMany, belongsTo and the query builder underneath — what actually happens when you call $user->articles.',
                'body' => <<<'BODY'
                    A relationship method is just a query builder with the foreign key filled
                    in for you. `$user->articles` runs `select * from articles where user_id = ?`,
                    and `$article->author` runs the same lookup in reverse.

                    Three habits keep relationships fast: eager-load with `with()` whenever
                    you loop, add an index on every foreign key, and keep the relationship
                    method — not a raw query — as the single place that knows how two tables
                    connect. When a page gets slow, `DB::listen` or the query log will show
                    you the N+1 query before your users feel it.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subDays(7),
            ],
            [
                'user_id' => $aisyah->id,
                'category_id' => $category('tutorial'),
                'title' => 'Your first CRUD: articles from scratch',
                'excerpt' => 'Create, read, update and delete an article with a form request, a resource controller and a Blade form.',
                'body' => <<<'BODY'
                    CRUD is four routes, one controller and two views. Start with the resource
                    route, then write the controller methods in order: `index` lists, `create`
                    shows the form, `store` validates and saves, `show` displays one record,
                    `edit` shows the form filled in, `update` validates and saves again, and
                    `destroy` deletes.

                    Validation belongs in a form request, not in the controller, so the same
                    rules guard both the create and the edit form. And always redirect after
                    a successful POST — the browser refresh then reloads the page instead of
                    submitting the form twice.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subDays(5),
            ],
            [
                'user_id' => $aisyah->id,
                'category_id' => $category('web-development'),
                'title' => 'Why every blog needs slugs, not IDs, in URLs',
                'excerpt' => 'Readable URLs are a feature: they tell readers and search engines what the page is before it loads.',
                'body' => <<<'BODY'
                    Compare `/articles/42` with `/articles/getting-started-with-laravel-12`.
                    The second one is shareable, memorable and honest about what it links to.

                    Generate the slug from the title when the article is created, keep it
                    unique with a database constraint, and look the article up by slug in the
                    route. If a title ever changes, keep the old slug working with a redirect
                    instead of breaking every link that pointed at it.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subDays(3),
            ],
            [
                'user_id' => $ridha->id,
                'category_id' => $category('laravel'),
                'title' => 'Seeders that make demos believable',
                'excerpt' => 'Seed data is documentation: it shows what the app is for better than any paragraph in the README.',
                'body' => <<<'BODY'
                    A fresh clone should be one command away from a blog that looks alive.
                    Good seed data uses realistic names, real-looking article bodies and dates
                    spread over the past two weeks — not ten rows of "Test 1" through "Test 10".

                    Keep seeders small and named after what they seed, call them in order
                    from `DatabaseSeeder`, and never put demo passwords anywhere except the
                    README, where the reader expects to find them.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subDay(),
            ],
            [
                'user_id' => $ridha->id,
                'category_id' => $category('notes'),
                'title' => 'A checklist before you publish',
                'excerpt' => 'Five checks that catch most embarrassing posts: links, code blocks, typos, the excerpt, and the date.',
                'body' => <<<'BODY'
                    1. Click every link — including the ones inside code samples.
                    2. Run every code block yourself; copy-paste from a real terminal.
                    3. Read the post out loud once; your ears catch typos your eyes skip.
                    4. Check the excerpt, because that is what the list page actually shows.
                    5. Confirm the publish date, so the post does not land in the future.

                    The draft status exists so this checklist happens before readers see the
                    post, not after.
                    BODY,
                'status' => 'published',
                'published_at' => now()->subHours(5),
            ],
            [
                'user_id' => $aisyah->id,
                'category_id' => $category('tutorial'),
                'title' => 'Draft: adding comments to the blog',
                'excerpt' => 'Work in progress — the plan for comments, moderation, and the migration that will carry them.',
                'body' => <<<'BODY'
                    This is a draft, so it is not on the public blog yet. The plan: a comments
                    table with `article_id`, `user_id` and `body`, a `hasMany` on Article, and
                    a small form under each article. Comments from guests stay out of slice 2;
                    only logged-in readers may comment, and the article author may delete any
                    comment on their own article.
                    BODY,
                'status' => 'draft',
                'published_at' => null,
            ],
            [
                'user_id' => $ridha->id,
                'category_id' => $category('php'),
                'title' => 'Draft: PHP 8.3 features worth using',
                'excerpt' => 'Work in progress — typed class constants, json_validate, and the small things that remove boilerplate.',
                'body' => <<<'BODY'
                    Still a draft. The shortlist for this post: typed class constants so a
                    typo becomes a compile-time error, `json_validate()` for checking payloads
                    without decoding them twice, and readonly classes for the small value
                    objects that carry data between layers.
                    BODY,
                'status' => 'draft',
                'published_at' => null,
            ],
        ];

        foreach ($articles as $article) {
            Article::create($article);
        }
    }
}
