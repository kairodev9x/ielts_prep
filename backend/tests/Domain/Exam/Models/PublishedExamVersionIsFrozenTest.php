<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Models;

use Closure;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\ValueObjects\AnswerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// ADR-0003: the models themselves refuse any change to a published version's content.
final class PublishedExamVersionIsFrozenTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_version_cannot_be_saved_with_changes(): void
    {
        $version = ExamVersion::factory()->published()->create(['number' => 1]);

        $version->number = 2;

        $this->expectException(ExamVersionAlreadyPublished::class);

        $version->save();
    }

    public function test_a_draft_version_can_be_saved(): void
    {
        $version = ExamVersion::factory()->create(['number' => 1]);

        $version->number = 2;
        $version->save();

        $this->assertSame(2, ExamVersion::query()->findOrFail($version->id)->number);
    }

    /**
     * @return iterable<string, array{Closure(ExamVersion): mixed}>
     */
    public static function changes(): iterable
    {
        yield 'edit a section' => [function (ExamVersion $version): void {
            $section = $version->sections()->firstOrFail();
            $section->passage = 'Changed.';
            $section->save();
        }];
        yield 'add a section' => [fn (ExamVersion $version) => Section::factory()->create([
            'exam_version_id' => $version->id,
            'position' => 4,
        ])];
        yield 'delete a section' => [fn (ExamVersion $version) => $version->sections()->firstOrFail()->delete()];

        yield 'edit a group' => [function (ExamVersion $version): void {
            $group = self::firstGroupOf($version);
            $group->instruction = 'Changed.';
            $group->save();
        }];
        yield 'add a group' => [fn (ExamVersion $version) => QuestionGroup::factory()->create([
            'section_id' => $version->sections()->firstOrFail()->id,
            'position' => 9,
        ])];
        yield 'delete a group' => [fn (ExamVersion $version) => self::firstGroupOf($version)->delete()];

        yield 'edit a question' => [function (ExamVersion $version): void {
            $question = self::firstQuestionOf($version);
            $question->answer_key = new AnswerKey(['changed']);
            $question->save();
        }];
        yield 'add a question' => [fn (ExamVersion $version) => Question::factory()->inGroup(self::firstGroupOf($version))->create(['number' => 41])];
        yield 'delete a question' => [fn (ExamVersion $version) => self::firstQuestionOf($version)->delete()];
        yield 'move a question to a draft' => [function (ExamVersion $version): void {
            $question = self::firstQuestionOf($version);
            $question->question_group_id = self::firstGroupOf(ExamVersion::factory()->withReadingTest()->create())->id;
            $question->number = 99; // numbers are unique within a group
            $question->save();
        }];
    }

    /**
     * @param  Closure(ExamVersion): void  $change
     */
    #[DataProvider('changes')]
    public function test_the_content_of_a_published_version_cannot_change(Closure $change): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();
        $before = $this->contentOf($version);

        try {
            $change($version);
            $this->fail('The change should have been refused.');
        } catch (ExamVersionAlreadyPublished $exception) {
            $this->assertSame("Exam version [{$version->id}] is already published.", $exception->getMessage());
        }

        $this->assertSame($before, $this->contentOf($version));
    }

    /**
     * @param  Closure(ExamVersion): void  $change
     */
    #[DataProvider('changes')]
    public function test_the_content_of_a_draft_can_change(Closure $change): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $before = $this->contentOf($version);

        $change($version);

        $this->assertNotSame($before, $this->contentOf($version));
    }

    public function test_moving_a_question_into_a_published_version_is_refused(): void
    {
        $published = ExamVersion::factory()->withReadingTest()->published()->create();
        $question = self::firstQuestionOf(ExamVersion::factory()->withReadingTest()->create());

        $question->question_group_id = self::firstGroupOf($published)->id;

        $this->expectException(ExamVersionAlreadyPublished::class);

        $question->save();
    }

    private static function firstGroupOf(ExamVersion $version): QuestionGroup
    {
        return $version->sections()->firstOrFail()->groups()->firstOrFail();
    }

    private static function firstQuestionOf(ExamVersion $version): Question
    {
        return self::firstGroupOf($version)->questions()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function contentOf(ExamVersion $version): array
    {
        $sections = Section::query()->where('exam_version_id', $version->id)->orderBy('id')->get();
        $groups = QuestionGroup::query()->whereIn('section_id', $sections->pluck('id'))->orderBy('id')->get();
        $questions = Question::query()->inVersion($version->id)->orderBy('id')->get();

        return [
            'sections' => $sections->map->only('id', 'position', 'passage')->all(),
            'groups' => $groups->map->only('id', 'instruction')->all(),
            'questions' => $questions->map(fn (Question $question): array => [$question->id, $question->answer_key?->toArray()])->all(),
        ];
    }
}
