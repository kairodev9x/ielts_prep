<?php

declare(strict_types=1);

namespace Tests\App\Security;

use App\Models\User;
use Closure;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Exam\Models\ExamVersion;
use Domain\Import\Models\ImportJob;
use Domain\Practice\Models\Attempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Another learner's record answers exactly like a record that does not exist (SPEC §8),
 * so an id never reveals that something is there.
 */
final class ForeignRecordTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  Closure(): (ExamVersion|ImportJob|Attempt|WritingSubmission)  $create
     */
    #[DataProvider('records')]
    public function test_another_learners_record_looks_missing(Closure $create, string $path): void
    {
        $record = $create();
        $stranger = User::factory()->create();

        $foreign = $this->actingAs($stranger, 'sanctum')->getJson(sprintf($path, $record->id));
        $missing = $this->actingAs($stranger, 'sanctum')->getJson(sprintf($path, 999999));

        $foreign->assertNotFound();
        $missing->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->assertSame($missing->json(), $foreign->json());
    }

    /**
     * @return iterable<string, array{Closure(): (ExamVersion|ImportJob|Attempt|WritingSubmission), string}>
     */
    public static function records(): iterable
    {
        yield 'exam version' => [fn (): ExamVersion => ExamVersion::factory()->create(), '/api/exam-versions/%d'];
        yield 'import' => [fn (): ImportJob => ImportJob::factory()->create(), '/api/imports/%d'];
        yield 'attempt' => [fn (): Attempt => Attempt::factory()->create(), '/api/attempts/%d'];
        yield 'writing submission' => [fn (): WritingSubmission => WritingSubmission::factory()->create(), '/api/writing-submissions/%d'];
    }
}
