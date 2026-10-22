<?php

declare(strict_types=1);

namespace Domain\LearnerProfile\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LearnerProfile\LearnerProfileFactory;
use Domain\LearnerProfile\QueryBuilders\LearnerProfileQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Everything the app knows about one learner's skills (GLOSSARY: LearnerProfile).
 *
 * @property-read int $id
 * @property int $learner_id
 * @property-read CarbonImmutable|null $created_at
 * @property-read CarbonImmutable|null $updated_at
 * @property-read Collection<int, QuestionTypeMastery> $questionTypeMasteries
 */
#[Fillable(['learner_id'])]
#[UseEloquentBuilder(LearnerProfileQueryBuilder::class)]
final class LearnerProfile extends Model
{
    /** @use HasFactory<LearnerProfileFactory> */
    use HasFactory;

    protected static function newFactory(): LearnerProfileFactory
    {
        return LearnerProfileFactory::new();
    }

    /**
     * @return HasMany<QuestionTypeMastery, $this>
     */
    public function questionTypeMasteries(): HasMany
    {
        return $this->hasMany(QuestionTypeMastery::class, 'learner_id', 'learner_id');
    }
}
