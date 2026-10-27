<?php

declare(strict_types=1);

namespace Support\Ai;

use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Data\GradingResult;
use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Assessment\Grading\GradedEssay;
use Domain\Shared\Data\AiUsage;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;

/**
 * Grades a Writing Task 2 essay with Claude (ADR-0008): the answer is constrained by a
 * JSON schema and then validated again by GradedEssay before anything reaches the domain.
 */
final readonly class ClaudeEssayGrader implements EssayGrader
{
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * @param  string  $prompt  prompt name under resources/prompts, e.g. "assessment/grade-task2.v1"
     */
    public function __construct(
        private ClaudeClient $client,
        private string $model,
        private string $effort,
        private int $maxTokens,
        private string $prompt,
        private bool $fallbacks,
    ) {}

    public function grade(EssayToGrade $essay): GradingResult
    {
        $startedAt = hrtime(true);
        $answer = new ClaudeResponse(
            $this->client->createMessage($this->requestFor($essay), $this->fallbacks ? [self::FALLBACK_BETA] : []),
        );
        $durationMs = intdiv(hrtime(true) - $startedAt, 1_000_000);

        $scores = GradedEssay::fromAiResponse($this->decodedAnswer($answer), $essay->essay);
        $usage = new AiUsage(
            model: $answer->model($this->model),
            promptVersion: $this->prompt,
            inputTokens: $answer->inputTokens(),
            outputTokens: $answer->outputTokens(),
            durationMs: $durationMs,
        );

        // Never log the essay or the feedback (CONVENTIONS §5).
        Log::info('Essay graded.', [
            'model' => $usage->model,
            'prompt' => $usage->promptVersion,
            'input_tokens' => $usage->inputTokens,
            'output_tokens' => $usage->outputTokens,
            'duration_ms' => $usage->durationMs,
            'overall_band' => (string) $scores->overallBand(),
        ]);

        return new GradingResult($scores, $usage);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestFor(EssayToGrade $essay): array
    {
        $request = [
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'system' => $this->promptText(),
            'messages' => [[
                'role' => 'user',
                'content' => "<question>\n{$essay->prompt}\n</question>\n\n<essay>\n{$essay->essay}\n</essay>\n\nWord count: {$essay->wordCount}",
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

    private function promptText(): string
    {
        $path = resource_path("prompts/{$this->prompt}.md");
        $text = is_readable($path) ? file_get_contents($path) : false;

        return $text !== false ? $text : throw new RuntimeException("Prompt [{$path}] is missing.");
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidGradingResponse
     */
    private function decodedAnswer(ClaudeResponse $answer): array
    {
        // Check why generation stopped before reading the content.
        match ($answer->stopReason()) {
            'refusal' => throw InvalidGradingResponse::because(['The AI declined to grade this essay.']),
            'max_tokens' => throw InvalidGradingResponse::because(["The answer was cut off at {$this->maxTokens} tokens."]),
            default => null,
        };

        try {
            $decoded = json_decode($answer->text(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidGradingResponse::notJson($exception->getMessage());
        }

        return is_array($decoded) ? $decoded : throw InvalidGradingResponse::notJson('expected a JSON object.');
    }

    /**
     * The JSON schema the answer must follow (structured outputs: every object closed,
     * no numeric constraints — the band range is checked by GradedEssay).
     *
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        $issue = self::object([
            'excerpt' => ['type' => 'string'],
            'suggestion' => ['type' => 'string'],
            'explanation' => ['type' => 'string'],
        ]);
        $criterion = self::object([
            'criterion' => ['type' => 'string', 'enum' => array_map(fn (WritingCriterion $c): string => $c->value, WritingCriterion::cases())],
            'band' => ['type' => 'number'],
            'feedback' => ['type' => 'string'],
            'issues' => ['type' => 'array', 'items' => $issue],
        ]);

        return self::object(['criteria' => ['type' => 'array', 'items' => $criterion]]);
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
