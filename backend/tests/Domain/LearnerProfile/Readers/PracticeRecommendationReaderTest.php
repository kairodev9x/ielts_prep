<?php

declare(strict_types=1);

namespace Tests\Domain\LearnerProfile\Readers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Contracts\Data\PassageQuestionSnapshot;
use Domain\Exam\Contracts\Data\PublishedPassageSnapshot;
use Domain\Exam\Contracts\PublishedPassageReader;
use Domain\LearnerProfile\Data\PracticeRecommendation;
use Domain\LearnerProfile\Data\RecommendedPassage;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\LearnerProfile\Readers\PracticeRecommendationReader;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-51 AC1–AC2, ADR-0018.
final class PracticeRecommendationReaderTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    /** @var list<PublishedPassageSnapshot> */
    private array $passages = [];

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-10-27 12:00:00');
        $this->learner = User::factory()->create();

        $this->app->instance(PublishedPassageReader::class, new class($this) implements PublishedPassageReader
        {
            public function __construct(private readonly PracticeRecommendationReaderTest $test) {}

            public function read(int $learnerId): array
            {
                return $this->test->passagesOf($learnerId);
            }
        });
    }

    /**
     * The fake reader: the passages added by the test, for the learner of the test only.
     *
     * @return list<PublishedPassageSnapshot>
     */
    public function passagesOf(int $learnerId): array
    {
        return $learnerId === $this->learner->id ? $this->passages : [];
    }

    public function test_nothing_without_a_weakness(): void
    {
        $this->mastery(QuestionType::MatchingHeadings, 0.9);
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3, sampleSize: 7);
        $this->passage(1, [QuestionType::MatchingHeadings->value => 6, QuestionType::TrueFalseNotGiven->value => 7]);

        $this->assertSame([], $this->read());
    }

    public function test_one_recommendation_per_weakness_weakest_first_at_most_three(): void
    {
        $this->mastery(QuestionType::MatchingHeadings, 0.5);
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.2);
        $this->mastery(QuestionType::SummaryCompletion, 0.4);
        $this->mastery(QuestionType::MultipleChoice, 0.55);
        $this->mastery(QuestionType::YesNoNotGiven, 0.8);

        $recommendations = $this->read();

        $this->assertSame(
            [QuestionType::TrueFalseNotGiven, QuestionType::SummaryCompletion, QuestionType::MatchingHeadings],
            array_map(fn (PracticeRecommendation $recommendation): QuestionType => $recommendation->questionType, $recommendations),
        );
        $this->assertSame(0.2, $recommendations[0]->mastery->value);
        $this->assertSame(20, $recommendations[0]->mastery->sampleSize);
    }

    public function test_recommends_passages_with_the_type_and_counts_its_questions(): void
    {
        $this->mastery(QuestionType::MatchingHeadings, 0.3);
        $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 7, QuestionType::SentenceCompletion->value => 6]);
        $headings = $this->passage(2, [QuestionType::MatchingHeadings->value => 6, QuestionType::SummaryCompletion->value => 7], title: 'The history of glass');

        $passages = $this->read()[0]->passages;

        $this->assertCount(1, $passages);
        $this->assertEquals(new RecommendedPassage(
            examId: $headings->examId,
            examTitle: $headings->examTitle,
            examVersionId: $headings->examVersionId,
            sectionId: $headings->sectionId,
            position: 2,
            title: 'The history of glass',
            questionCount: 6,
            lastPractisedAt: null,
        ), $passages[0]);
    }

    public function test_a_weakness_no_passage_has_gets_no_passages(): void
    {
        $this->mastery(QuestionType::MatchingFeatures, 0.3);
        $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 13]);

        $recommendations = $this->read();

        $this->assertSame(QuestionType::MatchingFeatures, $recommendations[0]->questionType);
        $this->assertSame([], $recommendations[0]->passages);
    }

    public function test_more_questions_of_the_type_come_first_and_at_most_three_passages(): void
    {
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3);
        $two = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 2]);
        $seven = $this->passage(2, [QuestionType::TrueFalseNotGiven->value => 7]);
        $this->passage(3, [QuestionType::TrueFalseNotGiven->value => 1]);
        $five = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 5]);

        $this->assertSame([$seven->sectionId, $five->sectionId, $two->sectionId], $this->sectionIds($this->read()[0]));
    }

    public function test_passages_practised_in_the_last_seven_days_come_last(): void
    {
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3);
        $recent = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 7]);
        $weekOld = $this->passage(2, [QuestionType::TrueFalseNotGiven->value => 3]);
        $this->practised($recent, '2026-10-21 12:00:01');
        $this->practised($weekOld, '2026-10-20 12:00:00');

        $recommendations = $this->read()[0];

        $this->assertSame([$weekOld->sectionId, $recent->sectionId], $this->sectionIds($recommendations));
        $this->assertEquals(CarbonImmutable::parse('2026-10-20 12:00:00'), $recommendations->passages[0]->lastPractisedAt);
        $this->assertEquals(CarbonImmutable::parse('2026-10-21 12:00:01'), $recommendations->passages[1]->lastPractisedAt);
    }

    public function test_with_as_many_questions_the_passage_practised_longest_ago_comes_first(): void
    {
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3);
        $lately = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 5]);
        $never = $this->passage(2, [QuestionType::TrueFalseNotGiven->value => 5]);
        $longAgo = $this->passage(3, [QuestionType::TrueFalseNotGiven->value => 5]);
        $this->practised($lately, '2026-10-10 09:00:00');
        $this->practised($longAgo, '2026-09-01 09:00:00');

        $this->assertSame([$never->sectionId, $longAgo->sectionId, $lately->sectionId], $this->sectionIds($this->read()[0]));
    }

    public function test_last_practised_is_the_latest_outcome_of_any_question_of_the_passage(): void
    {
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3);
        $passage = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 3, QuestionType::SentenceCompletion->value => 3]);
        $this->outcome($passage->questions[0]->id, '2026-09-01 09:00:00');
        $this->outcome($passage->questions[0]->id, '2026-09-20 09:00:00');
        $this->outcome($passage->questions[5]->id, '2026-10-01 09:00:00');

        $this->assertEquals(CarbonImmutable::parse('2026-10-01 09:00:00'), $this->read()[0]->passages[0]->lastPractisedAt);
    }

    public function test_another_learners_outcomes_do_not_count(): void
    {
        $this->mastery(QuestionType::TrueFalseNotGiven, 0.3);
        $passage = $this->passage(1, [QuestionType::TrueFalseNotGiven->value => 3]);
        QuestionOutcome::factory()->create([
            'question_id' => $passage->questions[0]->id,
            'occurred_at' => CarbonImmutable::parse('2026-10-26 09:00:00'),
        ]);

        $this->assertNull($this->read()[0]->passages[0]->lastPractisedAt);
    }

    /**
     * @return list<PracticeRecommendation>
     */
    private function read(): array
    {
        return $this->app->make(PracticeRecommendationReader::class)->read($this->learner->id);
    }

    private function mastery(QuestionType $type, float $value, int $sampleSize = 20): void
    {
        QuestionTypeMastery::factory()->create([
            'learner_id' => $this->learner->id,
            'question_type' => $type,
            'mastery' => $value,
            'sample_size' => $sampleSize,
        ]);
    }

    /**
     * Adds a passage of a new exam to the fake reader.
     *
     * @param  array<string, int>  $counts  by QuestionType value
     */
    private function passage(int $position, array $counts, ?string $title = null): PublishedPassageSnapshot
    {
        $id = 100 * (count($this->passages) + 1);

        $questions = [];
        foreach ($counts as $type => $count) {
            for ($i = 0; $i < $count; $i++) {
                $questions[] = new PassageQuestionSnapshot($id + count($questions), QuestionType::from($type));
            }
        }

        return $this->passages[] = new PublishedPassageSnapshot(
            examId: $id,
            examTitle: "Exam {$id}",
            examVersionId: $id,
            sectionId: $id,
            position: $position,
            title: $title,
            questions: $questions,
        );
    }

    private function practised(PublishedPassageSnapshot $passage, string $at): void
    {
        foreach ($passage->questions as $question) {
            $this->outcome($question->id, $at);
        }
    }

    private function outcome(int $questionId, string $at): void
    {
        QuestionOutcome::factory()->create([
            'learner_id' => $this->learner->id,
            'question_id' => $questionId,
            'occurred_at' => CarbonImmutable::parse($at),
        ]);
    }

    /**
     * @return list<int>
     */
    private function sectionIds(PracticeRecommendation $recommendation): array
    {
        return array_map(fn (RecommendedPassage $passage): int => $passage->sectionId, $recommendation->passages);
    }
}
