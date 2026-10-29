<?php

declare(strict_types=1);

namespace Domain\Exam\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The draft is incomplete. Carries every problem at once so the review screen can
 * list them all (SPEC US-12 AC5, AC8).
 */
final class ExamVersionNotPublishable extends DomainException
{
    /**
     * @param  list<int>  $questionsWithoutAnswer  question numbers, ascending
     * @param  list<int>  $emptyPassages  positions of passages without questions
     * @param  list<array{passage: int, group: int}>  $emptyGroups  positions of groups without questions
     */
    private function __construct(
        string $message,
        public readonly int $questionCount,
        public readonly int $requiredQuestionCount,
        public readonly array $questionsWithoutAnswer,
        public readonly array $emptyPassages,
        public readonly array $emptyGroups,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{questionCount: int, requiredQuestionCount: int, questionsWithoutAnswer: list<int>, emptyPassages: list<int>, emptyGroups: list<array{passage: int, group: int}>}
     */
    public function details(): array
    {
        return [
            'questionCount' => $this->questionCount,
            'requiredQuestionCount' => $this->requiredQuestionCount,
            'questionsWithoutAnswer' => $this->questionsWithoutAnswer,
            'emptyPassages' => $this->emptyPassages,
            'emptyGroups' => $this->emptyGroups,
        ];
    }

    /**
     * @param  list<int>  $questionsWithoutAnswer
     * @param  list<int>  $emptyPassages
     * @param  list<array{passage: int, group: int}>  $emptyGroups
     */
    public static function because(
        int $questionCount,
        int $requiredQuestionCount,
        array $questionsWithoutAnswer,
        array $emptyPassages,
        array $emptyGroups,
    ): self {
        $problems = [];

        if ($questionCount !== $requiredQuestionCount) {
            $problems[] = "it has {$questionCount} questions instead of {$requiredQuestionCount}";
        }

        if ($questionsWithoutAnswer !== []) {
            $problems[] = 'questions '.implode(', ', $questionsWithoutAnswer).' have no answer';
        }

        if ($emptyPassages !== []) {
            $problems[] = 'passages '.implode(', ', $emptyPassages).' have no questions';
        }

        if ($emptyGroups !== []) {
            $problems[] = 'groups '.implode(', ', array_map(
                fn (array $group): string => "{$group['passage']}.{$group['group']}",
                $emptyGroups,
            )).' have no questions';
        }

        return new self(
            'Exam version cannot be published: '.implode('; ', $problems).'.',
            $questionCount,
            $requiredQuestionCount,
            $questionsWithoutAnswer,
            $emptyPassages,
            $emptyGroups,
        );
    }
}
