<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_returns_rss_xml_with_published_articles(): void
    {
        $article = Article::factory()->published()->create([
            'title' => 'Published In The Feed',
        ]);

        $response = $this->get('/feed');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSee('<rss version="2.0"', false)
            ->assertSee('Published In The Feed')
            ->assertSee(route('articles.show', $article), false)
            ->assertSee($article->published_at->toRssString(), false);

        // The document must be well-formed XML, not just look like RSS.
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('Published In The Feed', (string) $xml->channel->item[0]->title);
    }

    public function test_feed_excludes_drafts_and_future_dated_articles(): void
    {
        Article::factory()->create(['title' => 'A Secret Draft']);
        Article::factory()->published()->create([
            'title' => 'Scheduled For Tomorrow',
            'published_at' => now()->addDay(),
        ]);
        Article::factory()->published()->create(['title' => 'Visible Today']);

        $this->get('/feed')
            ->assertOk()
            ->assertSee('Visible Today')
            ->assertDontSee('A Secret Draft')
            ->assertDontSee('Scheduled For Tomorrow');
    }

    public function test_feed_is_newest_first_and_capped_at_twenty(): void
    {
        foreach (range(1, 25) as $i) {
            Article::factory()->published()->create([
                'title' => "Feed Article {$i}",
                'published_at' => now()->subDays(26 - $i),
            ]);
        }

        $response = $this->get('/feed')->assertOk();

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(20, $xml->channel->item);
        $this->assertSame('Feed Article 25', (string) $xml->channel->item[0]->title);
        $this->assertSame('Feed Article 6', (string) $xml->channel->item[19]->title);
    }

    public function test_feed_escapes_xml_special_characters(): void
    {
        Article::factory()->published()->create([
            'title' => 'Tom & Jerry <Guide>',
            'excerpt' => 'Fish & chips > salad',
        ]);

        $response = $this->get('/feed')->assertOk();

        $response->assertSee('Tom &amp; Jerry &lt;Guide&gt;', false);
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('Tom & Jerry <Guide>', (string) $xml->channel->item[0]->title);
    }

    public function test_feed_works_with_no_articles_and_is_linked_from_the_layout(): void
    {
        $response = $this->get('/feed')->assertOk();

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(0, $xml->channel->item);

        // Feed autodiscovery + a visible nav link on the public pages.
        $this->get('/')
            ->assertOk()
            ->assertSee('type="application/rss+xml"', false)
            ->assertSee(route('feed.rss'), false);
    }
}
