<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\States\Published;

/**
 * The version state as the API shows it, independent of the State class names.
 */
enum ExamVersionStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public static function of(ExamVersion $version): self
    {
        return $version->state instanceof Published ? self::Published : self::Draft;
    }
}
