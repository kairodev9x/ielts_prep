<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\ValueObjects;

use Database\Factories\Assessment\WritingSubmissionFactory;
use Domain\Assessment\ValueObjects\CriterionScore;
use Domain\Assessment\ValueObjects\CriterionScores;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\ValueObjects\Band;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CriterionScoresTest extends TestCase
{
    /**
     * @return iterable<string, array{list<float>, string}>
     */
    public static function averages(): iterable
    {
        yield 'all equal' => [[6.0, 6.0, 6.0, 6.0], '6.0'];
        yield 'exact half' => [[6.0, 7.0, 6.0, 7.0], '6.5'];
        yield 'a quarter rounds up' => [[6.0, 6.0, 6.0, 7.0], '6.5'];
        yield 'three quarters rounds up' => [[6.5, 7.0, 7.0, 7.0], '7.0'];
        yield 'just under a quarter rounds down' => [[6.0, 6.0, 6.0, 6.5], '6.0'];
    }

    /**
     * @param  list<float>  $bands
     */
    #[DataProvider('averages')]
    public function test_overall_band_is_the_mean_to_the_nearest_half(array $bands, string $overall): void
    {
        $byCriterion = array_combine(array_map(fn (WritingCriterion $c): string => $c->value, WritingCriterion::cases()), $bands);

        $this->assertSame($overall, (string) WritingSubmissionFactory::scores($byCriterion)->overallBand());
    }

    public function test_keeps_criteria_in_order_and_round_trips_through_an_array(): void
    {
        $scores = WritingSubmissionFactory::scores(['lexical_resource' => 5.5]);

        $copy = CriterionScores::fromArray($scores->toArray());

        $this->assertEquals($scores, $copy);
        $this->assertSame(WritingCriterion::TaskResponse, $copy->scores[0]->criterion);
        $this->assertSame(5.5, $copy->for(WritingCriterion::LexicalResource)->band->value);
        $this->assertSame('cities should invest', $copy->scores[0]->issues[0]->excerpt);
    }

    public function test_needs_every_criterion_exactly_once(): void
    {
        $one = new CriterionScore(WritingCriterion::TaskResponse, new Band(6.0), 'ok', []);

        $this->expectException(InvalidArgumentException::class);

        new CriterionScores([$one, $one]);
    }

    public function test_refuses_a_missing_criterion(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CriterionScores([new CriterionScore(WritingCriterion::TaskResponse, new Band(6.0), 'ok', [])]);
    }
}
