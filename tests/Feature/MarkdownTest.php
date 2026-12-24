<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkdownTest extends TestCase
{
    use RefreshDatabase;

    private function publishedArticle(string $body, ?string $excerpt = 'Excerpt.'): Article
    {
        return Article::factory()->create([
            'user_id' => User::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'body' => $body,
            'excerpt' => $excerpt,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
    }

    public function test_markdown_headings_emphasis_lists_and_code_render_as_html(): void
    {
        $article = $this->publishedArticle(
            "## Setup\n\nRun **this** first:\n\n- one\n- two\n\n```bash\nphp artisan serve\n```"
        );

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('<h2>Setup</h2>', false)
            ->assertSee('<strong>this</strong>', false)
            ->assertSee('<li>one</li>', false)
            ->assertSee('<code class="language-bash">php artisan serve', false)
            ->assertDontSee('## Setup');
    }

    public function test_safe_links_render_and_unsafe_links_are_neutralised(): void
    {
        $article = $this->publishedArticle(
            '[Laravel](https://laravel.com) and [click](javascript:alert(1))'
        );

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('<a href="https://laravel.com">Laravel</a>', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_raw_html_and_script_in_the_body_are_stripped(): void
    {
        $article = $this->publishedArticle(
            'Hello <script>alert(1)</script> <img src=x onerror=alert(2)> world.'
        );

        $response = $this->get(route('articles.show', $article->slug))->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('onerror', false);
        $response->assertSee('Hello');
        $response->assertSee('world.');
    }

    public function test_plain_text_bodies_still_render_as_paragraphs(): void
    {
        $article = $this->publishedArticle("First paragraph.\n\nSecond paragraph.");

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('<p>First paragraph.</p>', false)
            ->assertSee('<p>Second paragraph.</p>', false);
    }

    public function test_generated_excerpt_strips_markdown_syntax(): void
    {
        $article = $this->publishedArticle(
            "## Heading\n\nSome **bold** text with a [link](https://example.com).",
            excerpt: null
        );

        $this->assertSame('Heading Some bold text with a link.', $article->excerpt);
    }

    public function test_plain_text_body_removes_markup_and_collapses_whitespace(): void
    {
        $article = new Article(['body' => "# Title\n\n- alpha\n- beta"]);

        $this->assertSame('Title alpha beta', $article->plainTextBody());
    }

    public function test_reading_time_counts_words_not_markdown_symbols(): void
    {
        $article = new Article(['body' => str_repeat('**word** ', 201)]);

        $this->assertSame(2, $article->readingTimeMinutes());
    }

    public function test_article_form_advertises_markdown_support(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get(route('my-articles.create'))
            ->assertOk()
            ->assertSee('Markdown is supported');
    }
}
