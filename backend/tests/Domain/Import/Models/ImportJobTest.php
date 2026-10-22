<?php

declare(strict_types=1);

namespace Tests\Domain\Import\Models;

use App\Models\User;
use Domain\Import\Models\ImportJob;
use Domain\Import\Models\SourceDocument;
use Domain\Import\States\Failed;
use Domain\Import\States\Succeeded;
use Domain\Import\States\Uploaded;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class ImportJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_import_is_uploaded(): void
    {
        $importJob = ImportJob::factory()->create();

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertInstanceOf(Uploaded::class, $stored->state);
        $this->assertSame(Module::Academic, $stored->module);
        $this->assertNull($stored->exam_version_id);
    }

    public function test_stores_each_page_range_in_two_columns(): void
    {
        $importJob = ImportJob::factory()->create([
            'question_pages' => new PageRange(18, 31),
            'answer_pages' => new PageRange(130, 131),
        ]);

        $row = DB::table('import_jobs')->where('id', $importJob->id)->first();
        $this->assertNotNull($row);
        $this->assertEquals([18, 31, 130, 131], [$row->question_page_from, $row->question_page_to, $row->answer_page_from, $row->answer_page_to]);

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertTrue($stored->question_pages->equals(new PageRange(18, 31)));
        $this->assertTrue($stored->answer_pages?->equals(new PageRange(130, 131)));
    }

    public function test_answer_pages_are_optional(): void
    {
        $importJob = ImportJob::factory()->create(['answer_pages' => null]);

        $stored = ImportJob::query()->findOrFail($importJob->id);
        $this->assertNull($stored->answer_pages);
        $this->assertSame(14, $stored->selectedPageCount());
    }

    public function test_counts_every_selected_page(): void
    {
        $importJob = ImportJob::factory()->make([
            'question_pages' => new PageRange(18, 31),
            'answer_pages' => new PageRange(130, 131),
        ]);

        $this->assertSame(16, $importJob->selectedPageCount());
    }

    public function test_page_ranges_must_be_page_range_objects(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ImportJob::factory()->create(['question_pages' => [18, 31]]);
    }

    public function test_finished_imports_keep_their_outcome(): void
    {
        $succeeded = ImportJob::factory()->succeeded(examVersionId: 42)->create();
        $failed = ImportJob::factory()->failed('Not an IELTS Reading test.')->create();

        $storedSuccess = ImportJob::query()->findOrFail($succeeded->id);
        $this->assertInstanceOf(Succeeded::class, $storedSuccess->state);
        $this->assertSame(42, $storedSuccess->exam_version_id);
        $this->assertSame(48_000, $storedSuccess->input_tokens);

        $storedFailure = ImportJob::query()->findOrFail($failed->id);
        $this->assertInstanceOf(Failed::class, $storedFailure->state);
        $this->assertSame('Not an IELTS Reading test.', $storedFailure->failure_reason);
    }

    public function test_has_one_source_document_of_the_same_learner(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->create();

        $document = $importJob->sourceDocument;
        $this->assertNotNull($document);
        $this->assertSame($importJob->learner_id, $document->learner_id);
        $this->assertSame($importJob->id, $document->importJob->id);
    }

    public function test_an_import_has_at_most_one_source_document(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->create();

        $this->expectException(QueryException::class);

        SourceDocument::factory()->for($importJob)->create();
    }

    public function test_deleting_an_import_deletes_its_source_document_record(): void
    {
        $importJob = ImportJob::factory()->withSourceDocument()->create();

        $importJob->delete();

        $this->assertSame(0, SourceDocument::query()->count());
    }

    public function test_owned_by_returns_only_the_learners_imports(): void
    {
        [$learner, $other] = User::factory()->count(2)->create()->all();
        ImportJob::factory()->withSourceDocument()->count(2)->create(['learner_id' => $learner->id]);
        ImportJob::factory()->withSourceDocument()->create(['learner_id' => $other->id]);

        $this->assertSame(2, ImportJob::query()->ownedBy($learner->id)->count());
        $this->assertSame(2, SourceDocument::query()->ownedBy($learner->id)->count());
        $this->assertSame(1, SourceDocument::query()->ownedBy($other->id)->count());
    }
}
