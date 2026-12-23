<?php

use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\SupportLinkController;
use Illuminate\Support\Facades\Route;

// Public read endpoints (rate-limited for DoS resilience)
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/news', [NewsController::class, 'index']);
    Route::get('/news/{slug}', [NewsController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+');
    Route::get('/support-links', [SupportLinkController::class, 'index']);
});

// Public engagement endpoints (strictly throttled & integer-bound)
Route::post('/news/{newsItem}/view', [NewsController::class, 'recordView'])
    ->whereNumber('newsItem')
    ->middleware('throttle:60,1');

Route::post('/news/{newsItem}/like', [NewsController::class, 'toggleLike'])
    ->whereNumber('newsItem')
    ->middleware('throttle:30,1');

// Scheduled cron ingestion trigger (timing-safe secret header + strict throttle)
Route::post('/cron/fetch-news', [CronController::class, 'fetchNews'])
    ->middleware('throttle:5,1');
