<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\BoolConfig;
use Deptrac\Deptrac\Contract\Config\Collector\DirectoryConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/*
 * Domain boundaries (docs/ARCHITECTURE.md §5, ADR-0014).
 *
 * Each domain is split into two layers:
 *   <Domain>        internal code
 *   <Domain>Public  Contracts/ and Events/ — the only part other domains may use
 *
 * Anything not listed in a layer's ruleset is a violation. Fix the code, not this file;
 * changing the rules needs an ADR.
 */
return static function (DeptracConfig $config): void {
    $domains = ['Import', 'Exam', 'Practice', 'Assessment', 'LearnerProfile'];
    $public = '(Contracts|Events)';

    $shared = Layer::withName('Shared')->collectors(
        DirectoryConfig::create('src/Domain/Shared/.*'),
    );
    $support = Layer::withName('Support')->collectors(
        DirectoryConfig::create('src/Support/.*'),
    );
    $app = Layer::withName('App')->collectors(
        DirectoryConfig::create('src/App/.*'),
    );

    /** @var array<string, Layer> $internal */
    $internal = [];
    /** @var array<string, Layer> $publicApi */
    $publicApi = [];

    foreach ($domains as $domain) {
        $publicApi[$domain] = Layer::withName("{$domain}Public")->collectors(
            DirectoryConfig::create("src/Domain/{$domain}/{$public}/.*"),
        );
        $internal[$domain] = Layer::withName($domain)->collectors(
            BoolConfig::create(
                must: [DirectoryConfig::create("src/Domain/{$domain}/.*")],
                mustNot: [DirectoryConfig::create("src/Domain/{$domain}/{$public}/.*")],
            ),
        );
    }

    // A domain's public API may only expose Shared types.
    $publicRulesets = array_map(
        static fn (Layer $layer): Ruleset => Ruleset::forLayer($layer)->accesses($shared),
        array_values($publicApi),
    );

    $config
        ->paths('./src')
        ->cacheFile('storage/framework/cache/deptrac.cache')
        ->layers($shared, $support, $app, ...array_values($internal), ...array_values($publicApi))
        ->rulesets(...$publicRulesets)
        ->rulesets(
            Ruleset::forLayer($shared),
            Ruleset::forLayer($internal['Exam'])->accesses($shared, $publicApi['Exam']),
            Ruleset::forLayer($internal['Import'])->accesses($shared, $publicApi['Import'], $publicApi['Exam']),
            Ruleset::forLayer($internal['Practice'])->accesses($shared, $publicApi['Practice'], $publicApi['Exam']),
            Ruleset::forLayer($internal['Assessment'])->accesses($shared, $publicApi['Assessment']),
            Ruleset::forLayer($internal['LearnerProfile'])->accesses(
                $shared,
                $publicApi['LearnerProfile'],
                $publicApi['Practice'],
                $publicApi['Assessment'],
                // Passages to recommend for practice (ADR-0018).
                $publicApi['Exam'],
            ),

            // Adapters implement interfaces owned by the domains that use AI (ADR-0008).
            Ruleset::forLayer($support)->accesses(
                $shared,
                $internal['Import'],
                $publicApi['Import'],
                $internal['Assessment'],
                $publicApi['Assessment'],
            ),

            // HTTP and wiring: may use everything, nothing may use it.
            Ruleset::forLayer($app)->accesses(
                $shared,
                $support,
                ...array_values($internal),
                ...array_values($publicApi),
            ),
        );
};
