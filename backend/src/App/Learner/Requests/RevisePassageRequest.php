<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\RevisePassageData;
use Domain\Exam\Models\Section;
use Illuminate\Foundation\Http\FormRequest;

final class RevisePassageRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['present', 'nullable', 'string', 'max:255'],
            'passage' => ['present', 'nullable', 'string'],
        ];
    }

    public function toData(int $learnerId, Section $section): RevisePassageData
    {
        return RevisePassageData::from([...$this->validated(), 'learnerId' => $learnerId, 'sectionId' => $section->id]);
    }
}
