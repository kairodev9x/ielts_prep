<?php

declare(strict_types=1);

namespace Domain\Exam\States;

use Domain\Shared\States\State;

/**
 * A version is edited while Draft and frozen once Published (ADR-0003).
 */
abstract class ExamVersionState extends State
{
    public static function transitions(): array
    {
        return [
            Draft::class => [Published::class],
            Published::class => [],
        ];
    }
}
