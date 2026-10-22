<?php

declare(strict_types=1);

namespace Domain\Assessment\ValueObjects;

use InvalidArgumentException;

/**
 * One concrete problem in the essay: the words as written and a better version
 * (SPEC US-41 AC2).
 */
final readonly class WritingIssue
{
    public function __construct(
        public string $excerpt,
        public string $suggestion,
        public string $explanation,
    ) {
        if (trim($excerpt) === '') {
            throw new InvalidArgumentException('An issue must quote the essay.');
        }
    }

    /**
     * @return array{excerpt: string, suggestion: string, explanation: string}
     */
    public function toArray(): array
    {
        return ['excerpt' => $this->excerpt, 'suggestion' => $this->suggestion, 'explanation' => $this->explanation];
    }
}
