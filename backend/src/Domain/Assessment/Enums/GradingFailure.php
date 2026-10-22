<?php

declare(strict_types=1);

namespace Domain\Assessment\Enums;

/**
 * Why grading failed. The SPA turns the code into a message (SPEC US-40 AC4);
 * `failure_reason` keeps the technical detail.
 */
enum GradingFailure: string
{
    /** The AI did not return a valid grading. Grading again may help. */
    case InvalidAiResponse = 'invalid_ai_response';

    /** The AI service refused the request, or could not be reached after every retry. */
    case GradingError = 'grading_error';
}
