<?php

declare(strict_types=1);

namespace Domain\Import\Enums;

/**
 * Why an extraction failed. The SPA turns the code into a message the learner understands
 * (SPEC US-11 AC3); `failure_reason` keeps the technical detail.
 */
enum ImportFailure: string
{
    /** The AI did not return a valid exam. Retrying may help. */
    case InvalidAiResponse = 'invalid_ai_response';

    /** The exam read from the PDF could not be stored as a draft (e.g. an answer too long). */
    case InvalidDraft = 'invalid_draft';

    /** The PDF could not be read or cut. */
    case UnreadablePdf = 'unreadable_pdf';

    /** The AI service refused the request, or could not be reached after every retry. */
    case ExtractionError = 'extraction_error';
}
