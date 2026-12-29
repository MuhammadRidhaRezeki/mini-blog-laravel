<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    /**
     * All <loc> values in the sitemap, in document order.
     *
     * @return list<string>
     */
    private function sitemapLocs(): array
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'Sitemap is not well-formed XML');

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        return $locs;
    }

    public function test_sitemap_returns_xml_listing_home_authors_and_live_articles(): void
    {
        $article = Article::factory()->published()->create([
            'title' => 'Listed In The Sitemap',
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);

        $locs = $this->sitemapLocs();
        $this->assertContains(route('home'), $locs);
        $this->assertContains(route('authors.index'), $locs);
        $this->assertContains(route('articles.show', $article), $locs);
        $this->assertContains(route('authors.show', $article->author), $locs);
        // Home comes first and carries the highest priority.
        $this->assertSame(route('home'), $locs[0]);
    }

    public function test_sitemap_excludes_drafts_and_scheduled_articles(): void
    {
        $draft = Article::factory()->create(['title' => 'A Secret Draft']);
        $scheduled = Article::factory()->published()->create([
            'title' => 'Scheduled For Tomorrow',
            'published_at' => now()->addDay(),
        ]);
        $live = Article::factory()->published()->create(['title' => 'Visible Today']);

        $locs = $this->sitemapLocs();

        $this->assertContains(route('articles.show', $live), $locs);
        $this->assertNotContains(route('articles.show', $draft), $locs);
        $this->assertNotContains(route('articles.show', $scheduled), $locs);
        // Authors whose only articles are not live get no profile entry.
        $this->assertNotContains(route('authors.show', $draft->author), $locs);
        $this->assertNotContains(route('authors.show', $scheduled->author), $locs);
    }

    public function test_sitemap_lists_category_and_tag_filters_only_with_live_articles(): void
    {
        $liveCategory = Category::factory()->create(['name' => 'Live Category']);
        $draftCategory = Category::factory()->create(['name' => 'Draft Category']);
        $liveTag = Tag::factory()->create(['name' => 'Live Tag']);
        $draftTag = Tag::factory()->create(['name' => 'Draft Tag']);

        $live = Article::factory()->published()->create([
            'category_id' => $liveCategory->id,
        ]);
        $live->tags()->attach($liveTag);

        $draft = Article::factory()->create([
            'category_id' => $draftCategory->id,
        ]);
        $draft->tags()->attach($draftTag);

        $locs = $this->sitemapLocs();

        $this->assertContains(route('home', ['category' => $liveCategory->slug]), $locs);
        $this->assertContains(route('home', ['tag' => $liveTag->slug]), $locs);
        $this->assertNotContains(route('home', ['category' => $draftCategory->slug]), $locs);
        $this->assertNotContains(route('home', ['tag' => $draftTag->slug]), $locs);
    }

    public function test_sitemap_lastmod_uses_article_updated_at(): void
    {
        $article = Article::factory()->published()->create();
        $article->forceFill(['updated_at' => now()->subDays(3)])->saveQuietly();

        $response = $this->get('/sitemap.xml')->assertOk();
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $lastmod = null;
        foreach ($xml->url as $url) {
            if ((string) $url->loc === route('articles.show', $article)) {
                $lastmod = (string) $url->lastmod;
            }
        }

        $this->assertSame($article->fresh()->updated_at->toAtomString(), $lastmod);
    }

    public function test_sitemap_on_an_empty_blog_still_lists_home_and_authors(): void
    {
        User::factory()->create(); // an account with no articles at all

        $locs = $this->sitemapLocs();

        $this->assertSame([route('home'), route('authors.index')], $locs);
    }

    public function test_robots_txt_points_at_the_absolute_sitemap_and_hides_private_areas(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('User-agent: *', false)
            ->assertSee('Disallow: /dashboard', false)
            ->assertSee('Disallow: /my-articles', false)
            ->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_layout_advertises_the_sitemap(): void
    {
        Article::factory()->published()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="sitemap" type="application/xml" title="Sitemap" href="'.route('sitemap').'">', false);
    }
}
