<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\Grading;

use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\GradedEssay;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Support\Arr;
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
     * @return iterable<string, array{string, mixed}> a path in the valid response and its new value; null removes the key
     */
    public static function invalidResponses(): iterable
    {
        yield 'no criteria' => ['criteria', []];
        yield 'a criterion missing' => ['criteria.3', null];
        yield 'a criterion twice' => ['criteria.1.criterion', 'task_response'];
        yield 'unknown criterion' => ['criteria.0.criterion', 'pronunciation'];
        yield 'band above 9' => ['criteria.0.band', 9.5];
        yield 'band not a half step' => ['criteria.0.band', 6.3];
        yield 'no feedback' => ['criteria.0.feedback', null];
    }

    #[DataProvider('invalidResponses')]
    public function test_refuses_an_invalid_grading(string $path, mixed $value): void
    {
        $response = $this->response();
        if ($value === null) {
            Arr::forget($response, $path);
        } else {
            Arr::set($response, $path, $value);
        }

        $this->expectException(InvalidGradingResponse::class);

        GradedEssay::fromAiResponse($response, self::ESSAY);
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
