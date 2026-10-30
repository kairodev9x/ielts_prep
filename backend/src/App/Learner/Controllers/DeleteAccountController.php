<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Actions\Account\DeleteAccount;
use App\Learner\Requests\DeleteAccountRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** SPEC US-04: deletes the account, then ends the session it was deleted from. */
final class DeleteAccountController
{
    public function __invoke(#[CurrentUser] User $learner, DeleteAccountRequest $request, DeleteAccount $action): Response
    {
        $action->execute($learner);

        // Not logout(): it saves a new remember token on the user, which would insert the
        // deleted row again. Only the SPA's stateful requests carry a session to end.
        Auth::guard('web')->forgetUser();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
