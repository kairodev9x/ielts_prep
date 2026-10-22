<?php

declare(strict_types=1);

namespace Database\Factories\Exam;

use Carbon\CarbonImmutable;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamVersion>
 */
final class ExamVersionFactory extends Factory
{
    /**
     * Question types and counts per passage of a typical Academic Reading test:
     * 13 + 13 + 14 = 40 questions, numbered across the whole test.
     */
    private const array READING_TEST_LAYOUT = [
        [[QuestionType::TrueFalseNotGiven, 7], [QuestionType::SentenceCompletion, 6]],
        [[QuestionType::MatchingHeadings, 6], [QuestionType::MultipleChoiceMulti, 2], [QuestionType::SummaryCompletion, 5]],
        [[QuestionType::MultipleChoice, 4], [QuestionType::YesNoNotGiven, 5], [QuestionType::MatchingSentenceEndings, 5]],
    ];

    protected $model = ExamVersion::class;

    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'learner_id' => fn (array $attributes): int => Exam::query()->whereKey($attributes['exam_id'])->firstOrFail()->learner_id,
            'number' => 1,
            'state' => new Draft,
            'published_at' => null,
        ];
    }

    /**
     * Publishes once created. Content cannot be added to a published version, so chain
     * it after withReadingTest(). Skips the 40-question rule of ExamVersion::publish().
     */
    public function published(): static
    {
        return $this->afterCreating(function (ExamVersion $version): void {
            $version->state = new Published;
            $version->published_at = CarbonImmutable::now();
            $version->save();
        });
    }

    /**
     * Fill the version with a full Reading test: 3 passages, 40 answered questions.
     */
    public function withReadingTest(): static
    {
        return $this->afterCreating(function (ExamVersion $version): void {
            $number = 1;

            foreach (self::READING_TEST_LAYOUT as $sectionIndex => $groups) {
                $section = Section::factory()->create([
                    'exam_version_id' => $version->id,
                    'learner_id' => $version->learner_id,
                    'position' => $sectionIndex + 1,
                ]);

                foreach ($groups as $groupIndex => [$type, $count]) {
                    $group = QuestionGroup::factory()->ofType($type)->create([
                        'section_id' => $section->id,
                        'learner_id' => $version->learner_id,
                        'position' => $groupIndex + 1,
                    ]);

                    for ($i = 0; $i < $count; $i++) {
                        Question::factory()->inGroup($group)->create(['number' => $number++]);
                    }
                }
            }
        });
    }
}
