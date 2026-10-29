<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Learner\Resources\ImportStatus;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\ImportJobState;
use PHPUnit\Framework\TestCase;

final class ImportStatusTest extends TestCase
{
    public function test_every_import_state_has_an_api_status(): void
    {
        foreach (array_keys(ImportJobState::transitions()) as $state) {
            $importJob = new ImportJob;
            $instance = new $state;
            $this->assertInstanceOf(ImportJobState::class, $instance);
            $importJob->state = $instance;

            $this->assertSame($state::name(), ImportStatus::of($importJob)->value);
        }
    }
}
