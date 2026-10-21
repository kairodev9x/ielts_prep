<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\States;

use Domain\Shared\States\InvalidStateTransition;
use Domain\Shared\States\UnknownState;
use PHPUnit\Framework\TestCase;
use Tests\Domain\Shared\States\Fixtures\Closed;
use Tests\Domain\Shared\States\Fixtures\DoorState;
use Tests\Domain\Shared\States\Fixtures\HalfOpen;
use Tests\Domain\Shared\States\Fixtures\Locked;
use Tests\Domain\Shared\States\Fixtures\Open;

final class StateTest extends TestCase
{
    public function test_name_is_the_snake_cased_class_name(): void
    {
        $this->assertSame('closed', Closed::name());
        $this->assertSame('half_open', HalfOpen::name());
    }

    public function test_resolves_a_stored_name_through_the_family(): void
    {
        $this->assertInstanceOf(HalfOpen::class, DoorState::fromName('half_open'));
    }

    public function test_rejects_an_unknown_name(): void
    {
        $this->expectException(UnknownState::class);

        DoorState::fromName('ajar');
    }

    public function test_resolving_through_a_state_only_accepts_that_state(): void
    {
        $this->assertInstanceOf(Open::class, Open::fromName('open'));

        $this->expectException(UnknownState::class);

        Open::fromName('closed');
    }

    public function test_allows_only_declared_transitions(): void
    {
        $closed = new Closed;

        $this->assertTrue($closed->canTransitionTo(Open::class));
        $this->assertTrue($closed->canTransitionTo(Locked::class));
        $this->assertFalse((new Open)->canTransitionTo(Locked::class));
        $this->assertFalse((new Locked)->canTransitionTo(Closed::class));
    }

    public function test_transition_returns_the_target_state(): void
    {
        $this->assertInstanceOf(Open::class, (new Closed)->transitionTo(Open::class));
    }

    public function test_invalid_transition_throws_with_both_state_names(): void
    {
        $this->expectException(InvalidStateTransition::class);
        $this->expectExceptionMessage('Cannot transition from [open] to [locked].');

        (new Open)->transitionTo(Locked::class);
    }

    public function test_cannot_leave_a_terminal_state(): void
    {
        $this->expectException(InvalidStateTransition::class);

        (new Locked)->transitionTo(Closed::class);
    }

    public function test_states_are_equal_when_they_are_the_same_state(): void
    {
        $this->assertTrue((new Open)->equals(new Open));
        $this->assertFalse((new Open)->equals(new Closed));
    }

    public function test_casts_to_its_name_as_string_and_json(): void
    {
        $this->assertSame('half_open', (string) new HalfOpen);
        $this->assertSame('{"state":"half_open"}', json_encode(['state' => new HalfOpen]));
    }
}
