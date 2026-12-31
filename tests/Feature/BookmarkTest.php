<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_save_and_remove_an_article(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->post(route('articles.bookmark.store', $article->slug))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($reader->hasBookmarked($article));
        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $reader->id,
            'article_id' => $article->id,
        ]);

        $this->actingAs($reader)
            ->delete(route('articles.bookmark.destroy', $article->slug))
            ->assertRedirect();

        $this->assertFalse($reader->hasBookmarked($article));
        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_saving_twice_keeps_one_bookmark(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)->post(route('articles.bookmark.store', $article->slug));
        $this->actingAs($reader)->post(route('articles.bookmark.store', $article->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('bookmarks', 1);
    }

    public function test_removing_an_unsaved_article_is_a_no_op(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->delete(route('articles.bookmark.destroy', $article->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_guests_cannot_bookmark_or_see_a_reading_list(): void
    {
        $article = Article::factory()->published()->create();

        $this->post(route('articles.bookmark.store', $article->slug))
            ->assertRedirect(route('login'));
        $this->delete(route('articles.bookmark.destroy', $article->slug))
            ->assertRedirect(route('login'));
        $this->get(route('bookmarks.index'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_drafts_and_scheduled_articles_cannot_be_bookmarked(): void
    {
        $reader = User::factory()->create();
        $draft = Article::factory()->create();
        $scheduled = Article::factory()->create([
            'status' => 'published',
            'published_at' => now()->addWeek(),
        ]);

        $this->actingAs($reader)
            ->post(route('articles.bookmark.store', $draft->slug))
            ->assertNotFound();
        $this->actingAs($reader)
            ->post(route('articles.bookmark.store', $scheduled->slug))
            ->assertNotFound();

        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_reading_list_shows_only_own_live_bookmarks_newest_saved_first(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $older = Article::factory()->published()->create(['title' => 'Saved Earlier Article']);
        $newer = Article::factory()->published()->create(['title' => 'Saved Later Article']);
        $unpublished = Article::factory()->published()->create(['title' => 'Soon Unpublished Article']);
        $othersPick = Article::factory()->published()->create(['title' => 'Someone Elses Pick']);

        $reader->bookmarks()->attach($older->id, ['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)]);
        $reader->bookmarks()->attach($newer->id, ['created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
        $reader->bookmarks()->attach($unpublished->id);
        $other->bookmarks()->attach($othersPick->id);

        // The author takes it down after it was saved: it must
        // disappear from the list (but the bookmark row stays).
        $unpublished->update(['status' => 'draft']);

        $this->actingAs($reader)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSeeInOrder(['Saved Later Article', 'Saved Earlier Article'])
            ->assertDontSee('Soon Unpublished Article')
            ->assertDontSee('Someone Elses Pick');

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $reader->id,
            'article_id' => $unpublished->id,
        ]);
    }

    public function test_empty_reading_list_explains_how_to_save(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSee('Nothing saved yet');
    }

    public function test_article_page_shows_save_or_saved_state(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($reader)
            ->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Save to reading list');

        $reader->bookmarks()->attach($article->id);

        $this->actingAs($reader)
            ->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Saved to reading list');

        // Guests see neither button.
        auth()->logout();
        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertDontSee('reading list');
    }

    public function test_bookmarks_cascade_when_article_or_user_is_deleted(): void
    {
        $reader = User::factory()->create();
        $article = Article::factory()->published()->create();
        $reader->bookmarks()->attach($article->id);

        $article->delete();
        $this->assertDatabaseCount('bookmarks', 0);

        $another = Article::factory()->published()->create();
        $reader->bookmarks()->attach($another->id);
        $reader->delete();
        $this->assertDatabaseCount('bookmarks', 0);
    }
}
