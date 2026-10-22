<?php

declare(strict_types=1);

namespace Support\Ai;

use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Data\GradingResult;
use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Assessment\Grading\GradedEssay;
use Domain\Shared\Data\AiUsage;
use JsonException;
use RuntimeException;

/**
 * Returns a fixed grading from a JSON file instead of calling the AI (ADR-0008): used in
 * tests and when no API key is set. "{{excerpt}}" becomes the essay's first words, so the
 * quoted issue passes the same check as a real one.
 */
final readonly class MockEssayGrader implements EssayGrader
{
    public const string MODEL = 'mock';

    private const int EXCERPT_WORDS = 6;

    public function __construct(private string $fixturePath) {}

    public function grade(EssayToGrade $essay): GradingResult
    {
        $json = is_readable($this->fixturePath) ? file_get_contents($this->fixturePath) : false;
        if ($json === false) {
            throw new RuntimeException("Mock grading fixture [{$this->fixturePath}] is missing.");
        }

        $words = preg_split('/\s+/u', trim($essay->essay), self::EXCERPT_WORDS + 1, PREG_SPLIT_NO_EMPTY) ?: [];
        $excerpt = implode(' ', array_slice($words, 0, self::EXCERPT_WORDS));

        try {
            // Embedded as a JSON string (quotes and backslashes escaped), without its quotes.
            $encoded = substr(json_encode($excerpt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 1, -1);
            $response = json_decode(str_replace('{{excerpt}}', $encoded, $json), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidGradingResponse::notJson($exception->getMessage());
        }
        if (! is_array($response)) {
            throw InvalidGradingResponse::notJson('expected a JSON object.');
        }

        return new GradingResult(
            scores: GradedEssay::fromAiResponse($response, $essay->essay),
            usage: new AiUsage(model: self::MODEL, promptVersion: 'mock', inputTokens: 0, outputTokens: 0, durationMs: 0),
        );
    }
}
