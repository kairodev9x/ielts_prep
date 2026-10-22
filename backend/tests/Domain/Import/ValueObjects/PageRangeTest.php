<?php

declare(strict_types=1);

namespace Tests\Domain\Import\ValueObjects;

use Domain\Import\ValueObjects\PageRange;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageRangeTest extends TestCase
{
    public function test_counts_its_pages_inclusively(): void
    {
        $this->assertSame(14, (new PageRange(18, 31))->pageCount());
        $this->assertSame(1, (new PageRange(5, 5))->pageCount());
    }

    public function test_prints_as_a_range_or_a_single_page(): void
    {
        $this->assertSame('18–31', (string) new PageRange(18, 31));
        $this->assertSame('5', (string) new PageRange(5, 5));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidRanges(): iterable
    {
        yield 'page zero' => [0, 3];
        yield 'negative page' => [-1, 3];
        yield 'ends before it starts' => [10, 9];
    }

    #[DataProvider('invalidRanges')]
    public function test_rejects_an_invalid_range(int $from, int $to): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PageRange($from, $to);
    }

    public function test_knows_whether_it_overlaps_another_range(): void
    {
        $questions = new PageRange(18, 31);

        $this->assertTrue($questions->overlaps(new PageRange(31, 32)));
        $this->assertTrue($questions->overlaps(new PageRange(10, 18)));
        $this->assertTrue($questions->overlaps(new PageRange(20, 21)));
        $this->assertFalse($questions->overlaps(new PageRange(32, 40)));
        $this->assertFalse($questions->overlaps(new PageRange(1, 17)));
    }

    public function test_knows_whether_it_fits_in_a_document(): void
    {
        $this->assertTrue((new PageRange(140, 150))->fitsWithin(150));
        $this->assertFalse((new PageRange(140, 151))->fitsWithin(150));
    }

    public function test_ranges_are_equal_when_both_ends_match(): void
    {
        $this->assertTrue((new PageRange(1, 2))->equals(new PageRange(1, 2)));
        $this->assertFalse((new PageRange(1, 2))->equals(new PageRange(1, 3)));
    }
}
