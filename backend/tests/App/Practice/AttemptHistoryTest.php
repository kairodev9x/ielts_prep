<?php

declare(strict_types=1);

namespace Tests\App\Practice;

use App\Learner\Controllers\ListAttemptsController;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\Practice\AttemptFactory;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Section;
use Domain\Practice\Models\Attempt;
use Domain\Shared\ValueObjects\Band;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

// SPEC US-34 (S-32).
final class AttemptHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/attempts')->assertUnauthorized();
    }

    public function test_lists_scored_attempts_latest_first_with_exam_and_passage(): void
    {
        $version = $this->publishedVersion('Cambridge 18 – Test 1');
        $section = Section::query()->where('exam_version_id', $version->id)->where('position', 2)->firstOrFail();
        $older = $this->scoredAt('2026-10-20 09:00:00', Attempt::factory()->forVersion($version)->practice($section->id)->scored(9, 13, null));
        $newer = $this->scoredAt('2026-10-21 09:00:00', Attempt::factory()->forVersion($version)->scored(31, 40, new Band(7.0)));
        Attempt::factory()->forVersion($version)->create();
        $this->scoredAt('2026-10-22 09:00:00', Attempt::factory()->scored());

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson('/api/attempts')
            ->assertOk()
            ->assertExactJson(['data' => [
                'attempts' => [
                    [
                        'id' => $newer->id,
                        'examId' => $version->exam_id,
                        'examTitle' => 'Cambridge 18 – Test 1',
                        'mode' => 'test',
                        'sectionPosition' => null,
                        'sectionTitle' => null,
                        'rawScore' => 31,
                        'questionCount' => 40,
                        'band' => 7.0,
                        'submittedAt' => '2026-10-21T09:00:00+00:00',
                    ],
                    [
                        'id' => $older->id,
                        'examId' => $version->exam_id,
                        'examTitle' => 'Cambridge 18 – Test 1',
                        'mode' => 'practice',
                        'sectionPosition' => 2,
                        'sectionTitle' => $section->title,
                        'rawScore' => 9,
                        'questionCount' => 13,
                        'band' => null,
                        'submittedAt' => '2026-10-20T09:00:00+00:00',
                    ],
                ],
                'nextPage' => null,
            ]]);
    }

    public function test_attempts_on_an_archived_exam_stay_in_the_history(): void
    {
        $version = $this->publishedVersion('Archived test');
        $attempt = $this->scoredAt('2026-10-20 09:00:00', Attempt::factory()->forVersion($version)->scored());
        Exam::query()->findOrFail($version->exam_id)->forceFill(['archived_at' => now()])->save();

        $this->actingAs($this->ownerOf($version), 'sanctum')
            ->getJson('/api/attempts')
            ->assertJsonPath('data.attempts.0.id', $attempt->id)
            ->assertJsonPath('data.attempts.0.examTitle', 'Archived test');
    }

    public function test_filters_by_exam_across_its_versions_and_by_mode(): void
    {
        $first = $this->publishedVersion('Exam A');
        $second = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $first->exam_id, 'number' => 2]);
        $other = ExamVersion::factory()->withReadingTest()->published()->create([
            'exam_id' => Exam::factory()->create(['learner_id' => $first->learner_id])->id,
        ]);
        $onFirst = $this->scoredAt('2026-10-20 09:00:00', Attempt::factory()->forVersion($first)->scored());
        $section = Section::query()->where('exam_version_id', $second->id)->firstOrFail();
        $onSecond = $this->scoredAt('2026-10-21 09:00:00', Attempt::factory()->forVersion($second)->practice($section->id)->scored(10, 13, null));
        $this->scoredAt('2026-10-22 09:00:00', Attempt::factory()->forVersion($other)->scored());
        $this->actingAs($this->ownerOf($first), 'sanctum');

        $this->assertSame([$onSecond->id, $onFirst->id], $this->idsOf("/api/attempts?examId={$first->exam_id}"));
        $this->assertSame([$onFirst->id], $this->idsOf("/api/attempts?examId={$first->exam_id}&mode=test"));
        $this->assertSame([$onSecond->id], $this->idsOf('/api/attempts?mode=practice'));
    }

    public function test_another_learners_exam_answers_404(): void
    {
        $theirs = Exam::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/attempts?examId={$theirs->id}")
            ->assertNotFound();
    }

    public function test_pages_of_twenty_with_the_next_page(): void
    {
        $version = $this->publishedVersion('Busy exam');
        $total = ListAttemptsController::PER_PAGE + 1;
        for ($day = 1; $day <= $total; $day++) {
            $this->scoredAt(sprintf('2026-10-%02d 09:00:00', $day), Attempt::factory()->forVersion($version)->scored());
        }
        $this->actingAs($this->ownerOf($version), 'sanctum');

        $this->getJson('/api/attempts')
            ->assertJsonCount(ListAttemptsController::PER_PAGE, 'data.attempts')
            ->assertJsonPath('data.attempts.0.submittedAt', '2026-10-21T09:00:00+00:00')
            ->assertJsonPath('data.nextPage', 2);
        $this->getJson('/api/attempts?page=2')
            ->assertJsonCount(1, 'data.attempts')
            ->assertJsonPath('data.attempts.0.submittedAt', '2026-10-01T09:00:00+00:00')
            ->assertJsonPath('data.nextPage', null);
    }

    public function test_filters_are_validated(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/attempts?mode=drill&page=0&examId=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mode', 'page', 'examId']);
    }

    private function publishedVersion(string $title): ExamVersion
    {
        return ExamVersion::factory()->withReadingTest()->published()->create([
            'exam_id' => Exam::factory()->create(['title' => $title])->id,
        ]);
    }

    private function scoredAt(string $time, AttemptFactory $factory): Attempt
    {
        $at = CarbonImmutable::parse($time);

        return $factory->createOne(['submitted_at' => $at, 'scored_at' => $at]);
    }

    private function ownerOf(ExamVersion $version): User
    {
        return User::query()->findOrFail($version->learner_id);
    }

    /**
     * @return list<int>
     */
    private function idsOf(string $uri): array
    {
        return array_values($this->getJson($uri)->assertOk()->collect('data.attempts')
            ->map(fn (mixed $attempt): int => is_array($attempt) ? Arr::integer($attempt, 'id') : self::fail('An attempt is an object.'))
            ->all());
    }
}
