<?php

declare(strict_types=1);

namespace Tests\Domain\Import\States;

use Domain\Import\States\Extracting;
use Domain\Import\States\Failed;
use Domain\Import\States\ImportJobState;
use Domain\Import\States\Succeeded;
use Domain\Import\States\Uploaded;
use Domain\Shared\States\InvalidStateTransition;
use Domain\Shared\States\State;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// GLOSSARY: Uploaded → Extracting → Succeeded | Failed; Failed → Extracting on retry.
final class ImportJobStateTest extends TestCase
{
    /**
     * @return iterable<string, array{ImportJobState, class-string<State>, bool}>
     */
    public static function transitions(): iterable
    {
        yield 'start extracting' => [new Uploaded, Extracting::class, true];
        yield 'succeed' => [new Extracting, Succeeded::class, true];
        yield 'fail' => [new Extracting, Failed::class, true];
        yield 'retry' => [new Failed, Extracting::class, true];

        yield 'succeed without extracting' => [new Uploaded, Succeeded::class, false];
        yield 'fail without extracting' => [new Uploaded, Failed::class, false];
        yield 'retry a success' => [new Succeeded, Extracting::class, false];
        yield 'fail a success' => [new Succeeded, Failed::class, false];
        yield 'succeed straight after failing' => [new Failed, Succeeded::class, false];
        yield 'extract twice' => [new Extracting, Extracting::class, false];
    }

    /**
     * @param  class-string<State>  $to
     */
    #[DataProvider('transitions')]
    public function test_allows_only_the_import_lifecycle(ImportJobState $from, string $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function test_refuses_an_invalid_transition(): void
    {
        $this->expectException(InvalidStateTransition::class);

        (new Succeeded)->transitionTo(Extracting::class);
    }

    public function test_reads_every_stored_name(): void
    {
        foreach (['uploaded' => Uploaded::class, 'extracting' => Extracting::class, 'succeeded' => Succeeded::class, 'failed' => Failed::class] as $name => $state) {
            $this->assertInstanceOf($state, ImportJobState::fromName($name));
        }
    }
}
