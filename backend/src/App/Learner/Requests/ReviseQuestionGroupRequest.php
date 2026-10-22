<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\ReviseQuestionGroupData;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class ReviseQuestionGroupRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'questionType' => ['required', Rule::enum(QuestionType::class)],
            'instruction' => ['required', 'string'],
            'options' => ['present', 'nullable', 'array', 'list'],
            'options.*.label' => ['required', 'string', 'max:20'],
            'options.*.text' => ['required', 'string'],
        ];
    }

    public function toData(int $learnerId, QuestionGroup $group): ReviseQuestionGroupData
    {
        return ReviseQuestionGroupData::from([...$this->validated(), 'learnerId' => $learnerId, 'questionGroupId' => $group->id]);
    }
}
