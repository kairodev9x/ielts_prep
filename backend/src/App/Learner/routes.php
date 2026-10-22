<?php

declare(strict_types=1);

use App\Learner\Controllers\CreateNewVersionController;
use App\Learner\Controllers\CurrentLearnerController;
use App\Learner\Controllers\ListExamsController;
use App\Learner\Controllers\PublishExamVersionController;
use App\Learner\Controllers\RevisePassageController;
use App\Learner\Controllers\ReviseQuestionController;
use App\Learner\Controllers\ReviseQuestionGroupController;
use App\Learner\Controllers\ShowExamVersionController;
use Illuminate\Support\Facades\Route;

// Loaded from routes/api.php: every route here is prefixed with /api.
// Login, register and logout are Fortify routes (config/fortify.php).

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', CurrentLearnerController::class);

    // Exam library and draft review (SPEC US-12, US-20). Another learner's record answers 403.
    Route::get('/exams', ListExamsController::class);
    Route::get('/exam-versions/{examVersion}', ShowExamVersionController::class)->can('view', 'examVersion');
    Route::post('/exam-versions/{examVersion}/publish', PublishExamVersionController::class)->can('update', 'examVersion');
    Route::post('/exam-versions/{examVersion}/new-version', CreateNewVersionController::class)->can('update', 'examVersion');
    Route::put('/sections/{section}', RevisePassageController::class)->can('update', 'section');
    Route::put('/question-groups/{questionGroup}', ReviseQuestionGroupController::class)->can('update', 'questionGroup');
    Route::put('/questions/{question}', ReviseQuestionController::class)->can('update', 'question');
});
