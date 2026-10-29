<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Exam\Data\StartBlankExamDraftData;
use Domain\Shared\Enums\Module;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StartBlankExamRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'module' => ['required', Rule::enum(Module::class)],
        ];
    }

    public function toData(int $learnerId): StartBlankExamDraftData
    {
        return new StartBlankExamDraftData(
            learnerId: $learnerId,
            title: $this->string('title')->toString(),
            module: Module::from($this->string('module')->toString()),
        );
    }
}
