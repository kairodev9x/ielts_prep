<?php

declare(strict_types=1);

namespace Domain\Import\Data;

use Domain\Exam\Contracts\Data\ExamDraftData;
use Domain\Exam\Contracts\Data\QuestionDraftData;
use Domain\Exam\Contracts\Data\QuestionGroupDraftData;
use Domain\Exam\Contracts\Data\SectionDraftData;
use Domain\Import\Exceptions\InvalidAiResponse;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\QuestionType;
use Domain\Shared\Enums\Skill;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use LogicException;
use Spatie\LaravelData\Data;
use Throwable;

/**
 * An exam as the AI read it (ADR-0002, ADR-0008). Not yet an exam: Import turns it into
 * an Exam draft, which the learner reviews before publishing.
 */
final class ExtractedExam extends Data
{
    /** Reading has 3 passages, Listening 4 parts. */
    private const int MAX_SECTIONS = 4;

    /**
     * @param  list<ExtractedSection>  $sections
     */
    public function __construct(
        public readonly array $sections,
    ) {}

    /**
     * Validates the decoded JSON the AI returned; nothing invalid gets through.
     *
     * @param  array<mixed>  $response
     *
     * @throws InvalidAiResponse
     */
    public static function fromAiResponse(array $response): self
    {
        // The prompt asks for no sections when the pages are not an IELTS Reading test.
        if (($response['sections'] ?? null) === []) {
            throw InvalidAiResponse::because(['The selected pages do not look like an IELTS Reading test.']);
        }

        $validator = Validator::make($response, [
            'sections' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_SECTIONS],
            'sections.*.title' => ['present', 'nullable', 'string'],
            'sections.*.passage' => ['present', 'nullable', 'string'],
            'sections.*.groups' => ['required', 'array', 'list', 'min:1'],
            'sections.*.groups.*.question_type' => ['required', Rule::enum(QuestionType::class)],
            'sections.*.groups.*.instruction' => ['required', 'string'],
            'sections.*.groups.*.options' => ['present', 'nullable', 'array', 'list'],
            'sections.*.groups.*.options.*.label' => ['required', 'string', 'max:20'],
            'sections.*.groups.*.options.*.text' => ['required', 'string'],
            'sections.*.groups.*.questions' => ['required', 'array', 'list', 'min:1'],
            'sections.*.groups.*.questions.*.number' => ['required', 'integer', 'min:1', 'max:200'],
            'sections.*.groups.*.questions.*.prompt' => ['present', 'nullable', 'string'],
            'sections.*.groups.*.questions.*.options' => ['present', 'nullable', 'array', 'list'],
            'sections.*.groups.*.questions.*.options.*.label' => ['required', 'string', 'max:20'],
            'sections.*.groups.*.questions.*.options.*.text' => ['required', 'string'],
            'sections.*.groups.*.questions.*.accepted_answers' => ['present', 'array', 'list'],
            'sections.*.groups.*.questions.*.accepted_answers.*' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw InvalidAiResponse::because(array_values($validator->errors()->all()));
        }

        try {
            // Not self::from(): laravel-data would route an array back to fromAiResponse().
            $exam = self::factory()->withoutMagicalCreation()->from($validator->validated());
        } catch (Throwable $exception) {
            throw InvalidAiResponse::because([$exception->getMessage()]);
        }

        if (! $exam instanceof self) {
            throw new LogicException('laravel-data built '.get_debug_type($exam).' instead of '.self::class.'.');
        }

        $exam->ensureQuestionNumbersAreUnique();

        return $exam;
    }

    /**
     * The draft Import asks the Exam domain to create (ADR-0002). MVP imports are Reading.
     */
    public function toDraft(int $learnerId, string $title, Module $module): ExamDraftData
    {
        return new ExamDraftData(
            learnerId: $learnerId,
            title: $title,
            module: $module,
            skill: Skill::Reading,
            sections: array_map(fn (ExtractedSection $section): SectionDraftData => new SectionDraftData(
                title: $section->title,
                passage: $section->passage,
                groups: array_map(fn (ExtractedQuestionGroup $group): QuestionGroupDraftData => new QuestionGroupDraftData(
                    questionType: $group->questionType,
                    instruction: $group->instruction,
                    questions: array_map(fn (ExtractedQuestion $question): QuestionDraftData => new QuestionDraftData(
                        number: $question->number,
                        prompt: $question->prompt,
                        options: $question->options,
                        acceptedAnswers: $question->acceptedAnswers,
                    ), $group->questions),
                    options: $group->options,
                ), $section->groups),
            ), $this->sections),
        );
    }

    public function questionCount(): int
    {
        return count($this->questionNumbers());
    }

    /**
     * @throws InvalidAiResponse
     */
    private function ensureQuestionNumbersAreUnique(): void
    {
        $numbers = $this->questionNumbers();
        $duplicates = array_keys(array_filter(array_count_values($numbers), fn (int $count): bool => $count > 1));

        if ($duplicates !== []) {
            throw InvalidAiResponse::because(['Question numbers appear more than once: '.implode(', ', $duplicates).'.']);
        }
    }

    /**
     * @return list<int>
     */
    private function questionNumbers(): array
    {
        $numbers = [];
        foreach ($this->sections as $section) {
            foreach ($section->groups as $group) {
                foreach ($group->questions as $question) {
                    $numbers[] = $question->number;
                }
            }
        }

        return $numbers;
    }
}
