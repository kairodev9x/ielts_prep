<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\QueryBuilders;

use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class QuestionQueryBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_in_version_returns_the_questions_of_that_version_only(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $other = ExamVersion::factory()->withReadingTest()->create();

        $ids = Question::query()->inVersion($version->id)->pluck('id')->sort()->values()->all();

        $expected = $version->sections
            ->flatMap(fn (Section $section) => $section->groups)
            ->flatMap(fn (QuestionGroup $group) => $group->questions)
            ->pluck('id')->sort()->values()->all();
        $this->assertCount(40, $ids);
        $this->assertSame($expected, $ids);
        $this->assertCount(40, Question::query()->inVersion($other->id)->get());
    }

    public function test_in_version_chains_with_owned_by(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $this->assertCount(40, Question::query()->ownedBy($version->learner_id)->inVersion($version->id)->get());
        $this->assertCount(0, Question::query()->ownedBy($version->learner_id + 1)->inVersion($version->id)->get());
    }
}
