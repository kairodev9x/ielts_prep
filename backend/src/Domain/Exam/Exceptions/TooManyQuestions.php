<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * Adding questions would take a draft past the questions of a real test (ADR-0019).
 */
final class TooManyQuestions extends DomainException
{
    private function __construct(
        string $message,
        public readonly int $questionCount,
        public readonly int $adding,
        public readonly int $maximum,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{questionCount: int, adding: int, maximum: int}
     */
    public function details(): array
    {
        return [
            'questionCount' => $this->questionCount,
            'adding' => $this->adding,
            'maximum' => $this->maximum,
        ];
    }

    public static function whenAdding(int $questionCount, int $adding, int $maximum): self
    {
        return new self(
            "Cannot add {$adding} question(s): the draft has {$questionCount} of at most {$maximum}.",
            $questionCount,
            $adding,
            $maximum,
        );
    }
}
