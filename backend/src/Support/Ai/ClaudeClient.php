<?php

declare(strict_types=1);

namespace Support\Ai;

use Domain\Import\Exceptions\AiRequestRejected;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Minimal client for the Claude Messages API over the Http facade (ADR-0008, no SDK).
 * Temporary failures throw AiUnavailable (the queue retries); requests the API will never
 * accept throw AiRequestRejected.
 */
final readonly class ClaudeClient
{
    /** Rate limited, server error, overloaded: worth retrying later. */
    private const array RETRYABLE_STATUSES = [408, 409, 429, 500, 502, 503, 504, 529];

    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $version,
        private int $timeoutSeconds,
    ) {}

    /**
     * @param  array<string, mixed>  $body  a Messages API request
     * @param  list<string>  $betas
     * @return array<mixed> the decoded response
     *
     * @throws AiUnavailable
     * @throws AiRequestRejected
     */
    public function createMessage(array $body, array $betas = []): array
    {
        $headers = [
            'x-api-key' => $this->apiKey,
            'anthropic-version' => $this->version,
        ];
        if ($betas !== []) {
            $headers['anthropic-beta'] = implode(',', $betas);
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders($headers)
                ->acceptJson()
                ->timeout($this->timeoutSeconds)
                ->post('/v1/messages', $body);
        } catch (ConnectionException $exception) {
            throw AiUnavailable::because($exception->getMessage(), $exception);
        }

        if ($response->successful()) {
            $decoded = $response->json();

            return is_array($decoded) ? $decoded : throw AiUnavailable::because('the response was not JSON.');
        }

        $message = $response->json('error.message');
        $detail = sprintf('HTTP %d %s', $response->status(), is_string($message) ? $message : $response->reason());

        if (in_array($response->status(), self::RETRYABLE_STATUSES, true)) {
            throw AiUnavailable::because($detail);
        }

        throw AiRequestRejected::because($detail);
    }
}
