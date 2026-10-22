<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use Domain\Import\Models\ImportJob;

/**
 * The import state as the API shows it (SPEC US-11 AC1): one case per state of
 * ImportJobState, by its stored name. A new state without a case fails loudly.
 */
enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Extracting = 'extracting';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public static function of(ImportJob $importJob): self
    {
        return self::from($importJob->state::name());
    }
}
