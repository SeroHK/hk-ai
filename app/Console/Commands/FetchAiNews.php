<?php

namespace App\Console\Commands;

use App\Models\NewsItem;
use App\Services\NewsEnricherService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class FetchAiNews extends Command
{
    /**
     * Maximum feed XML size (5 MB) to defend against memory exhaustion DoS.
     */
    private const MAX_FEED_BYTES = 5_242_880;

    protected $signature = 'news:fetch
        {--limit=5 : Maximum new items to evaluate per feed}
        {--dry-run : Fetch and parse feeds without calling the LLM or saving}';

    protected $description = 'Fetch multi-source AI RSS, Atom, and YouTube feeds and enrich them via LLM';

    public function handle(NewsEnricherService $enricher): int
    {
        $lock = Cache::lock('hkai:news-fetch-lock', 300);

        if (! $lock->get()) {
            $this->warn('Another news:fetch process is already running. Skipping.');

            return self::SUCCESS;
        }

        try {
            $feeds = config('feeds.sources', []);
            $gamingKeywords = config('feeds.gaming_keywords', []);
            $limitPerFeed = max(1, min((int) $this->option('limit'), 15));
            $isDryRun = (bool) $this->option('dry-run');

            $stats = [
                'feeds_ok' => 0,
                'feeds_failed' => 0,
                'inserted' => 0,
                'skipped_duplicate' => 0,
                'skipped_filter' => 0,
                'skipped_low_score' => 0,
            ];

            foreach ($feeds as $feed) {
                $feedName = $feed['name'] ?? 'Unknown Feed';
                $feedUrl = NewsItem::sanitizeUrl($feed['url'] ?? null);

                if (! $feedUrl) {
                    $stats['feeds_failed']++;
                    $this->warn("Skipping invalid feed URL for {$feedName}.");
                    continue;
                }

                try {
                    $response = Http::timeout(15)
                        ->connectTimeout(5)
                        ->withHeaders([
                            'User-Agent' => 'HK.AI News Aggregator/1.0 (+https://hkai.news)',
                            'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
                        ])
                        ->get($feedUrl);

                    if (! $response->successful()) {
                        $stats['feeds_failed']++;
                        $this->warn("[{$feedName}] HTTP {$response->status()}");
                        continue;
                    }

                    $body = $response->body();
                    if (strlen($body) > self::MAX_FEED_BYTES) {
                        $stats['feeds_failed']++;
                        $this->warn("[{$feedName}] Feed payload exceeded 5 MB safety limit.");
                        continue;
                    }

                    $entries = $this->parseFeedXml($body);
                    $stats['feeds_ok']++;
                    $processedForFeed = 0;

                    foreach ($entries as $entry) {
                        if ($processedForFeed >= $limitPerFeed) {
                            break;
                        }

                        $sourceUrl = NewsItem::sanitizeUrl($entry['url'] ?? null);
                        $rawTitle = $enricher->cleanText($entry['title'] ?? '', 300);

                        if (! $sourceUrl || $rawTitle === '') {
                            continue;
                        }

                        // Keyword filter for general gaming feeds
                        if (! empty($feed['require_keyword_match'])) {
                            $haystack = $rawTitle.' '.$enricher->cleanText($entry['content'] ?? '', 600);
                            if (! $this->matchesAnyKeyword($haystack, $gamingKeywords)) {
                                $stats['skipped_filter']++;
                                continue;
                            }
                        }

                        $guid = NewsItem::normalizeGuid($entry['guid'] ?: $sourceUrl);

                        // Deduplicate by GUID or canonical source URL before calling LLM
                        $alreadyExists = NewsItem::query()
                            ->where('guid', $guid)
                            ->orWhere('source_url', $sourceUrl)
                            ->exists();

                        if ($alreadyExists) {
                            $stats['skipped_duplicate']++;
                            continue;
                        }

                        $processedForFeed++;

                        if ($isDryRun) {
                            $this->line("[DRY-RUN] [{$feedName}] {$rawTitle}");
                            continue;
                        }

                        $enriched = $enricher->enrich([
                            'title' => $rawTitle,
                            'content' => $entry['content'] ?? '',
                            'source_name' => $feedName,
                            'source_type' => $feed['type'] ?? 'industry',
                            'default_category' => $feed['default_category'] ?? null,
                        ]);

                        if (! $enriched) {
                            $stats['skipped_low_score']++;
                            continue;
                        }

                        NewsItem::query()->create([
                            'guid' => $guid,
                            'slug' => NewsItem::generateUniqueSlug($enriched['simple_title'], $guid),
                            'title' => $rawTitle,
                            'simple_title' => $enriched['simple_title'],
                            'source_name' => $feedName,
                            'source_type' => in_array($feed['type'] ?? '', NewsItem::SOURCE_TYPES, true)
                                ? $feed['type']
                                : 'industry',
                            'source_url' => $sourceUrl,
                            'thumbnail_url' => NewsItem::sanitizeUrl($entry['thumbnail'] ?? null),
                            'category' => $enriched['category'],
                            'relevance_score' => $enriched['relevance_score'],
                            'standard_summary' => $enriched['standard_summary'],
                            'simple_summary' => $enriched['simple_summary'],
                            'why_it_matters' => $enriched['why_it_matters'],
                            'tags' => $enriched['tags'],
                            'views_count' => 0,
                            'likes_count' => 0,
                            'is_featured' => $enriched['relevance_score'] >= 8,
                            'published_at' => $this->parseDate($entry['published_at'] ?? null),
                        ]);

                        $stats['inserted']++;
                        $this->info("[+] Saved ({$enriched['relevance_score']}/10): {$enriched['simple_title']}");
                    }
                } catch (\Throwable $e) {
                    $stats['feeds_failed']++;
                    Log::warning("Feed fetch failed for {$feedName}", ['error' => $e->getMessage()]);
                    $this->warn("[{$feedName}] Failed: {$e->getMessage()}");
                }
            }

            $this->newLine();
            $this->info(sprintf(
                'Fetch complete: %d feeds OK, %d failed | %d inserted, %d duplicates, %d keyword-filtered, %d skipped/low-score.',
                $stats['feeds_ok'],
                $stats['feeds_failed'],
                $stats['inserted'],
                $stats['skipped_duplicate'],
                $stats['skipped_filter'],
                $stats['skipped_low_score']
            ));

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /**
     * Safely parse RSS 2.0, Atom, and YouTube Atom XML without XXE vulnerabilities.
     *
     * @return array<int, array{guid: string, title: string, url: string, content: string, thumbnail: ?string, published_at: ?string}>
     */
    private function parseFeedXml(string $xmlString): array
    {
        // Reject XML containing DOCTYPE or ENTITY declarations (XXE / Billion Laughs defense)
        if (preg_match('/<!(?:DOCTYPE|ENTITY)\b/i', $xmlString) === 1) {
            throw new \RuntimeException('Rejected unsafe XML payload containing DOCTYPE/ENTITY.');
        }

        $previousInternalErrors = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string(
                $xmlString,
                SimpleXMLElement::class,
                LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT
            );

            if ($xml === false) {
                return [];
            }

            $items = [];

            // Case 1: RSS 2.0 (<rss><channel><item>)
            if (isset($xml->channel->item)) {
                foreach ($xml->channel->item as $item) {
                    $media = $item->children('http://search.yahoo.com/mrss/');
                    $contentNs = $item->children('http://purl.org/rss/1.0/modules/content/');

                    $thumbnail = null;
                    if (isset($media->thumbnail) && isset($media->thumbnail->attributes()->url)) {
                        $thumbnail = (string) $media->thumbnail->attributes()->url;
                    } elseif (isset($media->content) && isset($media->content->attributes()->url)) {
                        $thumbnail = (string) $media->content->attributes()->url;
                    } elseif (isset($item->enclosure) && str_starts_with((string) ($item->enclosure->attributes()->type ?? ''), 'image/')) {
                        $thumbnail = (string) ($item->enclosure->attributes()->url ?? '');
                    }

                    $content = (string) ($contentNs->encoded ?? $item->description ?? '');

                    $items[] = [
                        'guid' => trim((string) ($item->guid ?? $item->link ?? '')),
                        'title' => trim((string) ($item->title ?? '')),
                        'url' => trim((string) ($item->link ?? '')),
                        'content' => $content,
                        'thumbnail' => $thumbnail ?: null,
                        'published_at' => trim((string) ($item->pubDate ?? '')),
                    ];
                }

                return $items;
            }

            // Case 2: Atom / YouTube Atom (<feed><entry>)
            $xml->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');
            $entries = isset($xml->entry) ? $xml->entry : [];

            foreach ($entries as $entry) {
                $link = '';
                foreach ($entry->link as $linkEl) {
                    $attrs = $linkEl->attributes();
                    $rel = (string) ($attrs->rel ?? 'alternate');
                    if ($rel === 'alternate' || $link === '') {
                        $link = (string) ($attrs->href ?? '');
                    }
                }

                $media = $entry->children('http://search.yahoo.com/mrss/');
                $thumbnail = null;
                $mediaDescription = '';

                if (isset($media->group)) {
                    if (isset($media->group->thumbnail) && isset($media->group->thumbnail->attributes()->url)) {
                        $thumbnail = (string) $media->group->thumbnail->attributes()->url;
                    }
                    $mediaDescription = (string) ($media->group->description ?? '');
                } elseif (isset($media->thumbnail) && isset($media->thumbnail->attributes()->url)) {
                    $thumbnail = (string) $media->thumbnail->attributes()->url;
                }

                $content = (string) ($entry->content ?? $entry->summary ?? $mediaDescription);
                if ($content === '' && $mediaDescription !== '') {
                    $content = $mediaDescription;
                }

                $items[] = [
                    'guid' => trim((string) ($entry->id ?? $link)),
                    'title' => trim((string) ($entry->title ?? '')),
                    'url' => trim($link),
                    'content' => $content,
                    'thumbnail' => $thumbnail ?: null,
                    'published_at' => trim((string) ($entry->published ?? $entry->updated ?? '')),
                ];
            }

            return $items;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousInternalErrors);
        }
    }

    /**
     * Check if text contains any configured keyword using word boundaries.
     *
     * @param  array<int, string>  $keywords
     */
    private function matchesAnyKeyword(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            $escaped = preg_quote($keyword, '/');
            if (preg_match('/\b'.$escaped.'\b/i', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private function parseDate(?string $rawDate): Carbon
    {
        if (! is_string($rawDate) || trim($rawDate) === '') {
            return now();
        }

        try {
            $parsed = Carbon::parse($rawDate);

            // Clamp future timestamps caused by broken feed clocks
            return $parsed->isFuture() ? now() : $parsed;
        } catch (\Throwable) {
            return now();
        }
    }
}
