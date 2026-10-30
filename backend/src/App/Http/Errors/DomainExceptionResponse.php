<?php

declare(strict_types=1);

namespace App\Http\Errors;

use Domain\Assessment\Exceptions\InvalidEssay;
use Domain\Exam\Contracts\Exceptions\InvalidExamDraft;
use Domain\Exam\Contracts\Exceptions\PublishedExamNotFound;
use Domain\Exam\Exceptions\ExamVersionNotPublishable;
use Domain\Exam\Exceptions\InvalidAnswerKey;
use Domain\Exam\Exceptions\InvalidExamTitle;
use Domain\Exam\Exceptions\TooManyQuestions;
use Domain\Import\Exceptions\InvalidImport;
use Domain\Practice\Exceptions\InvalidAttempt;
use Domain\Practice\Exceptions\QuestionNotInAttempt;
use Domain\Shared\Exceptions\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Renders a business-rule violation as
 * {"error": {"code": "exam_version_not_publishable", "message": "...", "details": {...}}}.
 * The request was understood but breaks a rule: 422 when the learner can fix the input,
 * 409 when the record's current state forbids it.
 */
final class DomainExceptionResponse
{
    /**
     * @var array<class-string<DomainException>, int>
     */
    private const array STATUS = [
        ExamVersionNotPublishable::class => 422,
        InvalidAnswerKey::class => 422,
        TooManyQuestions::class => 422,
        InvalidExamTitle::class => 422,
        InvalidExamDraft::class => 422,
        InvalidImport::class => 422,
        InvalidEssay::class => 422,
        InvalidAttempt::class => 422,
        QuestionNotInAttempt::class => 422,
        PublishedExamNotFound::class => 404,
    ];

    public static function from(DomainException $exception): JsonResponse
    {
        return new JsonResponse(
            [
                'error' => [
                    'code' => Str::snake(class_basename($exception)),
                    'message' => $exception->getMessage(),
                    // An object even when empty, so clients always get {} rather than [].
                    'details' => (object) $exception->details(),
                ],
            ],
            self::STATUS[$exception::class] ?? 409,
        );
    }
}
