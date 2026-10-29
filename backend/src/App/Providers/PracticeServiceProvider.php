<?php

declare(strict_types=1);

namespace App\Providers;

use App\Learner\Policies\LearnerOwnsRecord;
use Domain\Practice\Models\Attempt;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LogicException;

/**
 * Wires the Practice domain's attempts to the ownership policy, and gives its actions
 * the locks of the default cache store.
 */
final class PracticeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LockProvider::class, function (): LockProvider {
            $store = Cache::store()->getStore();

            return $store instanceof LockProvider
                ? $store
                : throw new LogicException('The default cache store ['.$store::class.'] cannot hand out locks.');
        });
    }

    public function boot(): void
    {
        Gate::policy(Attempt::class, LearnerOwnsRecord::class);
    }
}
