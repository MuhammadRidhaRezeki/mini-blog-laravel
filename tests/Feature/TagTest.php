<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    private function author(): User
    {
        return User::factory()->create(['role' => 'author']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Category $category, array $overrides = []): array
    {
        return [
            'title' => 'A Tagged Post',
            'category_id' => $category->id,
            'body' => str_repeat('Body text for the tagged post. ', 5),
            'status' => 'published',
            ...$overrides,
        ];
    }

    public function test_author_creates_article_with_tags_deduped_by_slug(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();

        $this->actingAs($author)->post('/my-articles', $this->payload($category, [
            'tags' => 'Laravel, laravel, #Web Dev, web-dev, , Eloquent',
        ]))->assertRedirect('/my-articles');

        $article = Article::sole();

        // Three distinct tags; the first spelling of each wins.
        $this->assertSame(
            ['Eloquent', 'Laravel', 'Web Dev'],
            $article->tags->pluck('name')->all()
        );
        $this->assertSame(
            ['eloquent', 'laravel', 'web-dev'],
            $article->tags->pluck('slug')->all()
        );
        $this->assertSame(3, Tag::count());
    }

    public function test_existing_tag_is_reused_not_duplicated(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();
        Tag::create(['name' => 'Laravel']);

        $this->actingAs($author)->post('/my-articles', $this->payload($category, [
            'tags' => 'LARAVEL',
        ]));

        $this->assertSame(1, Tag::count());
        $this->assertSame('Laravel', Article::sole()->tags->sole()->name);
    }

    public function test_update_replaces_tags_and_clearing_the_field_detaches_all(): void
    {
        $author = $this->author();
        $article = Article::factory()->create(['user_id' => $author->id]);
        $article->tags()->sync(Tag::idsForNames(['Old Tag', 'Keep Me']));

        $payload = $this->payload($article->category, [
            'title' => $article->title,
            'status' => 'draft',
            'tags' => 'Keep Me, Brand New',
        ]);

        $this->actingAs($author)->put("/my-articles/{$article->id}", $payload)
            ->assertRedirect('/my-articles');

        $this->assertSame(
            ['Brand New', 'Keep Me'],
            $article->refresh()->tags->pluck('name')->all()
        );

        $this->actingAs($author)->put("/my-articles/{$article->id}", [
            ...$payload, 'tags' => '',
        ])->assertRedirect('/my-articles');

        $this->assertSame(0, $article->refresh()->tags()->count());
    }

    public function test_edit_form_prefills_current_tags(): void
    {
        $author = $this->author();
        $article = Article::factory()->create(['user_id' => $author->id]);
        $article->tags()->sync(Tag::idsForNames(['Laravel', 'Eloquent']));

        $this->actingAs($author)->get("/my-articles/{$article->id}/edit")
            ->assertOk()
            ->assertSee('value="Eloquent, Laravel"', false);
    }

    public function test_validation_rejects_too_many_or_too_long_tags(): void
    {
        $author = $this->author();
        $category = Category::factory()->create();

        $eleven = implode(', ', array_map(fn ($i) => "tag{$i}", range(1, 11)));

        $this->actingAs($author)->post('/my-articles', $this->payload($category, [
            'tags' => $eleven,
        ]))->assertSessionHasErrors('tags');

        $this->actingAs($author)->post('/my-articles', $this->payload($category, [
            'tags' => str_repeat('a', Tag::MAX_NAME_LENGTH + 1),
        ]))->assertSessionHasErrors('tags');

        $this->assertSame(0, Article::count());
        $this->assertSame(0, Tag::count());
    }

    public function test_home_filters_by_tag_and_hides_drafts(): void
    {
        $tagged = Article::factory()->published()->create(['title' => 'Tagged And Live']);
        $tagged->tags()->sync(Tag::idsForNames(['Laravel']));

        $draft = Article::factory()->create(['title' => 'Tagged But Draft']);
        $draft->tags()->sync(Tag::idsForNames(['Laravel', 'Draft Only']));

        Article::factory()->published()->create(['title' => 'Live But Untagged']);

        $this->get('/?tag=laravel')
            ->assertOk()
            ->assertSee('Tagged And Live')
            ->assertDontSee('Tagged But Draft')
            ->assertDontSee('Live But Untagged')
            // Sidebar: published count only, draft-only tag absent.
            ->assertSee('#Laravel (1)')
            ->assertDontSee('Draft Only');

        // Unknown tag slug is an empty list, not an error.
        $this->get('/?tag=no-such-tag')->assertOk()->assertSee('No articles found');
    }

    public function test_article_page_shows_tag_badges_linking_to_the_filter(): void
    {
        $article = Article::factory()->published()->create();
        $article->tags()->sync(Tag::idsForNames(['Web Dev']));

        $this->get("/articles/{$article->slug}")
            ->assertOk()
            ->assertSee('#Web Dev')
            ->assertSee(route('home', ['tag' => 'web-dev']), false);
    }

    public function test_deleting_article_or_tag_cascades_the_pivot(): void
    {
        $article = Article::factory()->create();
        $tag = Tag::create(['name' => 'Laravel']);
        $article->tags()->attach($tag);

        $article->delete();

        $this->assertDatabaseCount('article_tag', 0);
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);

        $other = Article::factory()->create();
        $other->tags()->attach($tag);
        $tag->delete();

        $this->assertDatabaseCount('article_tag', 0);
        $this->assertDatabaseHas('articles', ['id' => $other->id]);
    }

    public function test_rss_feed_lists_tags_as_categories(): void
    {
        $article = Article::factory()->published()->create(['title' => 'Feed Tagged']);
        $article->tags()->sync(Tag::idsForNames(['Laravel', 'RSS']));

        $response = $this->get('/feed')->assertOk();

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $categories = [];
        foreach ($xml->channel->item[0]->category as $category) {
            $categories[] = (string) $category;
        }

        $this->assertContains($article->category->name, $categories);
        $this->assertContains('Laravel', $categories);
        $this->assertContains('RSS', $categories);
    }

    public function test_seeded_articles_carry_tags(): void
    {
        $this->seed();

        // 15 distinct tags, 17 attachments across the 8 seeded articles;
        // the two draft-only tags stay out of the public sidebar.
        $this->assertSame(15, Tag::count());
        $this->assertDatabaseCount('article_tag', 17);

        $this->get('/')
            ->assertOk()
            ->assertSee('#Laravel (2)')
            ->assertDontSee('PHP 8.3');
    }
}
