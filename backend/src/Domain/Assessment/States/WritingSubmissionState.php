<?php

declare(strict_types=1);

namespace Domain\Assessment\States;

use Domain\Shared\States\State;

/**
 * An essay is graded on the queue; a failed grading can be run again (SPEC US-40 AC4).
 */
abstract class WritingSubmissionState extends State
{
    public static function transitions(): array
    {
        return [
            Submitted::class => [Grading::class],
            Grading::class => [Graded::class, Failed::class],
            Failed::class => [Grading::class],
            Graded::class => [],
        ];
    }
}
