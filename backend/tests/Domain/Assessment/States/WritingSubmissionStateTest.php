<?php

declare(strict_types=1);

namespace Tests\Domain\Assessment\States;

use Domain\Assessment\States\Failed;
use Domain\Assessment\States\Graded;
use Domain\Assessment\States\Grading;
use Domain\Assessment\States\Submitted;
use Domain\Assessment\States\WritingSubmissionState;
use Domain\Shared\States\State;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// GLOSSARY: Submitted → Grading → Graded | Failed; Failed → Grading to grade again.
final class WritingSubmissionStateTest extends TestCase
{
    /**
     * @return iterable<string, array{WritingSubmissionState, class-string<State>, bool}>
     */
    public static function transitions(): iterable
    {
        yield 'start grading' => [new Submitted, Grading::class, true];
        yield 'graded' => [new Grading, Graded::class, true];
        yield 'failed' => [new Grading, Failed::class, true];
        yield 'grade again' => [new Failed, Grading::class, true];

        yield 'graded without grading' => [new Submitted, Graded::class, false];
        yield 'regrade a graded essay' => [new Graded, Grading::class, false];
        yield 'fail a graded essay' => [new Graded, Failed::class, false];
        yield 'graded straight after failing' => [new Failed, Graded::class, false];
    }

    /**
     * @param  class-string<State>  $to
     */
    #[DataProvider('transitions')]
    public function test_allows_only_the_grading_lifecycle(WritingSubmissionState $from, string $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }
}
