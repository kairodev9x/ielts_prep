<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts;

use Domain\Exam\Contracts\Data\PublishedPassage;

/**
 * The passages a learner can practise, for other domains (LearnerProfile, ADR-0018).
 */
interface PublishedPassageCatalog
{
    /**
     * Passages of the latest published version of each of the learner's Reading exams;
     * no answers.
     *
     * @return list<PublishedPassage> by exam version, then passage position
     */
    public function forLearner(int $learnerId): array;
}
