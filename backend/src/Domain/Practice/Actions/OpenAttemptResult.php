<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Domain\Practice\Data\AttemptSheet;
use Domain\Practice\Data\OpenAttemptData;
use Domain\Practice\Exceptions\AttemptNotScored;
use Domain\Practice\States\Scored;

/**
 * The scored attempt for the result screen (SPEC US-32), answer keys included.
 */
final class OpenAttemptResult
{
    public function __construct(private readonly OpenAttempt $openAttempt) {}

    /**
     * @throws AttemptNotScored
     */
    public function execute(OpenAttemptData $data): AttemptSheet
    {
        $sheet = $this->openAttempt->execute($data);
        if (! $sheet->attempt->state instanceof Scored) {
            throw AttemptNotScored::forAttempt($sheet->attempt->id);
        }

        return $sheet;
    }
}
