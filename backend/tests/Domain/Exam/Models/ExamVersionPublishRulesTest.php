<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Models;

use Carbon\CarbonImmutable;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\ExamVersionNotPublishable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SPEC US-12 AC5, AC8: publishing is blocked until all 40 questions have an answer and
// no passage or group is left without questions.
final class ExamVersionPublishRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishes_a_complete_draft(): void
    {
        CarbonImmutable::setTestNow('2026-10-22 09:30:00');
        $version = ExamVersion::factory()->withReadingTest()->create();

        $version->publish();

        $stored = ExamVersion::query()->findOrFail($version->id);
        $this->assertInstanceOf(Published::class, $stored->state);
        $this->assertEquals(CarbonImmutable::parse('2026-10-22 09:30:00'), $stored->published_at);
    }

    public function test_lists_every_question_without_an_answer(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->whereIn('number', [17, 3])->update(['answer_key' => null]);

        $problem = $this->publishFailure($version);

        $this->assertSame(40, $problem->questionCount);
        $this->assertSame([3, 17], $problem->questionsWithoutAnswer);
        $this->assertSame('Exam version cannot be published: questions 3, 17 have no answer.', $problem->getMessage());
        $this->assertStillDraft($version);
    }

    public function test_refuses_a_draft_with_missing_questions(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->where('number', 40)->delete();

        $problem = $this->publishFailure($version);

        $this->assertSame(39, $problem->questionCount);
        $this->assertSame(40, $problem->requiredQuestionCount);
        $this->assertSame([], $problem->questionsWithoutAnswer);
        $this->assertStillDraft($version);
    }

    public function test_refuses_a_draft_with_too_many_questions(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $lastGroup = $version->sections->last()?->groups->last();
        $this->assertNotNull($lastGroup);
        Question::factory()->inGroup($lastGroup)->create(['number' => 41]);

        $this->assertSame(41, $this->publishFailure($version)->questionCount);
        $this->assertStillDraft($version);
    }

    public function test_refuses_an_empty_draft(): void
    {
        $version = ExamVersion::factory()->create();

        $problem = $this->publishFailure($version);

        $this->assertSame(0, $problem->questionCount);
        $this->assertStillDraft($version);
    }

    public function test_reports_every_problem_at_once(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->where('number', 40)->delete();
        Question::query()->inVersion($version->id)->where('number', 5)->update(['answer_key' => null]);

        $problem = $this->publishFailure($version);

        $this->assertSame(
            'Exam version cannot be published: it has 39 questions instead of 40; questions 5 have no answer.',
            $problem->getMessage(),
        );
        $this->assertSame([5], $problem->questionsWithoutAnswer);
    }

    public function test_refuses_a_passage_without_questions(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Section::factory()->create(['exam_version_id' => $version->id, 'position' => 4]);

        $problem = $this->publishFailure($version);

        $this->assertSame(40, $problem->questionCount);
        $this->assertSame([4], $problem->emptyPassages);
        $this->assertSame([], $problem->emptyGroups);
        $this->assertSame('Exam version cannot be published: passages 4 have no questions.', $problem->getMessage());
        $this->assertStillDraft($version);
    }

    public function test_refuses_a_group_without_questions(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $second = Section::query()->where('exam_version_id', $version->id)->where('position', 2)->firstOrFail();
        QuestionGroup::factory()->create(['section_id' => $second->id, 'position' => 4]);

        $problem = $this->publishFailure($version);

        $this->assertSame([], $problem->emptyPassages);
        $this->assertSame([['passage' => 2, 'group' => 4]], $problem->emptyGroups);
        $this->assertSame('Exam version cannot be published: groups 2.4 have no questions.', $problem->getMessage());
        $this->assertStillDraft($version);
    }

    public function test_a_passage_with_only_empty_groups_counts_as_empty(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $empty = Section::factory()->create(['exam_version_id' => $version->id, 'position' => 4]);
        QuestionGroup::factory()->create(['section_id' => $empty->id, 'position' => 1]);

        $problem = $this->publishFailure($version);

        $this->assertSame([4], $problem->emptyPassages);
        $this->assertSame([['passage' => 4, 'group' => 1]], $problem->emptyGroups);
    }

    public function test_ignores_problems_in_other_versions(): void
    {
        $other = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($other->id)->update(['answer_key' => null]);
        $version = ExamVersion::factory()->withReadingTest()->create();

        $version->publish();

        $this->assertInstanceOf(Published::class, $version->state);
    }

    public function test_cannot_publish_a_version_twice(): void
    {
        CarbonImmutable::setTestNow('2026-10-22 09:30:00');
        $version = ExamVersion::factory()->withReadingTest()->create();
        $version->publish();
        CarbonImmutable::setTestNow('2026-10-23 10:00:00');

        try {
            $version->publish();
            $this->fail('Publishing twice should throw.');
        } catch (ExamVersionAlreadyPublished $exception) {
            $this->assertSame("Exam version [{$version->id}] is already published.", $exception->getMessage());
        }

        $this->assertEquals(
            CarbonImmutable::parse('2026-10-22 09:30:00'),
            ExamVersion::query()->findOrFail($version->id)->published_at,
        );
    }

    private function publishFailure(ExamVersion $version): ExamVersionNotPublishable
    {
        try {
            $version->publish();
        } catch (ExamVersionNotPublishable $exception) {
            return $exception;
        }

        $this->fail('Publishing should have been refused.');
    }

    private function assertStillDraft(ExamVersion $version): void
    {
        $this->assertInstanceOf(Draft::class, $version->state);

        $stored = ExamVersion::query()->findOrFail($version->id);
        $this->assertInstanceOf(Draft::class, $stored->state);
        $this->assertNull($stored->published_at);
    }
}
