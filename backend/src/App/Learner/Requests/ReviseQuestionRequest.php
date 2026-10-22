<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\ReviseQuestionData;
use Domain\Exam\Models\Question;
use Illuminate\Foundation\Http\FormRequest;

final class ReviseQuestionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['present', 'nullable', 'string'],
            'options' => ['present', 'nullable', 'array', 'list'],
            'options.*.label' => ['required', 'string', 'max:20'],
            'options.*.text' => ['required', 'string'],
            // Empty clears the answer; each answer's length is checked against the word limit.
            'acceptedAnswers' => ['present', 'array', 'list'],
            'acceptedAnswers.*' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(int $learnerId, Question $question): ReviseQuestionData
    {
        return ReviseQuestionData::from([...$this->validated(), 'learnerId' => $learnerId, 'questionId' => $question->id]);
    }
}
