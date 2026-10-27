<?php

declare(strict_types=1);

namespace Support\Ai;

/**
 * Reading a decoded Messages API response: why it stopped, its text and its usage.
 * Adapters decide what a refusal or a cut-off means for their domain.
 */
final readonly class ClaudeResponse
{
    /**
     * @param  array<mixed>  $body
     */
    public function __construct(private array $body) {}

    public function stopReason(): ?string
    {
        $reason = $this->body['stop_reason'] ?? null;

        return is_string($reason) ? $reason : null;
    }

    /** Every text block joined: a structured answer may arrive in several blocks. */
    public function text(): string
    {
        $text = '';
        foreach (is_array($this->body['content'] ?? null) ? $this->body['content'] : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $text .= $block['text'];
            }
        }

        return $text;
    }

    /** The model that answered, which may differ from the one asked (fallbacks). */
    public function model(string $requested): string
    {
        return is_string($this->body['model'] ?? null) ? $this->body['model'] : $requested;
    }

    /** Input tokens including cached ones: what was really processed. */
    public function inputTokens(): int
    {
        return $this->usage('input_tokens') + $this->usage('cache_creation_input_tokens') + $this->usage('cache_read_input_tokens');
    }

    public function outputTokens(): int
    {
        return $this->usage('output_tokens');
    }

    private function usage(string $field): int
    {
        $usage = $this->body['usage'] ?? null;
        $value = is_array($usage) ? ($usage[$field] ?? null) : null;

        return is_int($value) ? $value : 0;
    }
}
