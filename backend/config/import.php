<?php

declare(strict_types=1);

// Import limits (ADR-0012). Change them here, never in code.
return [
    // Private disk: uploaded PDFs are never reachable by URL.
    'disk' => env('IMPORT_DISK', 'local'),
    'directory' => 'imports',

    'max_file_kilobytes' => 50 * 1024,

    // Question pages plus answer pages sent to the AI per import.
    'max_pages' => 40,

    'qpdf_binary' => env('QPDF_BINARY', 'qpdf'),
];
