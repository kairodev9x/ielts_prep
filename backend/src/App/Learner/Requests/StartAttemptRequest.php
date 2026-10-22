<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Practice\Data\StartAttemptData;
use Domain\Practice\Enums\AttemptMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StartAttemptRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'examVersionId' => ['required', 'integer'],
            'mode' => ['required', Rule::enum(AttemptMode::class)],
            // Which section is checked by StartAttempt against the published version.
            'sectionId' => ['nullable', 'integer'],
        ];
    }

    public function toData(int $learnerId): StartAttemptData
    {
        return new StartAttemptData(
            learnerId: $learnerId,
            examVersionId: $this->integer('examVersionId'),
            mode: AttemptMode::from($this->string('mode')->toString()),
            sectionId: $this->filled('sectionId') ? $this->integer('sectionId') : null,
        );
    }
}
