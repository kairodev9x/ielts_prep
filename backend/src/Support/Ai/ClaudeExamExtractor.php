<?php

declare(strict_types=1);

namespace Support\Ai;

use Domain\Import\Data\ExtractedExam;
use Domain\Import\Data\ExtractionInput;
use Domain\Import\Data\ExtractionResult;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Shared\Data\AiUsage;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;

/**
 * Reads an IELTS Reading test out of a PDF with Claude (ADR-0008): the PDF goes in as a
 * document block, the answer is constrained by a JSON schema and then validated again by
 * ExtractedExam before anything reaches the domain.
 */
final readonly class ClaudeExamExtractor implements ExamExtractor
{
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /** Room for the JSON around the base64 PDF. */
    private const int REQUEST_OVERHEAD_BYTES = 1024 * 1024;

    /**
     * @param  string  $prompt  prompt name under resources/prompts, e.g. "import/extract-reading.v1"
     */
    public function __construct(
        private ClaudeClient $client,
        private string $model,
        private string $effort,
        private int $maxTokens,
        private string $prompt,
        private bool $fallbacks,
        private int $maxRequestBytes,
    ) {}

    public function extract(ExtractionInput $input): ExtractionResult
    {
        $startedAt = hrtime(true);
        $response = $this->client->createMessage($this->requestFor($input), $this->fallbacks ? [self::FALLBACK_BETA] : []);
        $durationMs = intdiv(hrtime(true) - $startedAt, 1_000_000);

        $answer = new ClaudeResponse($response);
        $exam = ExtractedExam::fromAiResponse($this->decodedAnswer($answer));
        $usage = new AiUsage(
            model: $answer->model($this->model),
            promptVersion: $this->prompt,
            inputTokens: $answer->inputTokens(),
            outputTokens: $answer->outputTokens(),
            durationMs: $durationMs,
        );

        // Never log the PDF or the extracted text (CONVENTIONS §5).
        Log::info('Exam extracted.', [
            'model' => $usage->model,
            'prompt' => $usage->promptVersion,
            'input_tokens' => $usage->inputTokens,
            'output_tokens' => $usage->outputTokens,
            'duration_ms' => $usage->durationMs,
            'questions' => $exam->questionCount(),
        ]);

        return new ExtractionResult($exam, $usage);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AiRequestRejected when the PDF cannot fit in one request
     */
    private function requestFor(ExtractionInput $input): array
    {
        $pdf = is_readable($input->pdfPath) ? file_get_contents($input->pdfPath) : false;
        if ($pdf === false) {
            throw new RuntimeException("The selected pages [{$input->pdfPath}] are missing.");
        }

        $encoded = base64_encode($pdf);
        if (strlen($encoded) + self::REQUEST_OVERHEAD_BYTES > $this->maxRequestBytes) {
            throw AiRequestRejected::because('the selected pages are too large to send in one request; select fewer pages.');
        }

        $request = [
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'system' => $this->promptText(),
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $encoded]],
                    ['type' => 'text', 'text' => self::pagesNote($input)],
                ],
            ]],
            'output_config' => [
                'effort' => $this->effort,
                'format' => ['type' => 'json_schema', 'schema' => self::schema()],
            ],
        ];

        if ($this->fallbacks) {
            $request['fallbacks'] = 'default';
        }

        return $request;
    }

    private static function pagesNote(ExtractionInput $input): string
    {
        $note = "The PDF has {$input->questionPageCount} question pages";

        return $input->answerPageCount > 0
            ? "{$note}, followed by {$input->answerPageCount} answer pages."
            : "{$note} and no answer pages: leave every accepted_answers list empty.";
    }

    private function promptText(): string
    {
        $path = resource_path("prompts/{$this->prompt}.md");
        $text = is_readable($path) ? file_get_contents($path) : false;

        return $text !== false ? $text : throw new RuntimeException("Prompt [{$path}] is missing.");
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidAiResponse
     */
    private function decodedAnswer(ClaudeResponse $answer): array
    {
        // Check why generation stopped before reading the content.
        match ($answer->stopReason()) {
            'refusal' => throw InvalidAiResponse::because(['The AI declined to read this document.']),
            'max_tokens' => throw InvalidAiResponse::because(["The answer was cut off at {$this->maxTokens} tokens."]),
            default => null,
        };

        try {
            $decoded = json_decode($answer->text(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidAiResponse::notJson($exception->getMessage());
        }

        return is_array($decoded) ? $decoded : throw InvalidAiResponse::notJson('expected a JSON object.');
    }

    /**
     * The JSON schema the answer must follow (structured outputs: every object closed with
     * additionalProperties false, no numeric or length constraints).
     *
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        $nullableString = ['anyOf' => [['type' => 'string'], ['type' => 'null']]];
        $options = ['anyOf' => [
            ['type' => 'array', 'items' => self::object([
                'label' => ['type' => 'string'],
                'text' => ['type' => 'string'],
            ])],
            ['type' => 'null'],
        ]];

        $question = self::object([
            'number' => ['type' => 'integer'],
            'prompt' => $nullableString,
            'options' => $options,
            'accepted_answers' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]);
        $group = self::object([
            'question_type' => ['type' => 'string', 'enum' => array_map(fn (QuestionType $type): string => $type->value, QuestionType::cases())],
            'instruction' => ['type' => 'string'],
            'options' => $options,
            'questions' => ['type' => 'array', 'items' => $question],
        ]);
        $section = self::object([
            'title' => $nullableString,
            'passage' => $nullableString,
            'groups' => ['type' => 'array', 'items' => $group],
        ]);

        return self::object(['sections' => ['type' => 'array', 'items' => $section]]);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
