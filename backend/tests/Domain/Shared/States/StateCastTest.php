<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\States;

use Domain\Shared\States\UnknownState;
use InvalidArgumentException;
use Tests\Domain\Shared\States\Fixtures\Closed;
use Tests\Domain\Shared\States\Fixtures\Door;
use Tests\Domain\Shared\States\Fixtures\Locked;
use Tests\Domain\Shared\States\Fixtures\Open;
use Tests\Domain\Shared\States\Fixtures\Shut;
use Tests\TestCase;

final class StateCastTest extends TestCase
{
    public function test_stores_a_state_as_its_name(): void
    {
        $door = new Door;
        $door->state = new Open;

        $this->assertSame('open', $door->getAttributes()['state']);
    }

    public function test_reads_a_stored_name_back_as_a_state(): void
    {
        $door = (new Door)->setRawAttributes(['state' => 'locked']);

        $this->assertInstanceOf(Locked::class, $door->state);
    }

    public function test_round_trips_through_a_transition(): void
    {
        $door = (new Door)->setRawAttributes(['state' => 'closed']);

        $this->assertInstanceOf(Closed::class, $door->state);
        $door->state = $door->state->transitionTo(Open::class);

        $this->assertSame('open', $door->getAttributes()['state']);
        $this->assertInstanceOf(Open::class, $door->state);
    }

    public function test_accepts_a_known_name_when_setting(): void
    {
        $door = new Door;
        $door->setAttribute('state', 'half_open');

        $this->assertSame('half_open', $door->getAttributes()['state']);
    }

    public function test_rejects_an_unknown_name_when_setting(): void
    {
        $this->expectException(UnknownState::class);

        (new Door)->setAttribute('state', 'ajar');
    }

    public function test_rejects_a_state_from_another_family(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Door)->setAttribute('state', new Shut);
    }

    public function test_keeps_null(): void
    {
        $door = (new Door)->setRawAttributes(['state' => null]);

        $this->assertNull($door->state);
    }
}
