<?php

declare(strict_types=1);

namespace Tests\Support\Ai;

use Domain\Assessment\Data\EssayToGrade;
use Domain\Assessment\Grading\EssayGrader;
use Domain\Shared\Enums\WritingCriterion;
use Support\Ai\MockEssayGrader;
use Tests\TestCase;

final class MockEssayGraderTest extends TestCase
{
    public function test_tests_get_the_mock(): void
    {
        $this->assertInstanceOf(MockEssayGrader::class, app(EssayGrader::class));
    }

    public function test_grades_any_essay_through_the_real_validation(): void
    {
        $essay = 'Many people say "public transport" is the future. I partly agree.';

        $result = app(EssayGrader::class)->grade(new EssayToGrade('Prompt', $essay, 11));

        $this->assertSame('6.5', (string) $result->scores->overallBand());
        $issue = $result->scores->for(WritingCriterion::TaskResponse)->issues[0];
        $this->assertSame('Many people say "public transport" is', $issue->excerpt);
        $this->assertSame('mock', $result->usage->model);
    }
}
