<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\RenameExamData;
use Domain\Exam\Models\Exam;
use Illuminate\Foundation\Http\FormRequest;

final class RenameExamRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(int $learnerId, Exam $exam): RenameExamData
    {
        return new RenameExamData(
            learnerId: $learnerId,
            examId: $exam->id,
            title: $this->string('title')->toString(),
        );
    }
}
