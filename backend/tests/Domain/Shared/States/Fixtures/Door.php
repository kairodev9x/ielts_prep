<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\States\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * @property DoorState|null $state
 */
final class Door extends Model
{
    protected function casts(): array
    {
        return ['state' => DoorState::class];
    }
}
