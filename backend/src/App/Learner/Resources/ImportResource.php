<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use Carbon\CarbonImmutable;
use Domain\Import\Enums\ImportFailure;
use Domain\Import\Models\ImportJob;
use Domain\Shared\Enums\Module;
use LogicException;

/**
 * One import for the import list (S-11). The SPA turns `failureCode` into a message;
 * the technical failure reason stays on the server.
 */
final class ImportResource extends ApiResource
{
    /**
     * @param  int|null  $examVersionId  the draft to review, once the extraction succeeded
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly Module $module,
        public readonly ImportStatus $status,
        public readonly ?string $fileName,
        public readonly PageRangeResource $questionPages,
        public readonly ?PageRangeResource $answerPages,
        public readonly ?ImportFailure $failureCode,
        public readonly ?int $examVersionId,
        public readonly ?int $inputTokens,
        public readonly ?int $outputTokens,
        public readonly CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(ImportJob $importJob): self
    {
        $importJob->loadMissing('sourceDocument');

        return new self(
            id: $importJob->id,
            title: $importJob->title,
            module: $importJob->module,
            status: ImportStatus::of($importJob),
            fileName: $importJob->sourceDocument?->original_name,
            questionPages: new PageRangeResource($importJob->question_pages->from, $importJob->question_pages->to),
            answerPages: PageRangeResource::fromValueObject($importJob->answer_pages),
            failureCode: $importJob->failure_code,
            examVersionId: $importJob->exam_version_id,
            inputTokens: $importJob->input_tokens,
            outputTokens: $importJob->output_tokens,
            createdAt: $importJob->created_at ?? throw new LogicException('An import is only shown once it is saved.'),
        );
    }
}
