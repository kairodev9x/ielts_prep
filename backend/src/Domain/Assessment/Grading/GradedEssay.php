<?php

declare(strict_types=1);

namespace Domain\Assessment\Grading;

use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\ValueObjects\CriterionScore;
use Domain\Assessment\ValueObjects\CriterionScores;
use Domain\Assessment\ValueObjects\WritingIssue;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Turns the AI's JSON into criterion scores; nothing invalid gets through (ADR-0008).
 *
 * Expected: {"criteria": [{"criterion", "band", "feedback", "issues": [{"excerpt",
 * "suggestion", "explanation"}]}]}, one entry per criterion.
 */
final class GradedEssay
{
    /**
     * An issue whose excerpt is not in the essay is dropped: the learner must only see
     * words they actually wrote (SPEC US-41 AC2).
     *
     * @param  array<mixed>  $response  the decoded JSON
     *
     * @throws InvalidGradingResponse
     */
    public static function fromAiResponse(array $response, string $essay): CriterionScores
    {
        $validator = Validator::make($response, [
            'criteria' => ['required', 'array', 'list', 'size:'.count(WritingCriterion::cases())],
            'criteria.*.criterion' => ['required', Rule::enum(WritingCriterion::class), 'distinct'],
            'criteria.*.band' => ['required', 'numeric', 'between:0,9', 'multiple_of:0.5'],
            'criteria.*.feedback' => ['required', 'string'],
            'criteria.*.issues' => ['present', 'array', 'list'],
            'criteria.*.issues.*.excerpt' => ['required', 'string'],
            'criteria.*.issues.*.suggestion' => ['required', 'string'],
            'criteria.*.issues.*.explanation' => ['required', 'string'],
        ]);
        if ($validator->fails()) {
            throw InvalidGradingResponse::because(array_values($validator->errors()->all()));
        }

        /** @var array{criteria: list<array{criterion: string, band: int|float|string, feedback: string, issues: list<array{excerpt: string, suggestion: string, explanation: string}>}>} $valid */
        $valid = $validator->validated();
        $normalisedEssay = self::normalise($essay);

        $scores = [];
        foreach ($valid['criteria'] as $item) {
            $issues = [];
            foreach ($item['issues'] as $issue) {
                if (str_contains($normalisedEssay, self::normalise($issue['excerpt']))) {
                    $issues[] = new WritingIssue($issue['excerpt'], $issue['suggestion'], $issue['explanation']);
                }
            }
            $scores[] = new CriterionScore(
                criterion: WritingCriterion::from($item['criterion']),
                band: new Band((float) $item['band']),
                feedback: $item['feedback'],
                issues: $issues,
            );
        }

        try {
            return new CriterionScores($scores);
        } catch (InvalidArgumentException $exception) {
            throw InvalidGradingResponse::because([$exception->getMessage()]);
        }
    }

    /** Case and runs of whitespace do not matter when finding a quote in the essay. */
    private static function normalise(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text) ?? $text));
    }
}
