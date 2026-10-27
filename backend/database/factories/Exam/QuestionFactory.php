<?php

declare(strict_types=1);

namespace Database\Factories\Exam;

use Domain\Exam\Models\Question;
use Domain\Exam\Models\QuestionGroup;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
final class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'question_group_id' => QuestionGroup::factory(),
            'learner_id' => fn (array $attributes): int => QuestionGroup::query()->whereKey($attributes['question_group_id'])->firstOrFail()->learner_id,
            'number' => 1,
            'prompt' => fake()->sentence(10),
            'options' => null,
            'answer_key' => new AnswerKey(['TRUE']),
        ];
    }

    /**
     * A question of the group, with options and an answer that fit the group's type
     * and the word limit of its instruction.
     */
    public function inGroup(QuestionGroup $group): static
    {
        $options = $group->question_type === QuestionType::MultipleChoice
            ? array_map(
                fn (string $label): array => ['label' => $label, 'text' => rtrim(fake()->sentence(6), '.')],
                range('A', 'D'),
            )
            : null;

        return $this->state([
            'question_group_id' => $group->id,
            'learner_id' => $group->learner_id,
            'options' => $options,
            'answer_key' => fn (array $attributes): AnswerKey => new AnswerKey(
                [self::answerFor($group->question_type, $options ?? $group->options, $attributes['number'])],
                WordLimit::fromInstruction($group->instruction),
            ),
        ]);
    }

    /**
     * @param  list<array{label: string, text: string}>|null  $options
     */
    private static function answerFor(QuestionType $type, ?array $options, mixed $number): string
    {
        // "Choose TWO" needs a different letter per question: consecutive numbers never share one.
        if ($type === QuestionType::MultipleChoiceMulti && $options !== null && $options !== [] && is_int($number)) {
            $labels = array_column($options, 'label');

            return $labels[$number % count($labels)];
        }

        if ($options !== null && $options !== []) {
            return collect(array_column($options, 'label'))->random();
        }

        return match ($type) {
            QuestionType::TrueFalseNotGiven => collect(['TRUE', 'FALSE', 'NOT GIVEN'])->random(),
            QuestionType::YesNoNotGiven => collect(['YES', 'NO', 'NOT GIVEN'])->random(),
            QuestionType::MatchingInformation => collect(range('A', 'G'))->random(),
            default => fake()->word(),
        };
    }
}
