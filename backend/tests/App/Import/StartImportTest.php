<?php

declare(strict_types=1);

namespace Tests\App\Import;

use App\Models\User;
use Domain\Import\Jobs\ExtractExamJob;
use Domain\Import\Models\ImportJob;
use Domain\Import\States\Uploaded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// SPEC US-10. Pages are counted by the real qpdf.
final class StartImportTest extends TestCase
{
    use RefreshDatabase;

    private const string PDF = __DIR__.'/../../Fixtures/public/five-pages.pdf';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
    }

    public function test_guest_gets_401(): void
    {
        $this->post('/api/imports', $this->form(), ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_uploads_a_pdf_and_queues_the_extraction(): void
    {
        $learner = User::factory()->create();

        $response = $this->actingAs($learner, 'sanctum')
            ->post('/api/imports', $this->form(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Cambridge 18 – Test 1')
            ->assertJsonPath('data.module', 'general_training')
            ->assertJsonPath('data.status', 'uploaded')
            ->assertJsonPath('data.fileName', 'cambridge-18.pdf')
            ->assertJsonPath('data.questionPages', ['from' => 1, 'to' => 3])
            ->assertJsonPath('data.answerPages', ['from' => 5, 'to' => 5])
            ->assertJsonPath('data.failureCode', null)
            ->assertJsonPath('data.examVersionId', null)
            ->assertJsonPath('data.inputTokens', null);

        $importJob = ImportJob::query()->ownedBy($learner->id)->sole();
        $response->assertJsonPath('data.id', $importJob->id);
        $this->assertInstanceOf(Uploaded::class, $importJob->state);
        Queue::assertPushed(ExtractExamJob::class);
    }

    public function test_answer_pages_are_optional(): void
    {
        $form = $this->form();
        unset($form['answerPages']);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/imports', $form, ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.answerPages', null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidForms(): iterable
    {
        yield 'no file' => [['file' => null], 'file'];
        yield 'not a PDF' => [['file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], 'file'];
        yield 'over 50 MB' => [['file' => UploadedFile::fake()->create('big.pdf', 50 * 1024 + 1, 'application/pdf')], 'file'];
        yield 'no title' => [['title' => ''], 'title'];
        yield 'unknown module' => [['module' => 'ielts_life_skills'], 'module'];
        yield 'no question pages' => [['questionPages' => null], 'questionPages'];
        yield 'page 0' => [['questionPages' => ['from' => 0, 'to' => 3]], 'questionPages.from'];
        yield 'range ending before it starts' => [['questionPages' => ['from' => 3, 'to' => 2]], 'questionPages.to'];
        yield 'answer range without its end' => [['answerPages' => ['from' => 5]], 'answerPages.to'];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidForms')]
    public function test_an_invalid_form_gets_422(array $overrides, string $field): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/imports', [...$this->form(), ...$overrides], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, ImportJob::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_pages_outside_the_document_get_422_with_the_page_count(): void
    {
        $form = [...$this->form(), 'questionPages' => ['from' => 1, 'to' => 3], 'answerPages' => ['from' => 4, 'to' => 6]];

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/imports', $form, ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_import')
            ->assertJsonPath('error.details.pageCount', 5);

        $this->assertSame(0, ImportJob::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_overlapping_pages_get_422(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/imports', [...$this->form(), 'answerPages' => ['from' => 3, 'to' => 4]], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_import');
    }

    /**
     * @return array<string, mixed>
     */
    private function form(): array
    {
        $contents = file_get_contents(self::PDF);
        $this->assertIsString($contents);

        return [
            'file' => UploadedFile::fake()->createWithContent('cambridge-18.pdf', $contents),
            'title' => 'Cambridge 18 – Test 1',
            'module' => 'general_training',
            'questionPages' => ['from' => 1, 'to' => 3],
            'answerPages' => ['from' => 5, 'to' => 5],
        ];
    }
}
