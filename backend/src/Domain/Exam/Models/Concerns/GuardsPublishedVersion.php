<?php

declare(strict_types=1);

namespace Domain\Exam\Models\Concerns;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\QueryBuilders\ExamVersionQueryBuilder;

/**
 * Content of a published version (section, group, question) cannot be created, changed,
 * moved or deleted (ADR-0003), whatever code path tries. Costs one query per save.
 */
trait GuardsPublishedVersion
{
    public static function bootGuardsPublishedVersion(): void
    {
        $guard = function (self $record): void {
            ExamVersion::ensureAllDraft($record->versionsTouchedBySave());
        };

        static::saving($guard);
        static::deleting($guard);
    }

    /**
     * The versions this record is in before and after the change (they differ when it moves).
     */
    abstract protected function versionsTouchedBySave(): ExamVersionQueryBuilder;

    /**
     * @return list<int> the parent key now and, for a stored record, as loaded
     */
    protected function currentAndOriginalKeys(string $foreignKey): array
    {
        $keys = array_filter(
            [$this->getAttribute($foreignKey), $this->getRawOriginal($foreignKey)],
            is_numeric(...),
        );

        // Raw values may come back from the driver as numeric strings.
        return array_values(array_unique(array_map(intval(...), $keys)));
    }
}
