<?php

declare(strict_types=1);

namespace Domain\Shared\Enums;

/**
 * IELTS test module; decides the Reading band conversion table (ADR-0004).
 */
enum Module: string
{
    case Academic = 'academic';
    case GeneralTraining = 'general_training';
}
