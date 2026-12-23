<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\SupportLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSecurityAndEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_news_index_returns_paginated_stories_and_featured_digest(): void
    {
        $response = $this->getJson('/api/news');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'slug',
                        'title',
                        'simple_title',
                        'source_name',
                        'source_type',
                        'source_url',
                        'category',
                        'relevance_score',
                        'standard_summary',
                        'simple_summary',
                        'why_it_matters',
                        'tags',
                        'views_count',
                        'likes_count',
                        'is_featured',
                        'published_at',
                    ],
                ],
                'featured_digest',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $this->assertCount(12, $response->json('data'));
        $this->assertLessThanOrEqual(4, count($response->json('featured_digest')));
        $this->assertNotEmpty($response->json('featured_digest'));
    }

    public function test_news_index_filters_by_category_source_type_search_ids_and_sort(): void
    {
        $gamingResponse = $this->getJson('/api/news?source_type=gaming&sort=popular');
        $gamingResponse->assertOk();
        $items = $gamingResponse->json('data');
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertSame('gaming', $item['source_type']);
        }

        // Verify popular sorting order
        if (count($items) >= 2) {
            $this->assertGreaterThanOrEqual($items[1]['likes_count'], $items[0]['likes_count']);
        }

        // Verify saved IDs lookup
        $targetIds = NewsItem::query()->limit(2)->pluck('id')->all();
        $savedResponse = $this->getJson('/api/news?ids='.implode(',', $targetIds));
        $savedResponse->assertOk();
        $this->assertCount(2, $savedResponse->json('data'));

        // Verify search query
        $searchResponse = $this->getJson('/api/news?search=NVIDIA');
        $searchResponse->assertOk();
        $this->assertNotEmpty($searchResponse->json('data'));
    }

    public function test_news_index_rejects_invalid_filter_inputs(): void
    {
        $this->getJson('/api/news?sort=drop_table')->assertUnprocessable();
        $this->getJson('/api/news?source_type=malicious')->assertUnprocessable();
        $this->getJson('/api/news?ids=1;DROP+TABLE+news_items')->assertUnprocessable();
    }

    public function test_news_show_by_slug_works_and_rejects_missing_slug(): void
    {
        $item = NewsItem::query()->firstOrFail();

        $this->getJson("/api/news/{$item->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $item->slug)
            ->assertJsonPath('data.id', $item->id);

        $this->getJson('/api/news/non-existent-story-slug-123')
            ->assertNotFound();
    }

    public function test_record_view_and_toggle_like_are_atomic_and_floored_at_zero(): void
    {
        $item = NewsItem::query()->firstOrFail();
        $item->update(['views_count' => 10, 'likes_count' => 0]);

        $this->postJson("/api/news/{$item->id}/view")
            ->assertOk()
            ->assertJsonPath('views_count', 11);

        // Unlike at 0 must stay at 0 (no unsigned integer underflow)
        $this->postJson("/api/news/{$item->id}/like", ['action' => 'unlike'])
            ->assertOk()
            ->assertJsonPath('likes_count', 0);

        $this->postJson("/api/news/{$item->id}/like", ['action' => 'like'])
            ->assertOk()
            ->assertJsonPath('likes_count', 1);

        $this->postJson("/api/news/{$item->id}/like", ['action' => 'unlike'])
            ->assertOk()
            ->assertJsonPath('likes_count', 0);

        // Reject invalid actions
        $this->postJson("/api/news/{$item->id}/like", ['action' => 'boost'])
            ->assertUnprocessable();
    }

    public function test_support_links_returns_active_links_grouped_by_section(): void
    {
        SupportLink::query()->create([
            'section' => 'direct_support',
            'title' => 'Hidden Inactive Link',
            'url' => 'https://example.com/hidden',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        $response = $this->getJson('/api/support-links');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['direct_support', 'affiliate_tools', 'socials'],
            ]);

        $titles = collect($response->json('data.direct_support'))->pluck('title')->all();
        $this->assertNotContains('Hidden Inactive Link', $titles);
    }

    public function test_cron_endpoint_rejects_unauthorized_requests(): void
    {
        config(['services.cron.secret' => 'super-strong-cron-secret-value-123']);

        $this->postJson('/api/cron/fetch-news')
            ->assertUnauthorized();

        $this->postJson('/api/cron/fetch-news', [], [
            'X-Cron-Secret' => 'wrong-secret',
        ])->assertUnauthorized();
    }

    public function test_url_sanitizer_blocks_javascript_and_data_schemes(): void
    {
        $this->assertNull(NewsItem::sanitizeUrl('javascript:alert(1)'));
        $this->assertNull(NewsItem::sanitizeUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertNull(NewsItem::sanitizeUrl('ftp://example.com/file'));
        $this->assertSame('https://hkai.news/story', NewsItem::sanitizeUrl('https://hkai.news/story'));
    }
}
