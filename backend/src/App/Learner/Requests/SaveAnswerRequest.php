<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Practice\Data\SaveAnswerData;
use Domain\Practice\Models\Attempt;
use Illuminate\Foundation\Http\FormRequest;

final class SaveAnswerRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Null or blank clears the answer.
            'answer' => ['present', 'nullable', 'string', 'max:255'],
        ];
    }

    public function toData(int $learnerId, Attempt $attempt, int $questionId): SaveAnswerData
    {
        $answer = $this->input('answer');

        return new SaveAnswerData(
            learnerId: $learnerId,
            attemptId: $attempt->id,
            questionId: $questionId,
            answer: is_string($answer) ? $answer : null,
        );
    }
}
