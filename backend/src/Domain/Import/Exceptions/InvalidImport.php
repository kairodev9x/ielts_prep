<?php

declare(strict_types=1);

namespace Domain\Import\Exceptions;

use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Exceptions\DomainException;

/**
 * An upload that breaks the import rules (ADR-0012, SPEC US-10).
 */
final class InvalidImport extends DomainException
{
    /**
     * @param  array<string, mixed>  $details
     */
    private function __construct(string $message, private readonly array $details = [])
    {
        parent::__construct($message);
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return $this->details;
    }

    public static function blankTitle(): self
    {
        return new self('An import needs a title.');
    }

    public static function fileTooLarge(int $sizeBytes, int $maxBytes): self
    {
        return new self(
            "The file is {$sizeBytes} bytes; the limit is {$maxBytes}.",
            ['sizeBytes' => $sizeBytes, 'maxBytes' => $maxBytes],
        );
    }

    public static function unreadablePdf(string $reason): self
    {
        return new self("The file is not a readable PDF: {$reason}");
    }

    public static function tooManyPages(int $selected, int $max): self
    {
        return new self(
            "{$selected} pages are selected; at most {$max} can be imported at once.",
            ['selectedPages' => $selected, 'maxPages' => $max],
        );
    }

    public static function pagesOutsideDocument(PageRange $range, int $pageCount): self
    {
        return new self(
            "Pages {$range} are outside the document, which has {$pageCount} pages.",
            ['pageCount' => $pageCount],
        );
    }

    public static function overlappingPages(): self
    {
        return new self('The answer pages overlap the question pages.');
    }
}
