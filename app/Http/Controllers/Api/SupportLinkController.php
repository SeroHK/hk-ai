<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsItem;
use App\Models\SupportLink;
use Illuminate\Http\JsonResponse;

class SupportLinkController extends Controller
{
    /**
     * Return all active support links grouped by section and ordered by sort_order.
     */
    public function index(): JsonResponse
    {
        $links = SupportLink::query()
            ->active()
            ->ordered()
            ->get();

        $grouped = [
            'direct_support' => [],
            'affiliate_tools' => [],
            'socials' => [],
        ];

        foreach ($links as $link) {
            $safeUrl = NewsItem::sanitizeUrl($link->url);
            if (! $safeUrl) {
                continue;
            }

            if (! array_key_exists($link->section, $grouped)) {
                continue;
            }

            $grouped[$link->section][] = [
                'id' => $link->id,
                'section' => $link->section,
                'title' => $link->title,
                'subtitle' => $link->subtitle,
                'url' => $safeUrl,
                'badge_text' => $link->badge_text,
                'is_highlighted' => $link->is_highlighted,
                'is_affiliate' => $link->is_affiliate,
                'sort_order' => $link->sort_order,
            ];
        }

        return response()->json([
            'data' => $grouped,
        ]);
    }
}
