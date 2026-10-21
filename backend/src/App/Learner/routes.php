<?php

declare(strict_types=1);

use App\Learner\Controllers\CurrentLearnerController;
use Illuminate\Support\Facades\Route;

// Loaded from routes/api.php: every route here is prefixed with /api.
// Login, register and logout are Fortify routes (config/fortify.php).

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', CurrentLearnerController::class);
});
