<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use Domain\Practice\Models\Attempt;

/**
 * The attempt state as the API shows it: one case per state of AttemptState, by its
 * stored name. A new state without a case fails loudly.
 */
enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Scored = 'scored';

    public static function of(Attempt $attempt): self
    {
        return self::from($attempt->state::name());
    }
}
