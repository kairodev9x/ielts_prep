<?php

declare(strict_types=1);

namespace Tests\App\Exam;

use App\Models\User;
use Domain\Exam\Models\Exam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// SPEC US-13 AC1–AC2.
final class StartBlankExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->postJson('/api/exams', ['title' => 'My own test', 'module' => 'academic'])->assertUnauthorized();
    }

    public function test_creates_a_draft_with_three_empty_passages(): void
    {
        $learner = User::factory()->create();

        $response = $this->actingAs($learner, 'sanctum')
            ->postJson('/api/exams', ['title' => 'My own test', 'module' => 'general_training'])
            ->assertCreated()
            ->assertJsonPath('data.number', 1)
            ->assertJsonPath('data.state', 'draft')
            ->assertJsonPath('data.title', 'My own test')
            ->assertJsonPath('data.module', 'general_training')
            ->assertJsonPath('data.skill', 'reading')
            ->assertJsonCount(3, 'data.sections')
            ->assertJsonPath('data.sections.0.position', 1)
            ->assertJsonPath('data.sections.0.passage', null)
            ->assertJsonPath('data.sections.2.groups', []);

        $exam = Exam::query()->sole();
        $this->assertSame($exam->id, $response->json('data.examId'));
        $this->assertSame($learner->id, $exam->learner_id);

        $this->getJson('/api/exams')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'My own test')
            ->assertJsonPath('data.0.draftVersionId', $response->json('data.id'));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'no title' => [['module' => 'academic'], 'title'],
            'blank title' => [['title' => '   ', 'module' => 'academic'], 'title'],
            'title too long' => [['title' => str_repeat('a', 256), 'module' => 'academic'], 'title'],
            'no module' => [['title' => 'My own test'], 'module'],
            'unknown module' => [['title' => 'My own test', 'module' => 'ielts_life_skills'], 'module'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_422(array $input, string $field): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/exams', $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, Exam::query()->count());
    }
}
