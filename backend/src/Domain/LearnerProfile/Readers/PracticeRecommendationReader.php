<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Readers;

use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\PassageQuestionSnapshot;
use Domain\Exam\Contracts\Data\PublishedPassageSnapshot;
use Domain\Exam\Contracts\PublishedPassageReader;
use Domain\LearnerProfile\Data\PracticeRecommendation;
use Domain\LearnerProfile\Data\QuestionTypeStanding;
use Domain\LearnerProfile\Data\RecommendedPassage;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\Shared\Enums\QuestionType;
use LogicException;

/**
 * SPEC US-51: passages to practise for each of the learner's weakest question types
 * (ADR-0018).
 */
final class PracticeRecommendationReader
{
    public const int WEAKNESSES = 3;

    public const int PASSAGES_PER_WEAKNESS = 3;

    /** A passage scored within this many days counts as practised recently (AC2). */
    public const int RECENT_DAYS = 7;

    public function __construct(
        private readonly MasteryOverviewReader $mastery,
        private readonly PublishedPassageReader $passages,
    ) {}

    /**
     * @return list<PracticeRecommendation> weakest type first
     */
    public function read(int $learnerId): array
    {
        $weaknesses = array_slice($this->mastery->read($learnerId)->weaknesses, 0, self::WEAKNESSES);
        if ($weaknesses === []) {
            return [];
        }

        $passages = $this->passages->read($learnerId);
        $lastPractised = $this->lastPractisedAt($learnerId, $passages);

        return array_map(
            fn (QuestionTypeStanding $weakness): PracticeRecommendation => new PracticeRecommendation(
                $weakness->questionType,
                $weakness->mastery ?? throw new LogicException('A weakness always has a mastery.'),
                $this->passagesFor($weakness->questionType, $passages, $lastPractised),
            ),
            $weaknesses,
        );
    }

    /**
     * @param  list<PublishedPassageSnapshot>  $passages
     * @param  array<int, CarbonImmutable>  $lastPractised  by section id
     * @return list<RecommendedPassage>
     */
    private function passagesFor(QuestionType $type, array $passages, array $lastPractised): array
    {
        $candidates = [];
        foreach ($passages as $passage) {
            $count = count(array_filter($passage->questions, fn (PassageQuestionSnapshot $question): bool => $question->questionType === $type));
            if ($count > 0) {
                $candidates[] = new RecommendedPassage(
                    examId: $passage->examId,
                    examTitle: $passage->examTitle,
                    examVersionId: $passage->examVersionId,
                    sectionId: $passage->sectionId,
                    position: $passage->position,
                    title: $passage->title,
                    questionCount: $count,
                    lastPractisedAt: $lastPractised[$passage->sectionId] ?? null,
                );
            }
        }

        $recentSince = CarbonImmutable::now()->subDays(self::RECENT_DAYS);
        usort($candidates, fn (RecommendedPassage $a, RecommendedPassage $b): int => [
            $a->lastPractisedAt?->greaterThan($recentSince) ?? false,
            $b->questionCount,
            $a->lastPractisedAt?->getTimestamp() ?? PHP_INT_MIN,
        ] <=> [
            $b->lastPractisedAt?->greaterThan($recentSince) ?? false,
            $a->questionCount,
            $b->lastPractisedAt?->getTimestamp() ?? PHP_INT_MIN,
        ]);

        return array_slice($candidates, 0, self::PASSAGES_PER_WEAKNESS);
    }

    /**
     * @param  list<PublishedPassageSnapshot>  $passages
     * @return array<int, CarbonImmutable> by section id; passages never practised are absent
     */
    private function lastPractisedAt(int $learnerId, array $passages): array
    {
        $sectionOf = [];
        foreach ($passages as $passage) {
            foreach ($passage->questions as $question) {
                $sectionOf[$question->id] = $passage->sectionId;
            }
        }
        if ($sectionOf === []) {
            return [];
        }

        $last = [];
        foreach (QuestionOutcome::query()->lastOccurrenceOf($learnerId, array_keys($sectionOf))->get() as $outcome) {
            $section = $sectionOf[$outcome->question_id];
            if (! isset($last[$section]) || $outcome->occurred_at->greaterThan($last[$section])) {
                $last[$section] = $outcome->occurred_at;
            }
        }

        return $last;
    }
}
