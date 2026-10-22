<?php

declare(strict_types=1);

namespace Domain\Import\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Import\ImportJobFactory;
use Domain\Import\Data\AiUsage;
use Domain\Import\Enums\ImportFailure;
use Domain\Import\QueryBuilders\ImportJobQueryBuilder;
use Domain\Import\States\Extracting;
use Domain\Import\States\Failed;
use Domain\Import\States\ImportJobState;
use Domain\Import\States\Succeeded;
use Domain\Import\ValueObjects\Casts\PageRangeCast;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One upload of a PDF to extract into an exam draft (ADR-0002).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property string $title
 * @property Module $module
 * @property ImportJobState $state
 * @property PageRange $question_pages
 * @property PageRange|null $answer_pages
 * @property int|null $exam_version_id set once the draft exists (Exam domain id)
 * @property ImportFailure|null $failure_code
 * @property string|null $failure_reason
 * @property string|null $ai_model
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read SourceDocument|null $sourceDocument
 */
#[Fillable([
    'learner_id', 'title', 'module', 'state', 'question_pages', 'answer_pages',
    'exam_version_id', 'failure_code', 'failure_reason', 'ai_model', 'input_tokens', 'output_tokens',
])]
#[UseEloquentBuilder(ImportJobQueryBuilder::class)]
final class ImportJob extends Model
{
    /** @use HasFactory<ImportJobFactory> */
    use HasFactory;

    protected static function newFactory(): ImportJobFactory
    {
        return ImportJobFactory::new();
    }

    /**
     * @return HasOne<SourceDocument, $this>
     */
    public function sourceDocument(): HasOne
    {
        return $this->hasOne(SourceDocument::class);
    }

    /**
     * Uploaded → Extracting, or Failed → Extracting on retry. Clears the previous failure.
     */
    public function startExtraction(): void
    {
        $this->state = $this->state->transitionTo(Extracting::class);
        $this->failure_code = null;
        $this->failure_reason = null;
        $this->save();
    }

    /**
     * @param  int  $examVersionId  the draft created in the Exam domain
     */
    public function markAsSucceeded(int $examVersionId, AiUsage $usage): void
    {
        $this->state = $this->state->transitionTo(Succeeded::class);
        $this->exam_version_id = $examVersionId;
        $this->ai_model = $usage->model;
        $this->input_tokens = $usage->inputTokens;
        $this->output_tokens = $usage->outputTokens;
        $this->save();
    }

    public function markAsFailed(ImportFailure $failure, string $reason): void
    {
        $this->state = $this->state->transitionTo(Failed::class);
        $this->failure_code = $failure;
        $this->failure_reason = $reason;
        $this->save();
    }

    /**
     * Pages sent to the AI: question pages plus answer pages (ADR-0012).
     */
    public function selectedPageCount(): int
    {
        return $this->question_pages->pageCount() + ($this->answer_pages?->pageCount() ?? 0);
    }

    protected function casts(): array
    {
        return [
            'module' => Module::class,
            'state' => ImportJobState::class,
            'question_pages' => PageRangeCast::class.':question_page',
            'answer_pages' => PageRangeCast::class.':answer_page',
            'exam_version_id' => 'integer',
            'failure_code' => ImportFailure::class,
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }
}
