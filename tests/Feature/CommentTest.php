<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private function publishedArticle(): Article
    {
        return Article::factory()->published()->create();
    }

    public function test_guest_can_read_comments_but_is_redirected_to_login_to_post(): void
    {
        $article = $this->publishedArticle();
        Comment::factory()->create([
            'article_id' => $article->id,
            'body' => 'A visible comment from a reader.',
        ]);

        $this->get("/articles/{$article->slug}")
            ->assertOk()
            ->assertSee('A visible comment from a reader.')
            ->assertSee('Log in');

        $this->post("/articles/{$article->slug}/comments", ['body' => 'Guest comment'])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('comments', 1);
    }

    public function test_logged_in_reader_can_comment_on_a_published_article(): void
    {
        $article = $this->publishedArticle();
        $reader = User::factory()->create(['role' => 'author']);

        $this->actingAs($reader)
            ->post("/articles/{$article->slug}/comments", ['body' => '  Great article, thanks!  '])
            ->assertRedirect("/articles/{$article->slug}#comments")
            ->assertSessionHas('success');

        $comment = Comment::sole();
        $this->assertSame('Great article, thanks!', $comment->body);
        $this->assertSame($reader->id, $comment->user_id);
        $this->assertSame($article->id, $comment->article_id);

        $this->get("/articles/{$article->slug}")
            ->assertOk()
            ->assertSee('Great article, thanks!')
            ->assertSee($reader->name);
    }

    public function test_comment_body_is_validated(): void
    {
        $article = $this->publishedArticle();
        $reader = User::factory()->create(['role' => 'author']);

        $this->actingAs($reader)
            ->post("/articles/{$article->slug}/comments", ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->actingAs($reader)
            ->post("/articles/{$article->slug}/comments", ['body' => str_repeat('a', 2001)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_cannot_comment_on_a_draft_article(): void
    {
        $draft = Article::factory()->create(); // draft by default
        $reader = User::factory()->create(['role' => 'author']);

        $this->actingAs($reader)
            ->post("/articles/{$draft->slug}/comments", ['body' => 'Sneaky comment'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_author_can_delete_their_own_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs($comment->author)
            ->delete("/comments/{$comment->id}")
            ->assertRedirect("/articles/{$comment->article->slug}#comments");

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_article_author_can_moderate_comments_on_their_article(): void
    {
        $article = $this->publishedArticle();
        $comment = Comment::factory()->create(['article_id' => $article->id]);

        $this->actingAs($article->author)
            ->delete("/comments/{$comment->id}")
            ->assertRedirect("/articles/{$article->slug}#comments");

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_admin_can_delete_any_comment(): void
    {
        $comment = Comment::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete("/comments/{$comment->id}")
            ->assertRedirect();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_unrelated_user_cannot_delete_a_comment(): void
    {
        $comment = Comment::factory()->create();
        $stranger = User::factory()->create(['role' => 'author']);

        $this->actingAs($stranger)
            ->delete("/comments/{$comment->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('comments', 1);
    }

    public function test_deleting_an_article_deletes_its_comments(): void
    {
        $article = $this->publishedArticle();
        Comment::factory()->count(3)->create(['article_id' => $article->id]);

        $article->delete();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_home_page_shows_comment_counts(): void
    {
        $article = $this->publishedArticle();
        Comment::factory()->count(2)->create(['article_id' => $article->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('2 comments');
    }
}
