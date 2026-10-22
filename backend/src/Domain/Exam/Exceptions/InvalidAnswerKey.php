<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * An edit would leave answers that break the answer key rules (ADR-0005).
 */
final class InvalidAnswerKey extends DomainException
{
    /**
     * @param  list<int>  $questionNumbers  the questions to fix, ascending
     */
    private function __construct(string $message, public readonly array $questionNumbers)
    {
        parent::__construct($message);
    }

    /**
     * @return array{questionNumbers: list<int>}
     */
    public function details(): array
    {
        return ['questionNumbers' => $this->questionNumbers];
    }

    public static function forQuestion(int $number, string $reason): self
    {
        return new self("Question {$number} has an invalid answer: {$reason}", [$number]);
    }

    /**
     * @param  list<int>  $questionNumbers
     */
    public static function longerThanNewWordLimit(array $questionNumbers): self
    {
        return new self(
            'The new word limit is shorter than the answers of questions '.implode(', ', $questionNumbers).'.',
            $questionNumbers,
        );
    }
}
