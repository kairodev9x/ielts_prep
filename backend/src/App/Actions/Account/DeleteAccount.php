<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Domain\Assessment\Actions\EraseWritingSubmissionsOf;
use Domain\Exam\Actions\EraseExamsOf;
use Domain\Import\Actions\EraseImportsOf;
use Domain\LearnerProfile\Actions\EraseLearnerProfileOf;
use Domain\Practice\Actions\EraseAttemptsOf;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an account and everything its learner owns (SPEC US-04, ADR-0020). Each domain
 * erases its own records; one transaction holds them all, so a failure keeps everything.
 * Domains hold no foreign keys to each other, so their order does not matter; the user
 * row goes last because every learner table references it.
 */
final class DeleteAccount
{
    public function __construct(
        private readonly EraseImportsOf $imports,
        private readonly EraseExamsOf $exams,
        private readonly EraseAttemptsOf $attempts,
        private readonly EraseWritingSubmissionsOf $writingSubmissions,
        private readonly EraseLearnerProfileOf $profile,
    ) {}

    public function execute(User $learner): void
    {
        DB::transaction(function () use ($learner): void {
            $this->imports->execute($learner->id);
            $this->exams->execute($learner->id);
            $this->attempts->execute($learner->id);
            $this->writingSubmissions->execute($learner->id);
            $this->profile->execute($learner->id);

            DB::table('sessions')->where('user_id', $learner->id)->delete();
            DB::table('password_reset_tokens')->where('email', $learner->email)->delete();
            $learner->delete();
        });
    }
}
