<?php

declare(strict_types=1);

namespace Tests\Support\Ai;

use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Exceptions\InvalidGradingResponse;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Shared\Enums\WritingCriterion;
use Domain\Shared\Exceptions\AiRequestRejected;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Support\Ai\AiUnavailable;
use Support\Ai\ClaudeClient;
use Support\Ai\ClaudeEssayGrader;
use Support\Ai\MockEssayGrader;
use Tests\TestCase;

// ADR-0008: never calls the real API; Http::fake() stands in for it.
final class ClaudeEssayGraderTest extends TestCase
{
    private const string URL = 'https://api.anthropic.test/v1/messages';

    private const string ESSAY = 'Some people think that governments should spend more on public transport. I agree.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_tests_use_the_mock_and_an_api_key_selects_claude_elsewhere(): void
    {
        Config::set('ai.api_key', 'sk-ant-test');
        $this->assertInstanceOf(MockEssayGrader::class, $this->app->make(EssayGrader::class));

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->assertInstanceOf(ClaudeEssayGrader::class, $this->app->make(EssayGrader::class));

        Config::set('ai.api_key', '');
        $this->assertInstanceOf(MockEssayGrader::class, $this->app->make(EssayGrader::class));
    }

    public function test_sends_the_prompt_the_essay_and_the_schema(): void
    {
        $this->fakeAnswer($this->gradingJson());

        $this->grader()->grade($this->essay());

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $system = is_string(Arr::get($body, 'system') ?? null) ? Arr::get($body, 'system') : '';
            $message = Arr::get($body, 'messages.0.content') ?? null;

            return $request->url() === self::URL
                && $request->hasHeader('x-api-key', 'sk-ant-test')
                && $request->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01')
                && (Arr::get($body, 'model') ?? null) === 'claude-opus-5-5'
                && (Arr::get($body, 'fallbacks') ?? null) === 'default'
                && (Arr::get($body, 'output_config.effort') ?? null) === 'medium'
                && (Arr::get($body, 'output_config.format.type') ?? null) === 'json_schema'
                && (Arr::get($body, 'output_config.format.schema.properties.criteria.items.properties.criterion.enum') ?? null)
                    === ['task_response', 'coherence_cohesion', 'lexical_resource', 'grammatical_range']
                && str_contains($system, 'IELTS Writing examiner')
                && is_string($message)
                && str_contains($message, "<question>\nDiscuss both views.\n</question>")
                && str_contains($message, '<essay>'."\n".self::ESSAY)
                && str_contains($message, 'Word count: 14');
        });
    }

    public function test_returns_the_validated_scores_and_usage(): void
    {
        $this->fakeAnswer($this->gradingJson(), usage: ['input_tokens' => 900, 'output_tokens' => 1200, 'cache_read_input_tokens' => 100]);

        $result = $this->grader()->grade($this->essay());

        $this->assertSame('6.5', (string) $result->scores->overallBand());
        $this->assertSame('governments should spend more', $result->scores->for(WritingCriterion::TaskResponse)->issues[0]->excerpt);
        $this->assertSame(1000, $result->usage->inputTokens);
        $this->assertSame(1200, $result->usage->outputTokens);
        $this->assertSame('assessment/grade-task2.v1', $result->usage->promptVersion);
    }

    public function test_logs_usage_but_never_the_essay(): void
    {
        $log = Log::spy();
        $this->fakeAnswer($this->gradingJson());

        $this->grader()->grade($this->essay());

        $log->shouldHaveReceived('info')->withArgs(function (string $message, array $context): bool {
            return $message === 'Essay graded.'
                && ! str_contains((string) json_encode($context), 'public transport');
        });
    }

    public function test_a_refusal_or_a_cut_off_answer_is_an_invalid_grading(): void
    {
        foreach (['refusal', 'max_tokens'] as $stopReason) {
            Http::fake([self::URL => Http::response(['model' => 'claude-opus-5-5', 'stop_reason' => $stopReason, 'content' => [], 'usage' => []])]);

            try {
                $this->grader()->grade($this->essay());
                $this->fail("A {$stopReason} answer was accepted.");
            } catch (InvalidGradingResponse) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_an_answer_that_is_not_json_is_an_invalid_grading(): void
    {
        $this->fakeAnswer('Band 6.5 overall.');

        $this->expectException(InvalidGradingResponse::class);

        $this->grader()->grade($this->essay());
    }

    public function test_a_request_the_api_will_never_accept_is_rejected(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->expectException(AiRequestRejected::class);

        $this->grader()->grade($this->essay());
    }

    public function test_an_overloaded_api_is_left_to_the_queue(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => 'Overloaded']], 529)]);

        $this->expectException(AiUnavailable::class);

        $this->grader()->grade($this->essay());
    }

    private function grader(): ClaudeEssayGrader
    {
        return new ClaudeEssayGrader(
            client: new ClaudeClient('sk-ant-test', 'https://api.anthropic.test', '2023-06-01', 30),
            model: 'claude-opus-5-5',
            effort: 'medium',
            maxTokens: 16000,
            prompt: 'assessment/grade-task2.v1',
            fallbacks: true,
        );
    }

    private function essay(): EssayToGrade
    {
        return new EssayToGrade(prompt: 'Discuss both views.', essay: self::ESSAY, wordCount: 14);
    }

    private function gradingJson(): string
    {
        $criteria = [];
        foreach (['task_response' => 7.0, 'coherence_cohesion' => 6.5, 'lexical_resource' => 6.5, 'grammatical_range' => 6.0] as $criterion => $band) {
            $criteria[] = [
                'criterion' => $criterion,
                'band' => $band,
                'feedback' => 'Nhận xét.',
                'issues' => $criterion === 'task_response'
                    ? [['excerpt' => 'governments should spend more', 'suggestion' => 'governments ought to invest more', 'explanation' => 'Trang trọng hơn.']]
                    : [],
            ];
        }

        return (string) json_encode(['criteria' => $criteria]);
    }

    /**
     * @param  array<string, int>  $usage
     */
    private function fakeAnswer(string $json, array $usage = ['input_tokens' => 10, 'output_tokens' => 20]): void
    {
        Http::fake([self::URL => Http::response([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5-5',
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $json]],
            'usage' => $usage,
        ])]);
    }
}
