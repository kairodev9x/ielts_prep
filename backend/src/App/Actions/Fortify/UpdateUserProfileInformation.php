<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

/**
 * Account details (SPEC US-02): name and an email no other account uses. Fortify has
 * already lowercased the email, as on registration.
 */
final class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  User  $user
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update($user, array $input): void
    {
        /** @var array{name: string, email: string} $validated */
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ])->validate();

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ])->save();
    }
}
