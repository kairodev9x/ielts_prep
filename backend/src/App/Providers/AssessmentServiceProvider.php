<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\Assessment\Grading\EssayGrader;
use Illuminate\Support\ServiceProvider;
use Support\Ai\MockEssayGrader;

/**
 * Wires the Assessment domain's grader to its adapter in Support.
 */
final class AssessmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ADR-0008: the Claude grader arrives in M5-04; until then, and in tests, the mock.
        $this->app->bind(EssayGrader::class, fn (): EssayGrader => new MockEssayGrader(resource_path('fixtures/ai/grade-task2.json')));
    }
}
