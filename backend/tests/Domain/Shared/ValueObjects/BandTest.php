<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\ValueObjects;

use Domain\Shared\ValueObjects\Band;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BandTest extends TestCase
{
    /**
     * @return iterable<string, array{float}>
     */
    public static function validBands(): iterable
    {
        yield 'lowest' => [0.0];
        yield 'half step' => [0.5];
        yield 'typical' => [6.5];
        yield 'whole' => [7.0];
        yield 'highest' => [9.0];
    }

    /**
     * @return iterable<string, array{float}>
     */
    public static function invalidBands(): iterable
    {
        yield 'below zero' => [-0.5];
        yield 'above nine' => [9.5];
        yield 'not a half step' => [6.3];
        yield 'quarter step' => [6.25];
        yield 'not a number' => [NAN];
        yield 'infinite' => [INF];
    }

    #[DataProvider('validBands')]
    public function test_accepts_bands_from_zero_to_nine_in_half_steps(float $value): void
    {
        $this->assertSame($value, (new Band($value))->value);
    }

    #[DataProvider('invalidBands')]
    public function test_rejects_values_outside_the_band_scale(float $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Band($value);
    }

    public function test_accepts_an_integer(): void
    {
        $this->assertSame(7.0, (new Band(7))->value);
    }

    public function test_formats_with_one_decimal(): void
    {
        $this->assertSame('6.5', (string) new Band(6.5));
        $this->assertSame('7.0', (string) new Band(7));
        $this->assertSame('0.0', (string) new Band(-0.0));
    }

    public function test_compares_by_value(): void
    {
        $this->assertTrue((new Band(6.5))->equals(new Band(6.5)));
        $this->assertFalse((new Band(6.5))->equals(new Band(7)));
    }

    public function test_serialises_to_a_json_number(): void
    {
        $this->assertSame('{"band":6.5}', json_encode(['band' => new Band(6.5)]));
    }
}
