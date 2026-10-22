<?php

declare(strict_types=1);

namespace Tests\Support\Ai;

use Domain\Import\Data\ExtractionInput;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Import\Extraction\ExamExtractor;
use Domain\Shared\Enums\Module;
use RuntimeException;
use Support\Ai\MockExamExtractor;
use Tests\TestCase;

final class MockExamExtractorTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir().'/mock-extractor-'.bin2hex(random_bytes(4));
        mkdir($this->workDir);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->workDir.'/*') ?: []);
        rmdir($this->workDir);

        parent::tearDown();
    }

    public function test_is_the_bound_extractor(): void
    {
        $this->assertInstanceOf(MockExamExtractor::class, $this->app->make(ExamExtractor::class));
    }

    public function test_returns_the_fixture_exam_with_zero_usage(): void
    {
        $result = $this->app->make(ExamExtractor::class)->extract($this->input());

        $this->assertSame(40, $result->exam->questionCount());
        $this->assertSame('mock', $result->usage->model);
        $this->assertSame(0, $result->usage->inputTokens);
        $this->assertSame(0, $result->usage->outputTokens);
    }

    public function test_a_fixture_that_is_not_json_is_an_invalid_ai_response(): void
    {
        $this->expectException(InvalidAiResponse::class);
        $this->expectExceptionMessage('The AI response is not valid JSON');

        (new MockExamExtractor($this->fixtureWith('Sorry, I cannot read this PDF.')))->extract($this->input());
    }

    public function test_a_fixture_with_a_wrong_shape_is_an_invalid_ai_response(): void
    {
        $this->expectException(InvalidAiResponse::class);
        $this->expectExceptionMessage('The AI response is not a valid exam');

        (new MockExamExtractor($this->fixtureWith('{"sections": []}')))->extract($this->input());
    }

    public function test_a_missing_fixture_is_a_setup_error(): void
    {
        $this->expectException(RuntimeException::class);

        (new MockExamExtractor($this->workDir.'/missing.json'))->extract($this->input());
    }

    private function input(): ExtractionInput
    {
        return new ExtractionInput(pdfPath: '/tmp/selected.pdf', module: Module::Academic, questionPageCount: 14, answerPageCount: 2);
    }

    private function fixtureWith(string $contents): string
    {
        $path = $this->workDir.'/fixture.json';
        file_put_contents($path, $contents);

        return $path;
    }
}
