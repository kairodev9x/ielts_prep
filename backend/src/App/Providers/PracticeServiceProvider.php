<?php

declare(strict_types=1);

namespace App\Providers;

use App\Learner\Policies\LearnerOwnsRecord;
use Domain\Practice\Models\Attempt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the Practice domain's attempts to the ownership policy.
 */
final class PracticeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Attempt::class, LearnerOwnsRecord::class);
    }
}
