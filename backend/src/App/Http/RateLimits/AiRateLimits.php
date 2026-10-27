<?php

declare(strict_types=1);

namespace App\Http\RateLimits;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Daily limits per learner on the endpoints that start an AI call (SPEC §8). Every request
 * to them counts, retries included. Over the limit: 429 in the business-error shape, so
 * the SPA can say how many are allowed.
 */
final class AiRateLimits
{
    public const string IMPORT = 'ai-import';

    public const string GRADING = 'ai-grading';

    public static function register(): void
    {
        RateLimiter::for(self::IMPORT, fn (Request $request): Limit => self::perDay($request, self::IMPORT, Config::integer('ai.rate_limits.imports_per_day')));
        RateLimiter::for(self::GRADING, fn (Request $request): Limit => self::perDay($request, self::GRADING, Config::integer('ai.rate_limits.gradings_per_day')));
    }

    private static function perDay(Request $request, string $name, int $max): Limit
    {
        $learnerId = $request->user()?->getAuthIdentifier();
        $key = is_int($learnerId) || is_string($learnerId) ? (string) $learnerId : (string) $request->ip();

        return Limit::perDay($max)
            ->by("{$name}:{$key}")
            ->response(fn (Request $request, array $headers): JsonResponse => new JsonResponse(
                [
                    'error' => [
                        'code' => 'ai_rate_limited',
                        'message' => "The daily limit of {$max} is reached.",
                        'details' => ['limit' => $max, 'kind' => $name],
                    ],
                ],
                429,
                $headers,
            ));
    }
}
