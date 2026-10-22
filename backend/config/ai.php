<?php

declare(strict_types=1);

// Claude API (ADR-0008). Without ANTHROPIC_API_KEY the app uses the mock adapters.
return [
    'api_key' => env('ANTHROPIC_API_KEY'),
    'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
    'version' => '2023-06-01',

    // Below the ExtractExamJob timeout (600 s) so the job can record the failure itself.
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 540),

    // On a safety-classifier refusal, the API retries the request on another model.
    'fallbacks' => (bool) env('AI_FALLBACKS', true),

    'extract' => [
        'model' => env('AI_EXTRACT_MODEL', 'claude-opus-5-5'),
        'effort' => env('AI_EXTRACT_EFFORT', 'medium'),
        'max_tokens' => (int) env('AI_EXTRACT_MAX_TOKENS', 32000),
        'prompt' => 'import/extract-reading.v1',
    ],

    // Anthropic's request limit for PDF input (32 MB, base64 included).
    'max_request_bytes' => 32 * 1024 * 1024,
];
