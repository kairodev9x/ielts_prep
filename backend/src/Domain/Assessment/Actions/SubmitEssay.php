<?php

declare(strict_types=1);

namespace Domain\Assessment\Actions;

use Carbon\CarbonImmutable;
use Domain\Assessment\Data\SubmitEssayData;
use Domain\Assessment\Events\EssaySubmitted;
use Domain\Assessment\Exceptions\InvalidEssay;
use Domain\Assessment\Jobs\GradeEssayJob;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Assessment\States\Submitted;
use Illuminate\Support\Facades\DB;

/**
 * Accepts an essay and queues its grading (SPEC US-40). A short essay is still graded:
 * the screen warns under 250 words, and the grader judges it as it is.
 */
final class SubmitEssay
{
    /**
     * @throws InvalidEssay
     */
    public function execute(SubmitEssayData $data): WritingSubmission
    {
        $prompt = trim($data->prompt);
        $essay = trim($data->essay);
        if ($prompt === '') {
            throw InvalidEssay::blankPrompt();
        }
        if ($essay === '') {
            throw InvalidEssay::blankEssay();
        }

        return DB::transaction(function () use ($data, $prompt, $essay): WritingSubmission {
            $submission = WritingSubmission::query()->create([
                'learner_id' => $data->learnerId,
                'state' => new Submitted,
                'prompt' => $prompt,
                'essay' => $essay,
                'word_count' => self::countWords($essay),
                'submitted_at' => CarbonImmutable::now(),
            ]);

            event(new EssaySubmitted(learnerId: $data->learnerId, submissionId: $submission->id));
            GradeEssayJob::dispatch($submission->id);

            return $submission;
        });
    }

    /** Words are runs of non-space characters, as the writing screen counts them. */
    public static function countWords(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY) ?: []);
    }
}
