<?php

declare(strict_types=1);

namespace Tests\App\Auth;

use App\Models\User;
use Domain\Assessment\Models\WritingSubmission;
use Domain\Exam\Models\Exam;
use Domain\Exam\Models\ExamVersion;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\LearnerProfile\Models\CriterionMastery;
use Domain\LearnerProfile\Models\CriterionOutcome;
use Domain\LearnerProfile\Models\LearnerProfile;
use Domain\LearnerProfile\Models\QuestionOutcome;
use Domain\LearnerProfile\Models\QuestionTypeMastery;
use Domain\Practice\Models\Attempt;
use Domain\Practice\Models\AttemptAnswer;
use Domain\Shared\Enums\WritingCriterion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** SPEC US-04, ADR-0020: deleting an account erases everything its learner owns. */
final class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_delete_an_account(): void
    {
        $this->deleteJson('/api/user', ['password' => 'secret'])->assertUnauthorized();
    }

    public function test_every_learner_table_is_covered_by_the_seed_below(): void
    {
        Storage::fake('local');
        $learner = User::factory()->create();
        $this->seedEverything($learner);

        foreach ($this->learnerTables() as $table) {
            $this->assertGreaterThan(0, $this->rowsOf($table, $learner), "The seed has no [{$table}] row: add one so deletion is tested there.");
        }
    }

    public function test_wrong_password_deletes_nothing(): void
    {
        Storage::fake('local');
        $learner = User::factory()->create(['password' => 'right-secret']);
        $this->seedEverything($learner);

        $this->actingAs($learner)
            ->deleteJson('/api/user', ['password' => 'wrong-secret'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertAuthenticatedAs($learner);
        $this->assertDatabaseHas('users', ['id' => $learner->id]);
        $this->assertGreaterThan(0, $this->rowsOf('exams', $learner));
    }

    public function test_account_and_all_its_data_are_deleted(): void
    {
        Storage::fake('local');
        $learner = User::factory()->create(['email' => 'leaving@example.com', 'password' => 'right-secret']);
        $other = User::factory()->create();
        $pdfs = $this->seedEverything($learner);
        $this->seedEverything($other);

        // From the SPA (a stateful request), so the session is ended too.
        $this->actingAs($learner)
            ->withHeader('Origin', 'http://localhost:5173')
            ->deleteJson('/api/user', ['password' => 'right-secret'])
            ->assertNoContent();

        $this->assertGuest('web');
        $this->assertDatabaseMissing('users', ['id' => $learner->id]);
        foreach ($this->learnerTables() as $table) {
            $this->assertSame(0, $this->rowsOf($table, $learner), "[{$table}] still has rows of the deleted learner.");
            $this->assertGreaterThan(0, $this->rowsOf($table, $other), "[{$table}] lost rows of another learner.");
        }
        foreach ($pdfs as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertCount(1, Storage::disk('local')->allFiles(), 'The other learner keeps their PDF.');
    }

    public function test_email_can_register_again(): void
    {
        $learner = User::factory()->create(['email' => 'leaving@example.com', 'password' => 'right-secret']);

        $this->actingAs($learner)->deleteJson('/api/user', ['password' => 'right-secret'])->assertNoContent();

        $this->postJson('/api/register', [
            'name' => 'Back Again',
            'email' => 'leaving@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertCreated();
    }

    public function test_a_failure_keeps_the_data_and_the_files(): void
    {
        Storage::fake('local');
        $learner = User::factory()->create(['password' => 'right-secret']);
        $pdfs = $this->seedEverything($learner);
        // The user row goes last: failing there means every domain has already erased.
        User::deleting(fn (): never => throw new RuntimeException('The database went away.'));

        $this->actingAs($learner)
            ->deleteJson('/api/user', ['password' => 'right-secret'])
            ->assertServerError();

        $this->assertDatabaseHas('users', ['id' => $learner->id]);
        foreach ($this->learnerTables() as $table) {
            $this->assertGreaterThan(0, $this->rowsOf($table, $learner), "[{$table}] lost rows although the deletion failed.");
        }
        foreach ($pdfs as $path) {
            Storage::disk('local')->assertExists($path);
        }
    }

    /**
     * A record in every learner table, the uploaded PDF included.
     *
     * @return list<string> paths of the PDFs on the local disk
     */
    private function seedEverything(User $learner): array
    {
        $import = ImportJob::factory()->withSourceDocument()->create(['learner_id' => $learner->id]);
        $document = SourceDocument::query()->where('import_job_id', $import->id)->firstOrFail();
        Storage::disk($document->disk)->put($document->path, '%PDF-1.7');

        $exam = Exam::factory()->create(['learner_id' => $learner->id]);
        $version = ExamVersion::factory()->withReadingTest()->published()->create(['exam_id' => $exam->id]);
        $attempt = Attempt::factory()->forVersion($version)->scored()->create();
        AttemptAnswer::factory()->create(['attempt_id' => $attempt->id]);

        $submission = WritingSubmission::factory()->graded()->create(['learner_id' => $learner->id]);

        LearnerProfile::factory()->create(['learner_id' => $learner->id]);
        QuestionOutcome::factory()->create(['learner_id' => $learner->id, 'attempt_id' => $attempt->id]);
        QuestionTypeMastery::factory()->create(['learner_id' => $learner->id]);
        CriterionOutcome::query()->create([
            'learner_id' => $learner->id,
            'submission_id' => $submission->id,
            'criterion' => WritingCriterion::TaskResponse,
            'band' => 6.5,
            'occurred_at' => now(),
        ]);
        CriterionMastery::factory()->create(['learner_id' => $learner->id]);

        return [$document->path];
    }

    /**
     * Every table with a learner_id column, read from the schema so a new one is not missed.
     *
     * @return list<string>
     */
    private function learnerTables(): array
    {
        $tables = array_values(array_filter(
            Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false),
            fn (string $table): bool => Schema::hasColumn($table, 'learner_id'),
        ));
        $this->assertNotEmpty($tables);

        return $tables;
    }

    private function rowsOf(string $table, User $learner): int
    {
        return DB::table($table)->where('learner_id', $learner->id)->count();
    }
}
