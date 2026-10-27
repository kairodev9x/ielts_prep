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

    'grade' => [
        'model' => env('AI_GRADE_MODEL', 'claude-opus-5-5'),
        'effort' => env('AI_GRADE_EFFORT', 'medium'),
        'max_tokens' => (int) env('AI_GRADE_MAX_TOKENS', 16000),
        'prompt' => 'assessment/grade-task2.v1',
        // Below the GradeEssayJob timeout (300 s) so the job can record the failure itself.
        'timeout_seconds' => (int) env('AI_GRADE_TIMEOUT_SECONDS', 240),
    ],

    // Per learner and day, retries included (SPEC §8: AI calls cost money).
    'rate_limits' => [
        'imports_per_day' => (int) env('AI_IMPORTS_PER_DAY', 10),
        'gradings_per_day' => (int) env('AI_GRADINGS_PER_DAY', 20),
    ],

    // Anthropic's request limit for PDF input (32 MB, base64 included).
    'max_request_bytes' => 32 * 1024 * 1024,
];
