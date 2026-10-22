<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\Grading;

use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\GradedEssay;
use Domain\Shared\Enums\WritingCriterion;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// ADR-0008: AI output is validated before it reaches the domain.
final class GradedEssayTest extends TestCase
{
    private const string ESSAY = "Some people think that  governments should spend more on public transport.\nI agree with this view.";

    public function test_reads_a_valid_grading_in_criterion_order(): void
    {
        $scores = GradedEssay::fromAiResponse($this->response(), self::ESSAY);

        $this->assertSame(WritingCriterion::TaskResponse, $scores->scores[0]->criterion);
        $this->assertSame(7.0, $scores->for(WritingCriterion::TaskResponse)->band->value);
        $this->assertSame('6.5', (string) $scores->overallBand());
        $this->assertSame('governments should spend more', $scores->for(WritingCriterion::TaskResponse)->issues[0]->excerpt);
    }

    public function test_finds_a_quote_whatever_its_case_and_spacing(): void
    {
        $response = $this->response(excerpt: 'THINK THAT governments');

        $scores = GradedEssay::fromAiResponse($response, self::ESSAY);

        $this->assertCount(1, $scores->for(WritingCriterion::TaskResponse)->issues);
    }

    public function test_drops_an_issue_quoting_words_not_in_the_essay(): void
    {
        $scores = GradedEssay::fromAiResponse($this->response(excerpt: 'roads are always better'), self::ESSAY);

        $this->assertSame([], $scores->for(WritingCriterion::TaskResponse)->issues);
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>}>
     */
    public static function invalidResponses(): iterable
    {
        yield 'no criteria' => [fn (array $r): array => ['criteria' => []]];
        yield 'a criterion missing' => [function (array $r): array {
            array_pop($r['criteria']);

            return $r;
        }];
        yield 'a criterion twice' => [function (array $r): array {
            $r['criteria'][1]['criterion'] = 'task_response';

            return $r;
        }];
        yield 'unknown criterion' => [function (array $r): array {
            $r['criteria'][0]['criterion'] = 'pronunciation';

            return $r;
        }];
        yield 'band above 9' => [function (array $r): array {
            $r['criteria'][0]['band'] = 9.5;

            return $r;
        }];
        yield 'band not a half step' => [function (array $r): array {
            $r['criteria'][0]['band'] = 6.3;

            return $r;
        }];
        yield 'no feedback' => [function (array $r): array {
            unset($r['criteria'][0]['feedback']);

            return $r;
        }];
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $break
     */
    #[DataProvider('invalidResponses')]
    public function test_refuses_an_invalid_grading(callable $break): void
    {
        $this->expectException(InvalidGradingResponse::class);

        GradedEssay::fromAiResponse($break($this->response()), self::ESSAY);
    }

    /**
     * @return array<string, mixed>
     */
    private function response(string $excerpt = 'governments should spend more'): array
    {
        $bands = ['task_response' => 7.0, 'coherence_cohesion' => 6.5, 'lexical_resource' => 6.5, 'grammatical_range' => 6.0];
        $criteria = [];
        foreach (array_reverse($bands, true) as $criterion => $band) {
            $criteria[] = [
                'criterion' => $criterion,
                'band' => $band,
                'feedback' => 'Feedback.',
                'issues' => $criterion === 'task_response'
                    ? [['excerpt' => $excerpt, 'suggestion' => 'should invest more', 'explanation' => 'More precise.']]
                    : [],
            ];
        }

        return ['criteria' => $criteria];
    }
}
