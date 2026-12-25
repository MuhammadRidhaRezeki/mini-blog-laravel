<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverImageTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->author = User::factory()->create();
        $this->category = Category::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Covered Article',
            'category_id' => $this->category->id,
            'excerpt' => 'Excerpt.',
            'body' => 'A body that is comfortably over twenty characters.',
            'status' => 'published',
            'tags' => '',
        ], $overrides);
    }

    private function articleWithCover(string $path = 'covers/old.jpg'): Article
    {
        Storage::disk('public')->put($path, 'fake-image-bytes');

        return Article::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'cover_image' => $path,
        ]);
    }

    public function test_author_can_upload_a_cover_when_creating_an_article(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload([
                'cover_image' => UploadedFile::fake()->create('cover.jpg', 64, 'image/jpeg'),
            ]))
            ->assertRedirect(route('my-articles.index'));

        $article = Article::firstOrFail();
        $this->assertNotNull($article->cover_image);
        $this->assertStringStartsWith('covers/', $article->cover_image);
        Storage::disk('public')->assertExists($article->cover_image);
        $this->assertStringContainsString('/storage/covers/', $article->coverUrl());
    }

    public function test_article_without_a_cover_has_no_cover_url(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload())
            ->assertRedirect(route('my-articles.index'));

        $article = Article::firstOrFail();
        $this->assertNull($article->cover_image);
        $this->assertNull($article->coverUrl());
    }

    public function test_non_image_and_oversized_covers_are_rejected(): void
    {
        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload([
                'cover_image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]))
            ->assertSessionHasErrors('cover_image');

        $this->actingAs($this->author)
            ->post(route('my-articles.store'), $this->payload([
                // 3072 KB > the 2048 KB limit.
                'cover_image' => UploadedFile::fake()->create('huge.jpg', 3072, 'image/jpeg'),
            ]))
            ->assertSessionHasErrors('cover_image');

        $this->assertSame(0, Article::count());
    }

    public function test_replacing_the_cover_deletes_the_old_file(): void
    {
        $article = $this->articleWithCover();

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload([
                'title' => $article->title,
                'cover_image' => UploadedFile::fake()->create('new.png', 32, 'image/png'),
            ]))
            ->assertRedirect(route('my-articles.index'));

        $article->refresh();
        $this->assertNotSame('covers/old.jpg', $article->cover_image);
        Storage::disk('public')->assertMissing('covers/old.jpg');
        Storage::disk('public')->assertExists($article->cover_image);
    }

    public function test_remove_cover_checkbox_clears_cover_and_file(): void
    {
        $article = $this->articleWithCover();

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload([
                'title' => $article->title,
                'remove_cover' => '1',
            ]))
            ->assertRedirect(route('my-articles.index'));

        $this->assertNull($article->refresh()->cover_image);
        Storage::disk('public')->assertMissing('covers/old.jpg');
    }

    public function test_editing_without_a_new_file_keeps_the_cover(): void
    {
        $article = $this->articleWithCover();

        $this->actingAs($this->author)
            ->put(route('my-articles.update', $article), $this->payload([
                'title' => $article->title,
            ]))
            ->assertRedirect(route('my-articles.index'));

        $this->assertSame('covers/old.jpg', $article->refresh()->cover_image);
        Storage::disk('public')->assertExists('covers/old.jpg');
    }

    public function test_deleting_an_article_deletes_its_cover_file(): void
    {
        $article = $this->articleWithCover();

        $this->actingAs($this->author)
            ->delete(route('my-articles.destroy', $article))
            ->assertRedirect(route('my-articles.index'));

        $this->assertSame(0, Article::count());
        Storage::disk('public')->assertMissing('covers/old.jpg');
    }

    public function test_cover_is_shown_on_home_and_article_pages(): void
    {
        $article = $this->articleWithCover();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('/storage/covers/old.jpg', false);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('/storage/covers/old.jpg', false);
    }
}
