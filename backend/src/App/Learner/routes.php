<?php

declare(strict_types=1);

use App\Http\RateLimits\AiRateLimits;
use App\Learner\Controllers\AddQuestionController;
use App\Learner\Controllers\AddQuestionGroupController;
use App\Learner\Controllers\ArchiveExamController;
use App\Learner\Controllers\CreateNewVersionController;
use App\Learner\Controllers\CurrentLearnerController;
use App\Learner\Controllers\DeleteAccountController;
use App\Learner\Controllers\DeleteImportController;
use App\Learner\Controllers\ListAttemptsController;
use App\Learner\Controllers\ListAttemptsInProgressController;
use App\Learner\Controllers\ListExamsController;
use App\Learner\Controllers\ListImportsController;
use App\Learner\Controllers\ListPracticeRecommendationsController;
use App\Learner\Controllers\ListReadingBandsController;
use App\Learner\Controllers\ListWritingBandsController;
use App\Learner\Controllers\ListWritingSubmissionsController;
use App\Learner\Controllers\PublishExamVersionController;
use App\Learner\Controllers\RemoveQuestionController;
use App\Learner\Controllers\RemoveQuestionGroupController;
use App\Learner\Controllers\RenameExamController;
use App\Learner\Controllers\RestoreExamController;
use App\Learner\Controllers\RetryGradingController;
use App\Learner\Controllers\RetryImportController;
use App\Learner\Controllers\RevisePassageController;
use App\Learner\Controllers\ReviseQuestionController;
use App\Learner\Controllers\ReviseQuestionGroupController;
use App\Learner\Controllers\SaveAnswerController;
use App\Learner\Controllers\ShowAttemptController;
use App\Learner\Controllers\ShowAttemptResultController;
use App\Learner\Controllers\ShowExamVersionController;
use App\Learner\Controllers\ShowImportController;
use App\Learner\Controllers\ShowMasteryController;
use App\Learner\Controllers\ShowWritingCriteriaController;
use App\Learner\Controllers\ShowWritingSubmissionController;
use App\Learner\Controllers\StartAttemptController;
use App\Learner\Controllers\StartBlankExamController;
use App\Learner\Controllers\StartImportController;
use App\Learner\Controllers\SubmitAttemptController;
use App\Learner\Controllers\SubmitEssayController;
use Illuminate\Support\Facades\Route;

// Loaded from routes/api.php: every route here is prefixed with /api.
// Login, register and logout are Fortify routes (config/fortify.php).

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', CurrentLearnerController::class);
    // Account deletion (SPEC US-04, ADR-0020); profile and password are Fortify routes.
    Route::delete('/user', DeleteAccountController::class);

    // PDF imports (SPEC US-10, US-11; deleting a failed one: US-11 AC5).
    Route::post('/imports', StartImportController::class)->middleware('throttle:'.AiRateLimits::IMPORT);
    Route::get('/imports', ListImportsController::class);
    Route::get('/imports/{importJob}', ShowImportController::class)->can('view', 'importJob');
    Route::delete('/imports/{importJob}', DeleteImportController::class)->can('update', 'importJob');
    Route::post('/imports/{importJob}/retry', RetryImportController::class)->can('update', 'importJob')->middleware('throttle:'.AiRateLimits::IMPORT);

    // Taking a Reading test (SPEC US-30–US-32).
    Route::post('/attempts', StartAttemptController::class);
    // Attempt history (SPEC US-34): scored attempts, ?examId=&mode=&page=.
    Route::get('/attempts', ListAttemptsController::class);
    // Before /attempts/{attempt}, so "in-progress" is not read as an attempt id.
    Route::get('/attempts/in-progress', ListAttemptsInProgressController::class);
    Route::get('/attempts/{attempt}', ShowAttemptController::class)->can('view', 'attempt');
    Route::put('/attempts/{attempt}/answers/{questionId}', SaveAnswerController::class)->whereNumber('questionId')->can('update', 'attempt');
    Route::post('/attempts/{attempt}/submit', SubmitAttemptController::class)->can('update', 'attempt');
    Route::get('/attempts/{attempt}/result', ShowAttemptResultController::class)->can('view', 'attempt');

    // Writing Task 2 (SPEC US-40–US-42).
    Route::post('/writing-submissions', SubmitEssayController::class)->middleware('throttle:'.AiRateLimits::GRADING);
    Route::get('/writing-submissions', ListWritingSubmissionsController::class);
    Route::get('/writing-submissions/{writingSubmission}', ShowWritingSubmissionController::class)->can('view', 'writingSubmission');
    Route::post('/writing-submissions/{writingSubmission}/retry', RetryGradingController::class)->can('update', 'writingSubmission')->middleware('throttle:'.AiRateLimits::GRADING);

    // Statistics (SPEC US-50).
    Route::get('/stats/mastery', ShowMasteryController::class);
    Route::get('/stats/reading-bands', ListReadingBandsController::class);
    Route::get('/stats/writing-criteria', ShowWritingCriteriaController::class);
    Route::get('/stats/writing-bands', ListWritingBandsController::class);

    // Practice recommendations by weakness (SPEC US-51).
    Route::get('/recommendations', ListPracticeRecommendationsController::class);

    // Exam library and draft review (SPEC US-12, US-20); ?archived=1 lists archived exams (US-22). Another learner's record answers 404.
    Route::get('/exams', ListExamsController::class);
    Route::post('/exams', StartBlankExamController::class);
    // Library management (SPEC US-21, US-22): the exam, not a version.
    Route::put('/exams/{exam}', RenameExamController::class)->can('update', 'exam');
    Route::post('/exams/{exam}/archive', ArchiveExamController::class)->can('update', 'exam');
    Route::post('/exams/{exam}/restore', RestoreExamController::class)->can('update', 'exam');
    Route::get('/exam-versions/{examVersion}', ShowExamVersionController::class)->can('view', 'examVersion');
    Route::post('/exam-versions/{examVersion}/publish', PublishExamVersionController::class)->can('update', 'examVersion');
    Route::post('/exam-versions/{examVersion}/new-version', CreateNewVersionController::class)->can('update', 'examVersion');
    Route::put('/sections/{section}', RevisePassageController::class)->can('update', 'section');
    Route::put('/question-groups/{questionGroup}', ReviseQuestionGroupController::class)->can('update', 'questionGroup');
    Route::put('/questions/{question}', ReviseQuestionController::class)->can('update', 'question');
    // Draft structure (SPEC US-12 AC7): each answers with the renumbered draft.
    Route::post('/sections/{section}/question-groups', AddQuestionGroupController::class)->can('update', 'section');
    Route::delete('/question-groups/{questionGroup}', RemoveQuestionGroupController::class)->can('update', 'questionGroup');
    Route::post('/question-groups/{questionGroup}/questions', AddQuestionController::class)->can('update', 'questionGroup');
    Route::delete('/questions/{question}', RemoveQuestionController::class)->can('update', 'question');
});
