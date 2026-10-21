<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\QueryBuilders;

use App\Models\User;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class OwnedByTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{class-string<Exam|ExamVersion|Section|QuestionGroup|Question>, int}>
     */
    public static function models(): iterable
    {
        yield 'exams' => [Exam::class, 1];
        yield 'exam versions' => [ExamVersion::class, 1];
        yield 'sections' => [Section::class, 3];
        yield 'question groups' => [QuestionGroup::class, 8];
        yield 'questions' => [Question::class, 40];
    }

    /**
     * @param  class-string<Exam|ExamVersion|Section|QuestionGroup|Question>  $model
     */
    #[DataProvider('models')]
    public function test_returns_only_the_learners_own_records(string $model, int $perReadingTest): void
    {
        [$learner, $otherLearner] = User::factory()->count(2)->create()->all();
        foreach ([$learner, $otherLearner] as $owner) {
            ExamVersion::factory()
                ->for(Exam::factory()->state(['learner_id' => $owner->id]))
                ->withReadingTest()
                ->create();
        }

        $owned = $model::query()->ownedBy($learner->id)->pluck('learner_id');

        $this->assertCount($perReadingTest, $owned);
        $this->assertSame([$learner->id], $owned->unique()->values()->all());
        $this->assertSame(2 * $perReadingTest, $model::query()->count());
    }

    public function test_qualifies_the_column_so_it_survives_a_join(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        ExamVersion::factory()->withReadingTest()->create();

        $count = Section::query()
            ->join('exam_versions', 'exam_versions.id', '=', 'sections.exam_version_id')
            ->ownedBy($version->learner_id)
            ->count();

        $this->assertSame(3, $count);
    }
}
