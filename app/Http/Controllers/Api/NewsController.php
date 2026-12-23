<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NewsItemResource;
use App\Models\NewsItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NewsController extends Controller
{
    /**
     * Paginated AI news feed with filtering, sorting, search, saved IDs, and Top Daily Digest.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', Rule::in(NewsItem::CATEGORIES)],
            'source_type' => ['nullable', 'string', Rule::in(NewsItem::SOURCE_TYPES)],
            'search' => ['nullable', 'string', 'max:100'],
            'ids' => ['nullable', 'string', 'max:1000', 'regex:/^[0-9,\s]+$/'],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'popular'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $query = NewsItem::query()
            ->category($validated['category'] ?? null)
            ->sourceType($validated['source_type'] ?? null)
            ->search($validated['search'] ?? null);

        // Saved reading list lookup (?ids=1,2,3) capped to 100 IDs for query safety
        if (! empty($validated['ids'])) {
            $ids = collect(explode(',', $validated['ids']))
                ->map(fn (string $v) => (int) trim($v))
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->take(100)
                ->values()
                ->all();

            if (empty($ids)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('id', $ids);
            }
        }

        $sort = $validated['sort'] ?? 'latest';
        if ($sort === 'popular') {
            $query->orderByDesc('likes_count')
                ->orderByDesc('views_count')
                ->orderByDesc('published_at');
        } else {
            $query->orderByDesc('published_at')
                ->orderByDesc('id');
        }

        $paginator = $query->paginate(12);

        // Top 4 featured stories from the last 48 hours (gracefully falls back to top featured)
        $featuredDigest = NewsItem::query()
            ->featuredDigest()
            ->limit(4)
            ->get();

        if ($featuredDigest->isEmpty()) {
            $featuredDigest = NewsItem::query()
                ->where('is_featured', true)
                ->orderByDesc('published_at')
                ->orderByDesc('relevance_score')
                ->limit(4)
                ->get();
        }

        return response()->json([
            'data' => NewsItemResource::collection($paginator->items())->resolve($request),
            'featured_digest' => NewsItemResource::collection($featuredDigest)->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'categories' => NewsItem::CATEGORIES,
                'source_types' => NewsItem::SOURCE_TYPES,
            ],
        ]);
    }

    /**
     * Fetch a single news story by its URL-friendly slug (used for shared /?story=<slug> links).
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $item = NewsItem::query()
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => (new NewsItemResource($item))->resolve($request),
        ]);
    }

    /**
     * Atomically increment views_count for a story.
     */
    public function recordView(NewsItem $newsItem): JsonResponse
    {
        NewsItem::query()
            ->whereKey($newsItem->id)
            ->increment('views_count');

        $newsItem->refresh();

        return response()->json([
            'id' => $newsItem->id,
            'views_count' => $newsItem->views_count,
        ]);
    }

    /**
     * Atomically like or unlike a story, enforcing a floor of 0.
     */
    public function toggleLike(Request $request, NewsItem $newsItem): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['like', 'unlike'])],
        ]);

        if ($validated['action'] === 'like') {
            NewsItem::query()
                ->whereKey($newsItem->id)
                ->increment('likes_count');
        } else {
            NewsItem::query()
                ->whereKey($newsItem->id)
                ->where('likes_count', '>', 0)
                ->decrement('likes_count');
        }

        $newsItem->refresh();

        return response()->json([
            'id' => $newsItem->id,
            'likes_count' => $newsItem->likes_count,
        ]);
    }
}
