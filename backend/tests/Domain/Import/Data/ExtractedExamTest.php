<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Data;

use App\Models\User;
use Domain\Exam\Contracts\CreatesExamDraft;
use Domain\Exam\Models\ExamVersion;
use Domain\Import\Data\ExtractedExam;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// ADR-0008: the AI's JSON is validated before anything reaches the domain.
final class ExtractedExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_reads_a_valid_response(): void
    {
        $exam = ExtractedExam::fromAiResponse($this->fixture());

        $this->assertCount(3, $exam->sections);
        $this->assertSame(40, $exam->questionCount());
        $this->assertSame('The story of glass', $exam->sections[0]->title);

        $trueFalse = $exam->sections[0]->groups[0];
        $this->assertSame(QuestionType::TrueFalseNotGiven, $trueFalse->questionType);
        $this->assertNull($trueFalse->options);
        $this->assertSame(1, $trueFalse->questions[0]->number);
        $this->assertSame(['FALSE'], $trueFalse->questions[0]->acceptedAnswers);

        $headings = $exam->sections[1]->groups[0];
        $this->assertSame('i', $headings->options[0]->label ?? null);

        $multipleChoice = $exam->sections[2]->groups[0]->questions[0];
        $this->assertSame(['A', 'B', 'C', 'D'], array_map(fn ($option): string => $option->label, $multipleChoice->options ?? []));
    }

    public function test_a_question_may_have_no_answer_yet(): void
    {
        $response = $this->fixture();
        Arr::set($response, 'sections.0.groups.0.questions.0.accepted_answers', []);

        $exam = ExtractedExam::fromAiResponse($response);

        $this->assertSame([], $exam->sections[0]->groups[0]->questions[0]->acceptedAnswers);
    }

    /**
     * @return iterable<string, array{\Closure(array<mixed>): array<mixed>, string}>
     */
    public static function invalidResponses(): iterable
    {
        yield 'no sections' => [fn (array $r): array => ['sections' => []], 'do not look like an IELTS Reading test'];
        yield 'not an object of sections' => [fn (array $r): array => ['exam' => Arr::get($r, 'sections')], 'sections'];
        yield 'too many sections' => [fn (array $r): array => ['sections' => [...Arr::array($r, 'sections'), ...Arr::array($r, 'sections')]], 'sections'];
        yield 'missing passage key' => [function (array $r): array {
            Arr::forget($r, 'sections.0.passage');

            return $r;
        }, 'passage'];
        yield 'section without groups' => [function (array $r): array {
            Arr::set($r, 'sections.1.groups', []);

            return $r;
        }, 'groups'];
        yield 'unknown question type' => [function (array $r): array {
            Arr::set($r, 'sections.0.groups.0.question_type', 'essay');

            return $r;
        }, 'question_type'];
        yield 'blank instruction' => [function (array $r): array {
            Arr::set($r, 'sections.0.groups.1.instruction', '');

            return $r;
        }, 'instruction'];
        yield 'option without text' => [function (array $r): array {
            Arr::forget($r, 'sections.1.groups.0.options.2.text');

            return $r;
        }, 'text'];
        yield 'question number as text' => [function (array $r): array {
            Arr::set($r, 'sections.0.groups.0.questions.0.number', 'one');

            return $r;
        }, 'number'];
        yield 'answers not a list' => [function (array $r): array {
            Arr::set($r, 'sections.0.groups.0.questions.0.accepted_answers', 'TRUE');

            return $r;
        }, 'accepted_answers'];
        yield 'answer not text' => [function (array $r): array {
            Arr::set($r, 'sections.0.groups.0.questions.0.accepted_answers', [true]);

            return $r;
        }, 'accepted_answers'];
        yield 'duplicate question numbers' => [function (array $r): array {
            Arr::set($r, 'sections.2.groups.0.questions.0.number', 1);

            return $r;
        }, 'Question numbers appear more than once: 1.'];
    }

    /**
     * @param  \Closure(array<mixed>): array<mixed>  $break
     */
    #[DataProvider('invalidResponses')]
    public function test_rejects_an_invalid_response(\Closure $break, string $mentioned): void
    {
        try {
            ExtractedExam::fromAiResponse($break($this->fixture()));
            $this->fail('The response should have been rejected.');
        } catch (InvalidAiResponse $exception) {
            $this->assertStringStartsWith('The AI response is not a valid exam:', $exception->getMessage());
            $this->assertStringContainsString($mentioned, $exception->getMessage());
            $this->assertNotEmpty($exception->details()['errors']);
        }
    }

    public function test_turns_into_an_exam_draft_that_can_be_published(): void
    {
        $learner = User::factory()->create();

        $draft = ExtractedExam::fromAiResponse($this->fixture())->toDraft($learner->id, 'Practice test', Module::GeneralTraining);
        $versionId = $this->app->make(CreatesExamDraft::class)->execute($draft);

        $this->assertSame(Skill::Reading, $draft->skill);
        $this->assertSame(Module::GeneralTraining, $draft->module);
        $version = ExamVersion::query()->findOrFail($versionId);
        $version->publish();
        $this->assertSame(3, $version->sections()->count());
    }

    /**
     * @return array<mixed>
     */
    private function fixture(): array
    {
        $decoded = json_decode((string) file_get_contents(resource_path('fixtures/ai/extract-reading.json')), true);
        $this->assertIsArray($decoded);

        return $decoded;
    }
}
