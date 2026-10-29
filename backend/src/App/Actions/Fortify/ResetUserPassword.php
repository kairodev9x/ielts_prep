<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/**
 * Set a new password from a reset link (SPEC US-03 AC2); the token has already been
 * checked. The learner then logs in with it.
 */
final class ResetUserPassword implements ResetsUserPasswords
{
    /**
     * @param  User  $user
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset($user, array $input): void
    {
        /** @var array{password: string} $validated */
        $validated = Validator::make($input, [
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ])->validate();

        $user->forceFill(['password' => Hash::make($validated['password'])])->save();
    }
}
