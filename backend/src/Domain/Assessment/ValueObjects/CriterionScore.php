<?php

declare(strict_types=1);

namespace Domain\Assessment\ValueObjects;

use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\ValueObjects\Band;
use InvalidArgumentException;

/**
 * The band and comments for one criterion of an essay (GLOSSARY: CriterionScore).
 */
final readonly class CriterionScore
{
    /**
     * @param  list<WritingIssue>  $issues
     */
    public function __construct(
        public WritingCriterion $criterion,
        public Band $band,
        public string $feedback,
        public array $issues,
    ) {}

    /**
     * @param  array<mixed>  $data  as stored: {criterion, band, feedback, issues: [{excerpt, suggestion, explanation}]}
     */
    public static function fromArray(array $data): self
    {
        $criterion = WritingCriterion::tryFrom(is_string($data['criterion'] ?? null) ? $data['criterion'] : '');
        $band = $data['band'] ?? null;
        $feedback = $data['feedback'] ?? null;
        $issues = $data['issues'] ?? null;
        if ($criterion === null || ! is_numeric($band) || ! is_string($feedback) || ! is_array($issues)) {
            throw new InvalidArgumentException('A stored criterion score needs a criterion, a band, feedback and issues.');
        }

        $parsed = [];
        foreach ($issues as $issue) {
            if (! is_array($issue) || ! is_string($issue['excerpt'] ?? null) || ! is_string($issue['suggestion'] ?? null) || ! is_string($issue['explanation'] ?? null)) {
                throw new InvalidArgumentException('A stored writing issue needs an excerpt, a suggestion and an explanation.');
            }
            $parsed[] = new WritingIssue($issue['excerpt'], $issue['suggestion'], $issue['explanation']);
        }

        return new self($criterion, new Band((float) $band), $feedback, $parsed);
    }

    /**
     * @return array{criterion: string, band: float, feedback: string, issues: list<array{excerpt: string, suggestion: string, explanation: string}>}
     */
    public function toArray(): array
    {
        return [
            'criterion' => $this->criterion->value,
            'band' => $this->band->value,
            'feedback' => $this->feedback,
            'issues' => array_map(fn (WritingIssue $issue): array => $issue->toArray(), $this->issues),
        ];
    }
}
