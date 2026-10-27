<?php

declare(strict_types=1);

namespace App\Providers;

use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Writers\FlatModuleWriter;

/**
 * `php artisan typescript:transform` writes the API types for the SPA (ADR-0016):
 * every response in src/App/Learner/Resources and the domain enums they use.
 * Dev only; registered by AppServiceProvider when the package is installed.
 */
final class TypeScriptTransformerServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension)
            ->transformer(EnumTransformer::class)
            ->transformDirectories(app_path('Learner/Resources'), base_path('src/Domain/Shared/Enums'), base_path('src/Domain/Import/Enums'), base_path('src/Domain/Practice/Enums'), base_path('src/Domain/Assessment/Enums'))
            ->outputDirectory(base_path('../frontend/src/types/api'))
            ->writer(new FlatModuleWriter('generated.ts'))
            ->withoutManifest();
    }
}
