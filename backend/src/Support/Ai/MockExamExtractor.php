<?php

declare(strict_types=1);

namespace Support\Ai;

use Domain\Import\Data\ExtractedExam;
use Domain\Import\Data\ExtractionInput;
use Domain\Import\Data\ExtractionResult;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Shared\Data\AiUsage;
use JsonException;
use RuntimeException;

/**
 * Returns a fixed exam from a JSON file instead of calling the AI (ADR-0008): used in tests
 * and when no API key is set. The JSON goes through the same validation as a real answer.
 */
final readonly class MockExamExtractor implements ExamExtractor
{
    public const string MODEL = 'mock';

    public function __construct(private string $fixturePath) {}

    public function extract(ExtractionInput $input): ExtractionResult
    {
        $json = is_readable($this->fixturePath) ? file_get_contents($this->fixturePath) : false;
        if ($json === false) {
            throw new RuntimeException("Mock extraction fixture [{$this->fixturePath}] is missing.");
        }

        try {
            $response = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidAiResponse::notJson($exception->getMessage());
        }

        if (! is_array($response)) {
            throw InvalidAiResponse::notJson('expected a JSON object.');
        }

        return new ExtractionResult(
            exam: ExtractedExam::fromAiResponse($response),
            usage: new AiUsage(model: self::MODEL, promptVersion: 'mock', inputTokens: 0, outputTokens: 0, durationMs: 0),
        );
    }
}
