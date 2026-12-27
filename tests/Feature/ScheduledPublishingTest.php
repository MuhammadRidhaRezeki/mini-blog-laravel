<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledPublishingTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create();
        $this->category = Category::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Scheduled Article',
            'category_id' => $this->category->id,
            'excerpt' => 'Excerpt.',
            'body' => 'A body that is comfortably over twenty characters.',
            'status' => 'published',
            'tags' => '',
        ], $overrides);
    }

    private function scheduledArticle(): Article
    {
        return Article::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Future Post',
            'status' => 'published',
            'published_at' => now()->addDays(2),
        ]);
    }

    public function test_future_publish_date_schedules_and_hides_the_article(): void
    {
        $when = now()->addDays(3)->startOfMinute();

        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload([
                'publish_at' => $when->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('my-articles.index'))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'scheduled for'));

        $article = Article::firstOrFail();
        $this->assertSame('published', $article->status);
        $this->assertTrue($article->published_at->equalTo($when));
        $this->assertTrue($article->isScheduled());
        $this->assertFalse($article->isPublished());
        $this->assertSame('scheduled', $article->publicationState());

        // Hidden from every public surface until its moment. (Flush
        // first: the success flash itself names the article.)
        $this->flushSession();
        $this->get('/')->assertOk()->assertDontSee('Scheduled Article');
        $this->get(route('articles.show', $article))->assertNotFound();
        $this->get('/feed')->assertOk()->assertDontSee('Scheduled Article');
    }

    public function test_no_publish_date_publishes_immediately(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload())
            ->assertRedirect(route('my-articles.index'));

        $article = Article::firstOrFail();
        $this->assertTrue($article->isPublished());
        $this->get('/')->assertOk()->assertSee('Scheduled Article');
    }

    public function test_draft_ignores_the_publish_date(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload([
                'status' => 'draft',
                'publish_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('my-articles.index'));

        $article = Article::firstOrFail();
        $this->assertSame('draft', $article->status);
        $this->assertNull($article->published_at);
        $this->assertSame('draft', $article->publicationState());
    }

    public function test_invalid_publish_date_is_rejected(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload(['publish_at' => 'not-a-date']))
            ->assertSessionHasErrors('publish_at');

        $this->assertSame(0, Article::count());
    }

    public function test_scheduled_article_goes_live_when_its_time_arrives(): void
    {
        $article = $this->scheduledArticle();

        $this->get(route('articles.show', $article))->assertNotFound();

        $this->travel(2)->days();
        $this->travel(1)->minutes();

        $this->assertTrue($article->fresh()->isPublished());
        $this->get(route('articles.show', $article))->assertOk()->assertSee('Future Post');
        $this->get('/')->assertOk()->assertSee('Future Post');
    }

    public function test_clearing_the_date_on_a_scheduled_article_publishes_it_now(): void
    {
        $article = $this->scheduledArticle();

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload([
                'title' => 'Future Post',
                'publish_at' => '',
            ]))
            ->assertRedirect(route('my-articles.index'));

        $this->assertTrue($article->fresh()->isPublished());
    }

    public function test_editing_a_live_article_without_a_date_keeps_its_publish_date(): void
    {
        $publishedAt = now()->subMonth()->startOfMinute();
        $article = Article::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => $publishedAt,
        ]);

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload(['publish_at' => '']))
            ->assertRedirect(route('my-articles.index'));

        $this->assertTrue($article->fresh()->published_at->equalTo($publishedAt));
    }

    public function test_rescheduling_moves_the_publish_moment(): void
    {
        $article = $this->scheduledArticle();
        $later = now()->addWeeks(2)->startOfMinute();

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload([
                'title' => 'Future Post',
                'publish_at' => $later->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('my-articles.index'));

        $article->refresh();
        $this->assertTrue($article->published_at->equalTo($later));
        $this->assertTrue($article->isScheduled());
    }

    public function test_publish_now_button_publishes_a_scheduled_article_immediately(): void
    {
        $article = $this->scheduledArticle();

        $this->actingAs($this->author)
            ->get(route('my-articles.index'))
            ->assertOk()
            ->assertSee('scheduled')
            ->assertSee('Publish now');

        $this->actingAs($this->author)
            ->post(route('my-articles.toggle-publish', $article))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'published now'));

        $this->assertTrue($article->fresh()->isPublished());
    }

    public function test_publishing_a_draft_with_a_leftover_future_date_goes_live_now(): void
    {
        $article = Article::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
            'published_at' => now()->addWeek(),
        ]);

        $this->actingAs($this->author)
            ->post(route('my-articles.toggle-publish', $article));

        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertTrue($article->isPublished());
    }

    public function test_status_filter_and_dashboard_count_scheduled_separately(): void
    {
        $this->scheduledArticle();
        Article::factory()->published()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Live Post',
        ]);
        Article::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Draft Post',
        ]);

        $this->actingAs($this->author)
            ->get(route('my-articles.index', ['status' => 'scheduled']))
            ->assertOk()
            ->assertSee('Future Post')
            ->assertDontSee('Live Post')
            ->assertDontSee('Draft Post');

        $this->actingAs($this->author)
            ->get(route('my-articles.index', ['status' => 'published']))
            ->assertOk()
            ->assertSee('Live Post')
            ->assertDontSee('Future Post');

        $this->actingAs($this->author)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Scheduled')
            ->assertViewHas('scheduledArticles', 1)
            ->assertViewHas('publishedArticles', 1)
            ->assertViewHas('draftArticles', 1);
    }

    public function test_edit_form_prefills_the_publish_date(): void
    {
        $article = $this->scheduledArticle();

        $this->actingAs($this->author)
            ->get(route('my-articles.edit', $article))
            ->assertOk()
            ->assertSee('name="publish_at"', false)
            ->assertSee($article->published_at->format('Y-m-d\TH:i'), false);
    }
}
