<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts;

use Domain\Exam\Contracts\Data\ExamVersionSnapshot;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;

/**
 * Read access to published exams for other domains (Practice).
 */
interface PublishedExamReader
{
    /**
     * @throws PublishedExamNotFound
     */
    public function read(int $learnerId, int $examVersionId): ExamVersionSnapshot;
}
