<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\States;

use Domain\Practice\States\AttemptState;
use Domain\Practice\States\InProgress;
use Domain\Practice\States\Scored;
use Domain\Practice\States\Submitted;
use Domain\Shared\States\InvalidStateTransition;
use Domain\Shared\States\State;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// GLOSSARY: InProgress → Submitted → Scored.
final class AttemptStateTest extends TestCase
{
    /**
     * @return iterable<string, array{AttemptState, class-string<State>, bool}>
     */
    public static function transitions(): iterable
    {
        yield 'submit' => [new InProgress, Submitted::class, true];
        yield 'score' => [new Submitted, Scored::class, true];

        yield 'score without submitting' => [new InProgress, Scored::class, false];
        yield 'reopen a submitted attempt' => [new Submitted, InProgress::class, false];
        yield 'reopen a scored attempt' => [new Scored, InProgress::class, false];
        yield 'submit twice' => [new Submitted, Submitted::class, false];
        yield 'score twice' => [new Scored, Scored::class, false];
    }

    /**
     * @param  class-string<State>  $to
     */
    #[DataProvider('transitions')]
    public function test_allows_only_the_attempt_lifecycle(AttemptState $from, string $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function test_refuses_an_invalid_transition(): void
    {
        $this->expectException(InvalidStateTransition::class);

        (new Scored)->transitionTo(InProgress::class);
    }

    public function test_reads_every_stored_name(): void
    {
        foreach (['in_progress' => InProgress::class, 'submitted' => Submitted::class, 'scored' => Scored::class] as $name => $state) {
            $this->assertInstanceOf($state, AttemptState::fromName($name));
        }
    }
}
