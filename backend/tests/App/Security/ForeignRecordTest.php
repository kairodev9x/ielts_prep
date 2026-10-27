<?php

declare(strict_types=1);

namespace Tests\App\Security;

use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Exam\Models\ExamVersion;
use Domain\Import\Models\ImportJob;
use Domain\Practice\Models\Attempt;
use Illuminate\Database\Eloquent\Model;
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
     * @param  class-string<Model>  $model
     */
    #[DataProvider('records')]
    public function test_another_learners_record_looks_missing(string $model, string $path): void
    {
        /** @var Model $record */
        $record = $model::factory()->create();
        $stranger = User::factory()->create();

        $foreign = $this->actingAs($stranger, 'sanctum')->getJson(sprintf($path, $record->getKey()));
        $missing = $this->actingAs($stranger, 'sanctum')->getJson(sprintf($path, 999999));

        $foreign->assertNotFound();
        $missing->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->assertSame($missing->json(), $foreign->json());
    }

    /**
     * @return iterable<string, array{class-string<Model>, string}>
     */
    public static function records(): iterable
    {
        yield 'exam version' => [ExamVersion::class, '/api/exam-versions/%d'];
        yield 'import' => [ImportJob::class, '/api/imports/%d'];
        yield 'attempt' => [Attempt::class, '/api/attempts/%d'];
        yield 'writing submission' => [WritingSubmission::class, '/api/writing-submissions/%d'];
    }
}
