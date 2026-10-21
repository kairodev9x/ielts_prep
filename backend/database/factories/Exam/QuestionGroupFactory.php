<?php

declare(strict_types=1);

namespace Database\Factories\Exam;

use Domain\Exam\Models\QuestionGroup;
use Domain\Exam\Models\Section;
use Domain\Shared\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionGroup>
 */
final class QuestionGroupFactory extends Factory
{
    private const array ROMAN_NUMERALS = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    protected $model = QuestionGroup::class;

    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'learner_id' => fn (array $attributes): int => Section::query()->whereKey($attributes['section_id'])->firstOrFail()->learner_id,
            'position' => 1,
            'question_type' => QuestionType::TrueFalseNotGiven,
            'instruction' => self::instructionFor(QuestionType::TrueFalseNotGiven),
            'options' => null,
        ];
    }

    /**
     * A group of the given type with a realistic instruction and, where the type needs it, a shared list of options.
     */
    public function ofType(QuestionType $type): static
    {
        return $this->state([
            'question_type' => $type,
            'instruction' => self::instructionFor($type),
            'options' => self::optionsFor($type),
        ]);
    }

    private static function instructionFor(QuestionType $type): string
    {
        return match ($type) {
            QuestionType::TrueFalseNotGiven => 'Do the following statements agree with the information given in the passage? Write TRUE, FALSE or NOT GIVEN.',
            QuestionType::YesNoNotGiven => 'Do the following statements agree with the claims of the writer? Write YES, NO or NOT GIVEN.',
            QuestionType::MultipleChoice => 'Choose the correct letter, A, B, C or D.',
            QuestionType::MultipleChoiceMulti => 'Choose TWO letters, A–E.',
            QuestionType::MatchingHeadings => 'Choose the correct heading for each paragraph from the list of headings below.',
            QuestionType::MatchingInformation => 'Which paragraph contains the following information? Write the correct letter, A–G.',
            QuestionType::MatchingFeatures => 'Match each statement with the correct person, A–E.',
            QuestionType::MatchingSentenceEndings => 'Complete each sentence with the correct ending, A–G.',
            QuestionType::SentenceCompletion => 'Complete the sentences below. Choose NO MORE THAN TWO WORDS from the passage for each answer.',
            QuestionType::SummaryCompletion => 'Complete the summary below. Choose ONE WORD ONLY from the passage for each answer.',
            QuestionType::SummaryCompletionFromList => 'Complete the summary using the list of words, A–I, below.',
            QuestionType::DiagramLabelCompletion => 'Label the diagram below. Choose NO MORE THAN TWO WORDS from the passage for each answer.',
            QuestionType::ShortAnswer => 'Answer the questions below. Choose NO MORE THAN THREE WORDS AND/OR A NUMBER from the passage for each answer.',
        };
    }

    /**
     * @return list<array{label: string, text: string}>|null
     */
    private static function optionsFor(QuestionType $type): ?array
    {
        $labels = match ($type) {
            QuestionType::MatchingHeadings => array_slice(self::ROMAN_NUMERALS, 0, 8),
            QuestionType::MultipleChoiceMulti, QuestionType::MatchingFeatures => range('A', 'E'),
            QuestionType::MatchingSentenceEndings => range('A', 'G'),
            QuestionType::SummaryCompletionFromList => range('A', 'I'),
            default => null,
        };

        if ($labels === null) {
            return null;
        }

        return array_map(
            fn (string $label): array => ['label' => $label, 'text' => rtrim(fake()->sentence(5), '.')],
            $labels,
        );
    }
}
