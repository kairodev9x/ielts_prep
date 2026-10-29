<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\AddQuestionGroupData;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class AddQuestionGroupRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'questionType' => ['required', Rule::enum(QuestionType::class)],
            'instruction' => ['required', 'string'],
            // Whether they fit next to the draft's other questions is checked by the action.
            'questionCount' => ['required', 'integer', 'min:1', 'max:'.ExamVersion::REQUIRED_QUESTION_COUNT],
        ];
    }

    public function toData(int $learnerId, Section $section): AddQuestionGroupData
    {
        return new AddQuestionGroupData(
            learnerId: $learnerId,
            sectionId: $section->id,
            questionType: QuestionType::from($this->string('questionType')->toString()),
            instruction: $this->string('instruction')->toString(),
            questionCount: $this->integer('questionCount'),
        );
    }
}
