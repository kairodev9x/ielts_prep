<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base of every API response (ADR-0016).
 *
 * - A response is wrapped as {"data": ...}; nested resources are not. A collection is
 *   wrapped by the controller: `X::collect($items, DataCollection::class)->wrap('data')`.
 * - laravel-data answers 201 to any POST; here a POST that changes a record (publish)
 *   answers 200, and an endpoint that creates one sets 201 itself.
 */
abstract class ApiResource extends Data
{
    public function defaultWrap(): string
    {
        return 'data';
    }

    protected function calculateResponseStatus(Request $request): int
    {
        return Response::HTTP_OK;
    }
}
