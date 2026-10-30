<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Models\Exam;
use Domain\Practice\Data\AttemptHistoryFilter;
use Domain\Practice\Enums\AttemptMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/** S-32 filters (SPEC US-34 AC3–AC4): an exam, a mode, a page. */
final class ListAttemptsRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'examId' => ['sometimes', 'integer'],
            'mode' => ['sometimes', Rule::enum(AttemptMode::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * Practice knows versions, not exams (ADR-0014): an exam filter becomes the ids of its
     * versions. Another learner's exam is not found (404), like any record of theirs.
     */
    public function toFilter(int $learnerId): AttemptHistoryFilter
    {
        return new AttemptHistoryFilter(
            learnerId: $learnerId,
            examVersionIds: $this->filled('examId')
                ? Exam::query()->ownedBy($learnerId)->findOrFail($this->integer('examId'))->versionIds()
                : null,
            mode: $this->filled('mode') ? AttemptMode::from($this->string('mode')->toString()) : null,
        );
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }
}
