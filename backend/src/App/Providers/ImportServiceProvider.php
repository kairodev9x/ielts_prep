<?php

declare(strict_types=1);

namespace App\Providers;

use App\Learner\Policies\LearnerOwnsRecord;
use Domain\Import\Data\ImportSettings;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Import\Models\ImportJob;
use Domain\Import\Pdf\PdfPages;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Support\Ai\ClaudeClient;
use Support\Ai\ClaudeExamExtractor;
use Support\Ai\MockExamExtractor;
use Support\Pdf\QpdfPdfPages;

/**
 * Wires the Import domain's interfaces to their adapters in Support, and its imports
 * to the ownership policy.
 */
final class ImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Read on each resolve, so a changed config (tests) is picked up.
        $this->app->bind(ImportSettings::class, fn (): ImportSettings => new ImportSettings(
            disk: Config::string('import.disk'),
            directory: Config::string('import.directory'),
            maxFileBytes: Config::integer('import.max_file_kilobytes') * 1024,
            maxPages: Config::integer('import.max_pages'),
        ));
        $this->app->bind(PdfPages::class, fn (): QpdfPdfPages => new QpdfPdfPages(Config::string('import.qpdf_binary')));

        // ADR-0008: tests, and any environment without an API key, use the mock.
        $this->app->bind(ExamExtractor::class, function (): ExamExtractor {
            $apiKey = Config::get('ai.api_key');

            if ($this->app->environment('testing') || ! is_string($apiKey) || $apiKey === '') {
                return new MockExamExtractor(resource_path('fixtures/ai/extract-reading.json'));
            }

            return new ClaudeExamExtractor(
                client: new ClaudeClient(
                    apiKey: $apiKey,
                    baseUrl: Config::string('ai.base_url'),
                    version: Config::string('ai.version'),
                    timeoutSeconds: Config::integer('ai.timeout_seconds'),
                ),
                model: Config::string('ai.extract.model'),
                effort: Config::string('ai.extract.effort'),
                maxTokens: Config::integer('ai.extract.max_tokens'),
                prompt: Config::string('ai.extract.prompt'),
                fallbacks: Config::boolean('ai.fallbacks'),
                maxRequestBytes: Config::integer('ai.max_request_bytes'),
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(ImportJob::class, LearnerOwnsRecord::class);
    }
}
