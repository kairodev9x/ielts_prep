<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registration (SPEC US-01): name, unique email, password of at least 8 characters, confirmed.
 * Fortify throttles only login, so registration is throttled here: every attempt from an
 * IP address counts, rejected ones included, against a limit per hour.
 */
final class CreateNewUser implements CreatesNewUsers
{
    public const int ATTEMPTS_PER_HOUR = 10;

    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     * @throws ThrottleRequestsException
     */
    public function create(array $input): User
    {
        $this->throttle();

        /** @var array{name: string, email: string, password: string} $validated */
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ])->validate();

        return User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
    }

    private function throttle(): void
    {
        $key = 'register:'.Request::ip();
        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS_PER_HOUR)) {
            throw new ThrottleRequestsException('Too Many Attempts.', headers: ['Retry-After' => RateLimiter::availableIn($key)]);
        }

        RateLimiter::hit($key, 3600);
    }
}
