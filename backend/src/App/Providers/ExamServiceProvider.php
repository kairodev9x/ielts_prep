<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\Exam\Actions\CreateExamDraft;
use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Exam\Readers\EloquentPublishedExamReader;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the Exam domain's Contracts to the Actions that implement them (ADR-0014).
 */
final class ExamServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CreatesExamDraft::class => CreateExamDraft::class,
        PublishedExamReader::class => EloquentPublishedExamReader::class,
    ];
}
