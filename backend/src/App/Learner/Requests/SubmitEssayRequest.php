<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Assessment\Data\SubmitEssayData;
use Illuminate\Foundation\Http\FormRequest;

final class SubmitEssayRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:2000'],
            // A Task 2 essay is about 250–400 words; this leaves room for long ones.
            'essay' => ['required', 'string', 'max:20000'],
        ];
    }

    public function toData(int $learnerId): SubmitEssayData
    {
        return new SubmitEssayData(
            learnerId: $learnerId,
            prompt: $this->string('prompt')->toString(),
            essay: $this->string('essay')->toString(),
        );
    }
}
