<?php

declare(strict_types=1);

namespace App\Http\Errors;

use Illuminate\Http\JsonResponse;

/**
 * Every API 404 has one body, whether the record does not exist or belongs to another
 * learner (SPEC §8), so the response never names the model or hints that an id is taken.
 */
final class NotFoundResponse
{
    public static function make(): JsonResponse
    {
        return new JsonResponse(
            ['error' => ['code' => 'not_found', 'message' => 'Not found.', 'details' => (object) []]],
            404,
        );
    }
}
