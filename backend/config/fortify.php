<?php

declare(strict_types=1);

use Laravel\Fortify\Features;

/*
 * Headless Fortify for the React SPA (ADR-0010).
 * MVP features: register, login, logout. Password reset, email verification,
 * profile/password updates, 2FA and passkeys come after the MVP.
 */
return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    // Only used for non-JSON redirects; the SPA always sends JSON.
    'home' => '/',

    // Routes live under /api so the Vite dev proxy forwards them: /api/login, /api/register, /api/logout.
    'prefix' => 'api',

    'domain' => null,

    // Session-based (cookie) auth for the SPA.
    'middleware' => ['web'],

    'limiters' => [
        'login' => 'login',
    ],

    'views' => false,

    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::updateProfileInformation(),
        Features::updatePasswords(),
    ],

];
