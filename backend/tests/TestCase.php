<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Collection;

abstract class TestCase extends BaseTestCase
{
    /**
     * The item at a key of a list or collection; the test fails when there is none, so a
     * shorter result reads as a failure rather than a null error.
     *
     * @template TValue
     *
     * @param  Collection<array-key, TValue>|array<array-key, TValue>  $items
     * @return TValue
     */
    protected static function at(Collection|array $items, int|string $key): mixed
    {
        return $items[$key] ?? self::fail("Nothing at [{$key}].");
    }
}
