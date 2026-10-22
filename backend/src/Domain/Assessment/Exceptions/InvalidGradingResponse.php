<?php

declare(strict_types=1);

namespace Domain\Assessment\Exceptions;

use Domain\Shared\Exceptions\DomainException;

/**
 * The AI answered, but not with a valid grading (ADR-0008). Grading fails with this reason.
 */
final class InvalidGradingResponse extends DomainException
{
    /**
     * @param  list<string>  $errors
     */
    private function __construct(string $message, public readonly array $errors)
    {
        parent::__construct($message);
    }

    /**
     * @param  list<string>  $errors
     */
    public static function because(array $errors): self
    {
        $shown = array_slice($errors, 0, 5);
        $more = count($errors) - count($shown);

        return new self(
            'The AI response is not a valid grading: '.implode(' ', $shown).($more > 0 ? " (+{$more} more)" : ''),
            $errors,
        );
    }

    public static function notJson(string $reason): self
    {
        return new self("The AI response is not valid JSON: {$reason}", [$reason]);
    }

    /**
     * @return array{errors: list<string>}
     */
    public function details(): array
    {
        return ['errors' => $this->errors];
    }
}
