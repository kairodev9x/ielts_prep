<?php

declare(strict_types=1);

namespace Tests\Support\Ai;

use Domain\Import\Data\ExtractionInput;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Support\Ai\AiUnavailable;
use Support\Ai\ClaudeClient;
use Support\Ai\ClaudeExamExtractor;
use Support\Ai\MockExamExtractor;
use Tests\TestCase;

// ADR-0008: never calls the real API; Http::fake() stands in for it.
final class ClaudeExamExtractorTest extends TestCase
{
    private const string PDF = __DIR__.'/../../Fixtures/public/five-pages.pdf';

    private const string URL = 'https://api.anthropic.test/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_tests_and_missing_keys_use_the_mock(): void
    {
        Config::set('ai.api_key', 'sk-ant-test');

        $this->assertInstanceOf(MockExamExtractor::class, $this->app->make(ExamExtractor::class));
    }

    public function test_outside_tests_an_api_key_selects_claude(): void
    {
        Config::set('ai.api_key', 'sk-ant-test');
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertInstanceOf(ClaudeExamExtractor::class, $this->app->make(ExamExtractor::class));
    }

    public function test_sends_the_pdf_prompt_and_schema(): void
    {
        $this->fakeAnswer($this->fixtureJson());

        $this->extractor()->extract($this->input(answerPages: 1));

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $content = Arr::array($body, 'messages.0.content');
            $schema = Arr::array($body, 'output_config.format.schema');
            $groupProperties = Arr::array($schema, 'properties.sections.items.properties.groups.items.properties');

            return $request->url() === self::URL
                && $request->hasHeader('x-api-key', 'sk-ant-test')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01')
                && Arr::get($body, 'model') === 'claude-opus-5-5'
                && Arr::get($body, 'max_tokens') === 32000
                && Arr::get($body, 'fallbacks') === 'default'
                && Arr::get($body, 'output_config.effort') === 'medium'
                && Arr::get($body, 'output_config.format.type') === 'json_schema'
                && Arr::get($schema, 'additionalProperties') === false
                && Arr::get($groupProperties, 'question_type.enum') === array_map(fn (QuestionType $type): string => $type->value, QuestionType::cases())
                && str_contains(Arr::string($body, 'system'), 'IELTS Reading test')
                && Arr::get($content, '0.type') === 'document'
                && Arr::get($content, '0.source.media_type') === 'application/pdf'
                && Arr::get($content, '0.source.data') === base64_encode((string) file_get_contents(self::PDF))
                && Arr::get($content, '1.text') === 'The PDF has 3 question pages, followed by 1 answer pages.';
        });
    }

    public function test_without_answer_pages_asks_for_empty_answers(): void
    {
        $this->fakeAnswer($this->fixtureJson());

        $this->extractor()->extract($this->input(answerPages: 0));

        Http::assertSent(fn (Request $request): bool => Arr::get($request->data(), 'messages.0.content.1.text')
            === 'The PDF has 3 question pages and no answer pages: leave every accepted_answers list empty.');
    }

    public function test_fallbacks_can_be_turned_off(): void
    {
        $this->fakeAnswer($this->fixtureJson());

        $this->extractor(fallbacks: false)->extract($this->input());

        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('anthropic-beta')
            && ! array_key_exists('fallbacks', $request->data()));
    }

    public function test_reads_the_exam_and_usage_from_the_answer(): void
    {
        $this->fakeAnswer($this->fixtureJson(), usage: [
            'input_tokens' => 1_200,
            'cache_creation_input_tokens' => 40_000,
            'cache_read_input_tokens' => 0,
            'output_tokens' => 9_800,
        ], model: 'claude-opus-4-8');

        $result = $this->extractor()->extract($this->input());

        $this->assertSame(40, $result->exam->questionCount());
        $this->assertSame('claude-opus-4-8', $result->usage->model);
        $this->assertSame('import/extract-reading.v1', $result->usage->promptVersion);
        $this->assertSame(41_200, $result->usage->inputTokens);
        $this->assertSame(9_800, $result->usage->outputTokens);
        $this->assertGreaterThanOrEqual(0, $result->usage->durationMs);
    }

    public function test_reads_only_the_text_blocks(): void
    {
        $json = $this->fixtureJson();
        $this->fakeResponse([
            'model' => 'claude-opus-5-5',
            'stop_reason' => 'end_turn',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
                ['type' => 'text', 'text' => substr($json, 0, 100)],
                ['type' => 'text', 'text' => substr($json, 100)],
            ],
            'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
        ]);

        $this->assertSame(40, $this->extractor()->extract($this->input())->exam->questionCount());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unusableAnswers(): iterable
    {
        yield 'refusal' => [['stop_reason' => 'refusal', 'content' => []], 'The AI declined to read this document.'];
        yield 'cut off' => [['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"sections": [']]], 'cut off at 32000 tokens'];
        yield 'not json' => [['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Here is the test:']]], 'not valid JSON'];
        yield 'not a reading test' => [['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"sections": []}']]], 'do not look like an IELTS Reading test'];
        yield 'invalid exam' => [['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"sections": [{"title": null}]}']]], 'not a valid exam'];
    }

    /**
     * @param  array<string, mixed>  $response
     */
    #[DataProvider('unusableAnswers')]
    public function test_an_unusable_answer_is_an_invalid_ai_response(array $response, string $message): void
    {
        $this->fakeResponse(['model' => 'claude-opus-5-5', 'usage' => ['input_tokens' => 1, 'output_tokens' => 1], ...$response]);

        $this->expectException(InvalidAiResponse::class);
        $this->expectExceptionMessage($message);

        $this->extractor()->extract($this->input());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function temporaryErrors(): iterable
    {
        yield 'rate limited' => [429];
        yield 'server error' => [500];
        yield 'overloaded' => [529];
    }

    #[DataProvider('temporaryErrors')]
    public function test_a_temporary_error_is_left_to_the_queue(int $status): void
    {
        Http::fake([self::URL => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'Try later.']], $status)]);

        $this->expectException(AiUnavailable::class);
        $this->expectExceptionMessage("HTTP {$status} Try later.");

        $this->extractor()->extract($this->input());
    }

    public function test_a_lost_connection_is_left_to_the_queue(): void
    {
        Http::fake([self::URL => fn () => throw new ConnectionException('cURL error 28: timed out')]);

        $this->expectException(AiUnavailable::class);

        $this->extractor()->extract($this->input());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function rejectedRequests(): iterable
    {
        yield 'bad request' => [400];
        yield 'bad key' => [401];
        yield 'too large' => [413];
    }

    #[DataProvider('rejectedRequests')]
    public function test_a_rejected_request_is_not_retried(int $status): void
    {
        Http::fake([self::URL => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'No.']], $status)]);

        $this->expectException(AiRequestRejected::class);
        $this->expectExceptionMessage("HTTP {$status} No.");

        $this->extractor()->extract($this->input());
    }

    public function test_pages_too_large_for_one_request_are_not_sent(): void
    {
        $this->expectException(AiRequestRejected::class);
        $this->expectExceptionMessage('too large to send in one request');

        try {
            $this->extractor(maxRequestBytes: 1024)->extract($this->input());
        } finally {
            Http::assertNothingSent();
        }
    }

    private function extractor(bool $fallbacks = true, int $maxRequestBytes = 32 * 1024 * 1024): ClaudeExamExtractor
    {
        return new ClaudeExamExtractor(
            client: new ClaudeClient('sk-ant-test', 'https://api.anthropic.test', '2023-06-01', 30),
            model: 'claude-opus-5-5',
            effort: 'medium',
            maxTokens: 32000,
            prompt: 'import/extract-reading.v1',
            fallbacks: $fallbacks,
            maxRequestBytes: $maxRequestBytes,
        );
    }

    private function input(int $answerPages = 1): ExtractionInput
    {
        return new ExtractionInput(pdfPath: self::PDF, module: Module::Academic, questionPageCount: 3, answerPageCount: $answerPages);
    }

    private function fixtureJson(): string
    {
        return (string) file_get_contents(resource_path('fixtures/ai/extract-reading.json'));
    }

    /**
     * @param  array<string, int>  $usage
     */
    private function fakeAnswer(string $json, array $usage = ['input_tokens' => 10, 'output_tokens' => 20], string $model = 'claude-opus-5-5'): void
    {
        $this->fakeResponse([
            'model' => $model,
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $json]],
            'usage' => $usage,
        ]);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function fakeResponse(array $response): void
    {
        Http::fake([self::URL => Http::response(['id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', ...$response])]);
    }
}
