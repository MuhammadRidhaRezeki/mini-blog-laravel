<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function author(): User
    {
        return User::factory()->create(['role' => 'author']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/my-articles')->assertRedirect('/login');
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_author_can_create_a_draft_with_generated_slug_and_excerpt(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();

        $this->actingAs($author)->post('/my-articles', [
            'title' => 'My First Post!',
            'category_id' => $category->id,
            'excerpt' => '',
            'body' => str_repeat('Hello world, this is the body. ', 5),
            'status' => 'draft',
        ])->assertRedirect('/my-articles');

        $article = Article::sole();
        $this->assertSame('my-first-post', $article->slug);
        $this->assertSame($author->id, $article->user_id);
        $this->assertNotEmpty($article->excerpt);
        $this->assertNull($article->published_at);
    }

    public function test_duplicate_titles_get_suffixed_slugs(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();
        $payload = [
            'title' => 'Same Title',
            'category_id' => $category->id,
            'body' => str_repeat('Some body text here. ', 5),
            'status' => 'published',
        ];

        $this->actingAs($author)->post('/my-articles', $payload);
        $this->actingAs($author)->post('/my-articles', $payload);

        $this->assertSame(
            ['same-title', 'same-title-2'],
            Article::orderBy('id')->pluck('slug')->all()
        );
        $this->assertNotNull(Article::first()->published_at);
    }

    public function test_author_sees_only_own_articles_but_admin_sees_all(): void
    {
        $author = $this->author();
        $other = $this->author();
        Article::factory()->create(['user_id' => $author->id, 'title' => 'Mine Alpha']);
        Article::factory()->create(['user_id' => $other->id, 'title' => 'Theirs Beta']);

        $this->actingAs($author)->get('/my-articles')
            ->assertOk()->assertSee('Mine Alpha')->assertDontSee('Theirs Beta');

        $this->actingAs($this->admin())->get('/my-articles')
            ->assertOk()->assertSee('Mine Alpha')->assertSee('Theirs Beta');
    }

    public function test_author_cannot_edit_update_publish_or_delete_others_article(): void
    {
        $author = $this->author();
        $article = Article::factory()->create(['user_id' => $this->author()->id]);

        $this->actingAs($author)->get("/my-articles/{$article->id}/edit")->assertForbidden();
        $this->actingAs($author)->put("/my-articles/{$article->id}", [
            'title' => 'Hijacked',
            'category_id' => $article->category_id,
            'body' => str_repeat('Hijack body text. ', 5),
            'status' => 'published',
        ])->assertForbidden();
        $this->actingAs($author)->post("/my-articles/{$article->id}/toggle-publish")->assertForbidden();
        $this->actingAs($author)->delete("/my-articles/{$article->id}")->assertForbidden();

        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'draft']);
    }

    public function test_admin_can_manage_any_article(): void
    {
        $article = Article::factory()->create(['user_id' => $this->author()->id]);

        $this->actingAs($this->admin())
            ->post("/my-articles/{$article->id}/toggle-publish")
            ->assertRedirect();

        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertNotNull($article->published_at);
    }

    public function test_toggle_publish_round_trip_keeps_original_publish_date(): void
    {
        $author = $this->author();
        $article = Article::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->post("/my-articles/{$article->id}/toggle-publish");
        $firstPublishedAt = $article->refresh()->published_at;
        $this->assertNotNull($firstPublishedAt);

        $this->actingAs($author)->post("/my-articles/{$article->id}/toggle-publish");
        $this->assertSame('draft', $article->refresh()->status);

        $this->travel(2)->days();
        $this->actingAs($author)->post("/my-articles/{$article->id}/toggle-publish");
        $this->assertTrue($article->refresh()->published_at->equalTo($firstPublishedAt));
    }

    public function test_update_regenerates_slug_only_when_title_changes(): void
    {
        $author = $this->author();
        $article = Article::factory()->create([
            'user_id' => $author->id,
            'title' => 'Original Title',
            'slug' => 'original-title',
        ]);

        $payload = [
            'category_id' => $article->category_id,
            'body' => str_repeat('Updated body text here. ', 5),
            'status' => 'draft',
        ];

        $this->actingAs($author)->put("/my-articles/{$article->id}", [
            ...$payload, 'title' => 'Original Title',
        ])->assertRedirect('/my-articles');
        $this->assertSame('original-title', $article->refresh()->slug);

        $this->actingAs($author)->put("/my-articles/{$article->id}", [
            ...$payload, 'title' => 'A Brand New Title',
        ])->assertRedirect('/my-articles');
        $this->assertSame('a-brand-new-title', $article->refresh()->slug);
    }

    public function test_validation_rejects_short_body_and_bad_status(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();

        $this->actingAs($author)->post('/my-articles', [
            'title' => 'Too short',
            'category_id' => $category->id,
            'body' => 'tiny',
            'status' => 'archived',
        ])->assertSessionHasErrors(['body', 'status']);

        $this->assertSame(0, Article::count());
    }

    public function test_author_can_delete_own_article(): void
    {
        $author = $this->author();
        $article = Article::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->delete("/my-articles/{$article->id}")
            ->assertRedirect('/my-articles');

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }
}
