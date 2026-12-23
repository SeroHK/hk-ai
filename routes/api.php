<?php

use App\Http\Controllers\Api\CronController;
use Illuminate\Support\Facades\Route;

// Scheduled cron ingestion trigger (secret-protected + rate-limited)
Route::post('/cron/fetch-news', [CronController::class, 'fetchNews'])
    ->middleware('throttle:5,1');
