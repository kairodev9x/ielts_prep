<?php

declare(strict_types=1);

namespace Tests\App\Practice;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\Section;
use Domain\Practice\Models\Attempt;
use Domain\Practice\States\Scored;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// SPEC US-30, US-31, US-32 through the HTTP API.
final class AttemptApiTest extends TestCase
{
    use RefreshDatabase;

    private ExamVersion $version;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-22 09:00:00'));
        $this->version = ExamVersion::factory()->withReadingTest()->published()->create();
        $this->learner = User::query()->findOrFail($this->version->learner_id);
    }

    public function test_guest_gets_401(): void
    {
        $this->postJson('/api/attempts', ['examVersionId' => $this->version->id, 'mode' => 'test'])->assertUnauthorized();
    }

    public function test_starts_a_test_then_continues_it(): void
    {
        $first = $this->start(['mode' => 'test'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'in_progress');

        $this->travel(5)->minutes();
        $this->start(['mode' => 'test'])
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));
    }

    public function test_starting_validates_the_mode_and_section(): void
    {
        $this->start(['mode' => 'exam'])->assertUnprocessable()->assertJsonValidationErrors('mode');
        $this->start(['mode' => 'practice'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_attempt');
    }

    public function test_cannot_start_on_a_draft_or_another_learners_exam(): void
    {
        $draft = ExamVersion::factory()->withReadingTest()->create(['learner_id' => $this->learner->id]);
        $theirs = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->start(['mode' => 'test', 'examVersionId' => $draft->id])->assertNotFound();
        $this->start(['mode' => 'test', 'examVersionId' => $theirs->id])->assertNotFound();
    }

    public function test_shows_the_sheet_without_any_answer_key(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create([
            'deadline' => CarbonImmutable::parse('2026-10-22 10:00:00'),
        ]);
        $this->saveAnswer($attempt, 3, 'TRUE')->assertOk();

        $response = $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$attempt->id}")
            ->assertOk()
            ->assertJsonPath('data.mode', 'test')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.deadline', '2026-10-22T10:00:00+00:00')
            ->assertJsonCount(3, 'data.sections')
            ->assertJsonPath('data.answers.0.questionId', $this->question(3)->id)
            ->assertJsonPath('data.answers.0.answer', 'TRUE');

        $json = (string) $response->getContent();
        $this->assertStringNotContainsString('accepted', $json);
        $this->assertStringNotContainsString('answerKey', $json);
        $completion = $this->question(8)->answer_key;
        $this->assertNotNull($completion);
        $this->assertStringNotContainsString('"'.$completion->accepted[0].'"', $json);
    }

    public function test_a_practice_sheet_has_only_its_section(): void
    {
        $section = Section::query()->where('exam_version_id', $this->version->id)->where('position', 2)->firstOrFail();

        $id = $this->start(['mode' => 'practice', 'sectionId' => $section->id])->assertCreated()->json('data.id');
        $this->assertIsInt($id);

        $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$id}")
            ->assertJsonCount(1, 'data.sections')
            ->assertJsonPath('data.sections.0.id', $section->id)
            ->assertJsonPath('data.deadline', null);
    }

    public function test_opening_an_overdue_test_submits_it(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create([
            'deadline' => CarbonImmutable::parse('2026-10-22 08:30:00'),
        ]);

        $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$attempt->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'scored');
    }

    public function test_saving_answers_and_its_errors(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();

        $this->saveAnswer($attempt, 1, 'FALSE')
            ->assertOk()
            ->assertJsonPath('data.questionId', $this->question(1)->id)
            ->assertJsonPath('data.answer', 'FALSE');
        $this->saveAnswer($attempt, 1, null)->assertOk()->assertJsonPath('data.answer', null);
        $this->saveAnswer($attempt, 1, str_repeat('a', 256))->assertUnprocessable()->assertJsonValidationErrors('answer');

        $other = ExamVersion::factory()->withReadingTest()->published()->create(['learner_id' => $this->learner->id]);
        $foreign = Question::query()->inVersion($other->id)->where('number', 1)->firstOrFail();
        $this->actingAs($this->learner, 'sanctum')
            ->putJson("/api/attempts/{$attempt->id}/answers/{$foreign->id}", ['answer' => 'TRUE'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'question_not_in_attempt');
    }

    public function test_a_late_answer_gets_409_and_the_attempt_is_submitted(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create([
            'deadline' => CarbonImmutable::parse('2026-10-22 08:59:00'),
        ]);

        $this->saveAnswer($attempt, 1, 'TRUE')
            ->assertConflict()
            ->assertJsonPath('error.code', 'attempt_deadline_passed');

        $this->assertInstanceOf(Scored::class, Attempt::query()->findOrFail($attempt->id)->state);
    }

    public function test_submits_and_shows_the_result(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->saveAnswer($attempt, 1, $this->correctAnswer(1));
        $this->saveAnswer($attempt, 2, 'wrong');

        $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$attempt->id}/result")
            ->assertConflict()
            ->assertJsonPath('error.code', 'attempt_not_scored');

        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/attempts/{$attempt->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'scored')
            ->assertJsonPath('data.rawScore', 1)
            ->assertJsonPath('data.questionCount', 40)
            ->assertJsonPath('data.band', 2);

        $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$attempt->id}/result")
            ->assertOk()
            ->assertJsonPath('data.rawScore', 1)
            ->assertJsonCount(40, 'data.questions')
            ->assertJsonPath('data.questions.0.number', 1)
            ->assertJsonPath('data.questions.0.isCorrect', true)
            ->assertJsonPath('data.questions.0.acceptedAnswers', [$this->correctAnswer(1)])
            ->assertJsonPath('data.questions.1.answer', 'wrong')
            ->assertJsonPath('data.questions.1.isCorrect', false)
            ->assertJsonPath('data.questions.39.answer', null)
            ->assertJsonPath('data.byQuestionType.0', ['questionType' => 'true_false_not_given', 'correct' => 1, 'total' => 7])
            ->assertJsonCount(8, 'data.byQuestionType');

        $this->saveAnswer($attempt, 3, 'TRUE')->assertConflict()->assertJsonPath('error.code', 'attempt_not_in_progress');
    }

    public function test_a_choose_two_result_shows_every_letter_of_the_pair(): void
    {
        // Questions 20–21 are the "Choose TWO" pair; their letters count in either order.
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $this->saveAnswer($attempt, 20, $this->correctAnswer(21));
        $this->actingAs($this->learner, 'sanctum')->postJson("/api/attempts/{$attempt->id}/submit")->assertOk();

        $pair = [$this->correctAnswer(20), $this->correctAnswer(21)];
        $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/attempts/{$attempt->id}/result")
            ->assertOk()
            ->assertJsonPath('data.questions.19.isCorrect', true)
            ->assertJsonPath('data.questions.19.acceptedAnswers', $pair)
            ->assertJsonPath('data.questions.20.acceptedAnswers', $pair);
    }

    public function test_another_learner_gets_404_everywhere(): void
    {
        $attempt = Attempt::factory()->forVersion($this->version)->create();
        $stranger = User::factory()->create();
        $question = $this->question(1)->id;

        $this->actingAs($stranger, 'sanctum')->getJson("/api/attempts/{$attempt->id}")->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->putJson("/api/attempts/{$attempt->id}/answers/{$question}", ['answer' => 'x'])->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->postJson("/api/attempts/{$attempt->id}/submit")->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->getJson("/api/attempts/{$attempt->id}/result")->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return TestResponse<JsonResponse>
     */
    private function start(array $body): TestResponse
    {
        return $this->actingAs($this->learner, 'sanctum')
            ->postJson('/api/attempts', ['examVersionId' => $this->version->id, ...$body]);
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    private function saveAnswer(Attempt $attempt, int $number, ?string $answer): TestResponse
    {
        return $this->actingAs($this->learner, 'sanctum')
            ->putJson("/api/attempts/{$attempt->id}/answers/{$this->question($number)->id}", ['answer' => $answer]);
    }

    private function correctAnswer(int $number): string
    {
        $answerKey = $this->question($number)->answer_key;
        $this->assertNotNull($answerKey);

        return $answerKey->accepted[0];
    }

    private function question(int $number): Question
    {
        return Question::query()->inVersion($this->version->id)->where('number', $number)->firstOrFail();
    }
}
