<?php

declare(strict_types=1);

namespace App\Providers;

use App\Learner\Policies\LearnerOwnsRecord;
use Domain\Exam\Actions\CreateExamDraft;
use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Contracts\PublishedExamReader;
use Domain\Exam\Contracts\PublishedPassageCatalog;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\Readers\EloquentPublishedExamReader;
use Domain\Exam\Readers\EloquentPublishedPassageCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the Exam domain's Contracts to their implementations (ADR-0014) and its models
 * to the ownership policy.
 */
final class ExamServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CreatesExamDraft::class => CreateExamDraft::class,
        PublishedExamReader::class => EloquentPublishedExamReader::class,
        PublishedPassageCatalog::class => EloquentPublishedPassageCatalog::class,
    ];

    public function boot(): void
    {
        foreach ([Exam::class, ExamVersion::class, Section::class, QuestionGroup::class, Question::class] as $model) {
            Gate::policy($model, LearnerOwnsRecord::class);
        }
    }
}
