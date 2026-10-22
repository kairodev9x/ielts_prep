<?php

declare(strict_types=1);

namespace Domain\Exam\Contracts\Data;

use Carbon\CarbonImmutable;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Spatie\LaravelData\Data;

/**
 * A published exam version as Practice sees it, answers included. Published versions
 * never change (ADR-0003), so the snapshot stays valid for every attempt on it.
 */
final class ExamVersionSnapshot extends Data
{
    /**
     * @param  list<SectionSnapshot>  $sections  in exam order
     */
    public function __construct(
        public readonly int $examId,
        public readonly int $examVersionId,
        public readonly int $versionNumber,
        public readonly string $title,
        public readonly Module $module,
        public readonly Skill $skill,
        public readonly CarbonImmutable $publishedAt,
        public readonly array $sections,
    ) {}
}
