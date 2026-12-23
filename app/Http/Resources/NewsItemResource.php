<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\NewsItem
 */
class NewsItemResource extends JsonResource
{
    /**
     * Transform the resource into an array with an explicit safe allowlist.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'simple_title' => $this->simple_title,
            'source_name' => $this->source_name,
            'source_type' => $this->source_type,
            'source_url' => $this->source_url,
            'thumbnail_url' => $this->thumbnail_url,
            'category' => $this->category,
            'relevance_score' => $this->relevance_score,
            'standard_summary' => $this->standard_summary,
            'simple_summary' => $this->simple_summary,
            'why_it_matters' => $this->why_it_matters,
            'tags' => is_array($this->tags) ? array_values($this->tags) : [],
            'views_count' => $this->views_count,
            'likes_count' => $this->likes_count,
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'published_human' => $this->published_at?->diffForHumans(),
        ];
    }
}
