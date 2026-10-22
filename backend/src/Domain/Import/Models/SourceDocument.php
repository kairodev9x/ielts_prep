<?php

declare(strict_types=1);

namespace Domain\Import\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Import\SourceDocumentFactory;
use Domain\Import\QueryBuilders\SourceDocumentQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The uploaded PDF as stored on a private disk.
 *
 * @property-read int $id
 * @property int $import_job_id
 * @property int $learner_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property int $size_bytes
 * @property int $page_count
 * @property string $sha256
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read ImportJob $importJob
 */
#[Fillable(['import_job_id', 'learner_id', 'disk', 'path', 'original_name', 'size_bytes', 'page_count', 'sha256'])]
#[UseEloquentBuilder(SourceDocumentQueryBuilder::class)]
final class SourceDocument extends Model
{
    /** @use HasFactory<SourceDocumentFactory> */
    use HasFactory;

    protected static function newFactory(): SourceDocumentFactory
    {
        return SourceDocumentFactory::new();
    }

    /**
     * @return BelongsTo<ImportJob, $this>
     */
    public function importJob(): BelongsTo
    {
        return $this->belongsTo(ImportJob::class);
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'page_count' => 'integer',
        ];
    }
}
