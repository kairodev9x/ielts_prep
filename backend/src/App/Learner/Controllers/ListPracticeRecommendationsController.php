<?php

declare(strict_types=1);

namespace App\Learner\Controllers;

use App\Learner\Resources\PracticeRecommendationResource;
use App\Models\User;
use Domain\LearnerProfile\Readers\PracticeRecommendationReader;
use Illuminate\Container\Attributes\CurrentUser;
use Spatie\LaravelData\DataCollection;

final class ListPracticeRecommendationsController
{
    /**
     * @return DataCollection<int, PracticeRecommendationResource>
     */
    public function __invoke(#[CurrentUser] User $learner, PracticeRecommendationReader $reader): DataCollection
    {
        return PracticeRecommendationResource::collect($reader->read($learner->id), DataCollection::class)->wrap('data');
    }
}
