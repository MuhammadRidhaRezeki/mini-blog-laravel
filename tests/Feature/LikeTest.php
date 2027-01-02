<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_like_and_unlike_an_article(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->post(route('articles.like.store', $article->slug))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($reader->hasLiked($article));
        $this->assertDatabaseHas('article_likes', [
            'user_id' => $reader->id,
            'article_id' => $article->id,
        ]);

        $this->actingAs($reader)
            ->delete(route('articles.like.destroy', $article->slug))
            ->assertRedirect();

        $this->assertFalse($reader->hasLiked($article));
        $this->assertDatabaseCount('article_likes', 0);
    }

    public function test_liking_twice_keeps_one_like(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)->post(route('articles.like.store', $article->slug));
        $this->actingAs($reader)->post(route('articles.like.store', $article->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('article_likes', 1);
    }

    public function test_unliking_an_article_never_liked_is_a_no_op(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->delete(route('articles.like.destroy', $article->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('article_likes', 0);
    }

    public function test_guests_cannot_like_or_unlike(): void
    {
        $article = Article::factory()->published()->create();

        $this->post(route('articles.like.store', $article->slug))
            ->assertRedirect(route('login'));
        $this->delete(route('articles.like.destroy', $article->slug))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('article_likes', 0);
    }

    public function test_drafts_and_scheduled_articles_cannot_be_liked(): void
    {
        $reader = User::factory()->create();
        $draft = Article::factory()->create();
        $scheduled = Article::factory()->create([
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($reader)
            ->post(route('articles.like.store', $draft->slug))
            ->assertNotFound();
        $this->actingAs($reader)
            ->post(route('articles.like.store', $scheduled->slug))
            ->assertNotFound();

        $this->assertDatabaseCount('article_likes', 0);
    }

    public function test_a_like_can_be_withdrawn_after_the_article_is_unpublished(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();
        $reader->likedArticles()->attach($article->id);

        $article->update(['status' => 'draft']);

        $this->actingAs($reader)
            ->delete(route('articles.like.destroy', $article->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('article_likes', 0);
    }

    public function test_like_counts_show_on_home_and_article_pages(): void
    {
        $article = Article::factory()->published()->create();
        User::factory()->count(2)->create()
            ->each(fn (User $user) => $user->likedArticles()->attach($article->id));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('2 likes');

        // Guests see the count and a login prompt, not the button.
        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('2 likes')
            ->assertSee('to like this article');
    }

    public function test_like_button_state_reflects_the_reader(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Like (0)');

        $reader->likedArticles()->attach($article->id);

        $this->actingAs($reader)
            ->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Liked (1) — unlike');
    }

    public function test_likes_cascade_on_article_and_user_delete(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $article = Article::factory()->published()->create();
        $reader->likedArticles()->attach($article->id);
        $other->likedArticles()->attach($article->id);

        $reader->delete();
        $this->assertDatabaseCount('article_likes', 1);

        $article->delete();
        $this->assertDatabaseCount('article_likes', 0);
    }
}
