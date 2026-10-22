<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\LearnerProfile\Listeners\UpdateMasteryOnAttemptScored;
use Domain\LearnerProfile\Mastery\MasteryCalculator;
use Domain\LearnerProfile\Mastery\RecentAccuracyCalculator;
use Domain\Practice\Events\AttemptScored;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * LearnerProfile listens to the domains it learns from (ADR-0011); nothing calls into it.
 */
final class LearnerProfileServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        MasteryCalculator::class => RecentAccuracyCalculator::class,
    ];

    public function boot(): void
    {
        Event::listen(AttemptScored::class, UpdateMasteryOnAttemptScored::class);
    }
}
