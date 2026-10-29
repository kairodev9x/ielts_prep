<?php

declare(strict_types=1);

namespace Domain\Exam\Actions;

use Domain\Exam\Contracts\Data\ExamDraftData;
use Domain\Exam\Contracts\Data\SectionDraftData;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Exam\Data\StartBlankExamDraftData;
use Domain\Exam\Models\ExamVersion;
use Domain\Shared\Enums\Skill;

/**
 * SPEC US-13: a Reading exam the learner writes by hand. Created like an imported one,
 * as version 1 in Draft, with the three empty passages every Reading test has.
 */
final class StartBlankExamDraft
{
    public const int READING_PASSAGES = 3;

    public function __construct(private readonly CreateExamDraft $createDraft) {}

    /**
     * @throws InvalidExamDraft when the title is blank
     */
    public function execute(StartBlankExamDraftData $data): ExamVersion
    {
        $versionId = $this->createDraft->execute(new ExamDraftData(
            learnerId: $data->learnerId,
            title: $data->title,
            module: $data->module,
            skill: Skill::Reading,
            sections: array_fill(0, self::READING_PASSAGES, new SectionDraftData(title: null, passage: null, groups: [])),
        ));

        return ExamVersion::query()->ownedBy($data->learnerId)->findOrFail($versionId);
    }
}
