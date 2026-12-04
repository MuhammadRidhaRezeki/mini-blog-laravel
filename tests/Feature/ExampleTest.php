<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The home page lists the seeded published articles.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Getting started with Laravel 12');
        $response->assertDontSee('Draft: adding comments to the blog');
    }

    /**
     * A draft article is not reachable on its public URL.
     */
    public function test_draft_article_returns_not_found(): void
    {
        $this->seed();

        $response = $this->get('/articles/draft-adding-comments-to-the-blog');

        $response->assertStatus(404);
    }
}
