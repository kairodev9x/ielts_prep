<?php

declare(strict_types=1);

namespace App\Learner\Resources;

use App\Http\Resources\ApiResource;
use App\Models\User;

final class LearnerResource extends ApiResource
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
    ) {}

    public static function fromModel(User $learner): self
    {
        return new self($learner->id, $learner->name, $learner->email);
    }
}
