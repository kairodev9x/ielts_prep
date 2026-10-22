<?php

declare(strict_types=1);

namespace Domain\Practice\Enums;

/**
 * ADR-0007: Practice is one section without a time limit; Test is the whole exam
 * under a hard deadline.
 */
enum AttemptMode: string
{
    case Practice = 'practice';
    case Test = 'test';
}
