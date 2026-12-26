<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorProfileTest extends TestCase
{
    use RefreshDatabase;

    private function author(string $name): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'author']);
    }

    private function published(User $author, string $title, array $overrides = []): Article
    {
        return Article::factory()->published()->create([
            'user_id' => $author->id,
            'title' => $title,
            ...$overrides,
        ]);
    }

    public function test_directory_lists_only_authors_with_live_articles_most_prolific_first(): void
    {
        $prolific = $this->author('Prolific Writer');
        $this->published($prolific, 'First Post');
        $this->published($prolific, 'Second Post');

        $occasional = $this->author('Occasional Writer');
        $this->published($occasional, 'Only Post');

        $draftOnly = $this->author('Draft Only');
        Article::factory()->create(['user_id' => $draftOnly->id, 'title' => 'Unfinished']);

        $futureOnly = $this->author('Future Only');
        $this->published($futureOnly, 'Scheduled Post', ['published_at' => now()->addWeek()]);

        $response = $this->get('/authors');

        $response->assertOk()
            ->assertSeeInOrder(['Prolific Writer', 'Occasional Writer'])
            ->assertDontSee('Draft Only')
            ->assertDontSee('Future Only');
    }

    public function test_profile_shows_stats_and_only_live_articles_newest_first(): void
    {
        $author = $this->author('Ridha Rezeki');
        $laravel = Category::factory()->create(['name' => 'Laravel']);
        $php = Category::factory()->create(['name' => 'PHP']);

        $older = $this->published($author, 'Older Post', [
            'category_id' => $laravel->id,
            'published_at' => now()->subDays(5),
        ]);
        $this->published($author, 'Newer Post', [
            'category_id' => $php->id,
            'published_at' => now()->subDay(),
        ]);
        Article::factory()->create(['user_id' => $author->id, 'title' => 'Secret Draft']);
        $this->published($author, 'Future Post', ['published_at' => now()->addDay()]);

        $reader = $this->author('Reader One');
        Comment::factory()->count(2)->create(['article_id' => $older->id, 'user_id' => $reader->id]);

        $this->get("/authors/{$author->id}")
            ->assertOk()
            ->assertSee('Ridha Rezeki')
            ->assertSee('RR')
            ->assertSeeInOrder(['Newer Post', 'Older Post'])
            ->assertDontSee('Secret Draft')
            ->assertDontSee('Future Post')
            // 2 published articles, 2 comments received, 2 categories.
            ->assertSee('published articles')
            ->assertSee('comments received')
            ->assertSee('Laravel (1)')
            ->assertSee('PHP (1)')
            // The email address is never public.
            ->assertDontSee($author->email);
    }

    public function test_comments_on_non_live_articles_do_not_count_as_received(): void
    {
        $author = $this->author('Quiet Writer');
        $live = $this->published($author, 'Live Post');
        $draft = Article::factory()->create(['user_id' => $author->id]);

        $reader = $this->author('Reader Two');
        Comment::factory()->create(['article_id' => $live->id, 'user_id' => $reader->id]);
        Comment::factory()->count(3)->create(['article_id' => $draft->id, 'user_id' => $reader->id]);

        $this->assertSame(1, $author->commentsReceived()->count());
    }

    public function test_profile_is_404_for_draft_only_and_unknown_authors(): void
    {
        $draftOnly = $this->author('Draft Only');
        Article::factory()->create(['user_id' => $draftOnly->id]);

        $this->get("/authors/{$draftOnly->id}")->assertNotFound();
        $this->get('/authors/99999')->assertNotFound();
    }

    public function test_profile_paginates_articles_six_per_page(): void
    {
        $author = $this->author('Busy Writer');

        foreach (range(1, 7) as $i) {
            $this->published($author, "Post Number {$i}", [
                'published_at' => now()->subDays(10 - $i),
            ]);
        }

        $this->get("/authors/{$author->id}")
            ->assertOk()
            ->assertSee('Post Number 7')
            ->assertDontSee('Post Number 1');

        $this->get("/authors/{$author->id}?page=2")
            ->assertOk()
            ->assertSee('Post Number 1');
    }

    public function test_home_and_article_pages_link_to_the_author_profile(): void
    {
        $author = $this->author('Linked Writer');
        $article = $this->published($author, 'Linked Post');

        $this->get('/')
            ->assertOk()
            ->assertSee("/authors/{$author->id}", false);

        $this->get("/articles/{$article->slug}")
            ->assertOk()
            ->assertSee("/authors/{$author->id}", false);
    }

    public function test_initials_use_first_two_words(): void
    {
        $this->assertSame('RR', $this->author('Ridha Rezeki')->initials());
        $this->assertSame('A', $this->author('Aisyah')->initials());
        $this->assertSame('AB', $this->author('admin blog user')->initials());
    }
}
