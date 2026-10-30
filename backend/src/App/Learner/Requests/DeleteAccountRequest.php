<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** SPEC US-04 AC1–AC2: the current password confirms the deletion. */
final class DeleteAccountRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
