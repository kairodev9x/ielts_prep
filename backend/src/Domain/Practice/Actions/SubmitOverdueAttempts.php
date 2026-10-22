<?php

declare(strict_types=1);

namespace Domain\Practice\Actions;

use Carbon\CarbonImmutable;
use Domain\Practice\Models\Attempt;
use Throwable;

/**
 * The every-minute sweep (ADR-0007): submits every Test attempt past its deadline.
 * One attempt that fails to score is reported and does not stop the others.
 */
final class SubmitOverdueAttempts
{
    public function __construct(private readonly SubmitOverdueAttempt $submitOverdueAttempt) {}

    /**
     * @return int attempts submitted
     */
    public function execute(): int
    {
        $submitted = 0;

        foreach (Attempt::query()->overdue(CarbonImmutable::now())->orderBy('id')->get(['id']) as $attempt) {
            try {
                $submitted += $this->submitOverdueAttempt->execute($attempt->id) ? 1 : 0;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $submitted;
    }
}
