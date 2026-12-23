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
        Schema::create('support_links', function (Blueprint $table) {
            $table->id();
            $table->enum('section', ['direct_support', 'affiliate_tools', 'socials'])->index();
            $table->string('title', 120);
            $table->string('subtitle', 255)->nullable();
            $table->string('url', 2048);
            $table->string('badge_text', 40)->nullable();
            $table->boolean('is_highlighted')->default(false);
            $table->boolean('is_affiliate')->default(false);
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['is_active', 'section', 'sort_order'], 'support_links_active_section_sort_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_links');
    }
};
