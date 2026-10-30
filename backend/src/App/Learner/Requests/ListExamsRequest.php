<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** S-20: `?archived=1` lists the archived exams instead (SPEC US-22 AC2). */
final class ListExamsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'archived' => ['sometimes', 'boolean'],
        ];
    }

    public function archived(): bool
    {
        return $this->boolean('archived');
    }
}
