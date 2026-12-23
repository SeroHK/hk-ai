<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('guid', 255)->unique();
            $table->string('slug', 255)->unique();
            $table->string('title', 500);
            $table->string('simple_title', 500);
            $table->string('source_name', 120);
            $table->enum('source_type', ['official', 'gaming', 'podcast', 'industry'])->index();
            $table->string('source_url', 2048);
            $table->string('thumbnail_url', 2048)->nullable();
            $table->enum('category', [
                'Official Statements',
                'Gaming & Interactive',
                'Podcasts & Discussions',
                'Tools & Dev',
                'Research & Breakthroughs',
            ])->index();
            $table->unsignedTinyInteger('relevance_score')->default(7);
            $table->text('standard_summary');
            $table->text('simple_summary');
            $table->string('why_it_matters', 500);
            $table->json('tags');
            $table->unsignedBigInteger('views_count')->default(0)->index();
            $table->unsignedBigInteger('likes_count')->default(0)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('published_at')->index();
            $table->timestamps();

            $table->index(['is_featured', 'published_at'], 'news_items_featured_published_idx');
            $table->index(['category', 'published_at'], 'news_items_category_published_idx');
            $table->index(['source_type', 'published_at'], 'news_items_source_published_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_items');
    }
};
