<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    /**
     * Trigger `php artisan news:fetch` from a scheduled external cron (e.g. GitHub Actions).
     * Protected by a timing-safe X-Cron-Secret header comparison.
     */
    public function fetchNews(Request $request): JsonResponse
    {
        $configuredSecret = (string) config('services.cron.secret');
        $providedSecret = (string) $request->header('X-Cron-Secret', '');

        // Fail closed if CRON_SECRET is not configured
        if ($configuredSecret === '' || strlen($configuredSecret) < 16) {
            return response()->json([
                'ok' => false,
                'message' => 'Cron secret is not properly configured on the server.',
            ], 503);
        }

        if ($providedSecret === '' || ! hash_equals($configuredSecret, $providedSecret)) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized cron trigger.',
            ], 401);
        }

        $exitCode = Artisan::call('news:fetch', [
            '--limit' => 5,
        ]);

        return response()->json([
            'ok' => $exitCode === 0,
            'exit_code' => $exitCode,
            'summary' => trim(Artisan::output()),
            'ran_at' => now()->toIso8601String(),
        ], $exitCode === 0 ? 200 : 500);
    }
}
