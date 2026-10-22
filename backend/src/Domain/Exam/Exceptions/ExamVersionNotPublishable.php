<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The draft is incomplete. Carries every problem at once so the review screen can
 * list them all (SPEC US-12 AC5).
 */
final class ExamVersionNotPublishable extends DomainException
{
    /**
     * @param  list<int>  $questionsWithoutAnswer  question numbers, ascending
     */
    private function __construct(
        string $message,
        public readonly int $questionCount,
        public readonly int $requiredQuestionCount,
        public readonly array $questionsWithoutAnswer,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{questionCount: int, requiredQuestionCount: int, questionsWithoutAnswer: list<int>}
     */
    public function details(): array
    {
        return [
            'questionCount' => $this->questionCount,
            'requiredQuestionCount' => $this->requiredQuestionCount,
            'questionsWithoutAnswer' => $this->questionsWithoutAnswer,
        ];
    }

    /**
     * @param  list<int>  $questionsWithoutAnswer
     */
    public static function because(int $questionCount, int $requiredQuestionCount, array $questionsWithoutAnswer): self
    {
        $problems = [];

        if ($questionCount !== $requiredQuestionCount) {
            $problems[] = "it has {$questionCount} questions instead of {$requiredQuestionCount}";
        }

        if ($questionsWithoutAnswer !== []) {
            $problems[] = 'questions '.implode(', ', $questionsWithoutAnswer).' have no answer';
        }

        return new self(
            'Exam version cannot be published: '.implode('; ', $problems).'.',
            $questionCount,
            $requiredQuestionCount,
            $questionsWithoutAnswer,
        );
    }
}
