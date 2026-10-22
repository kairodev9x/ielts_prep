<?php

declare(strict_types=1);

namespace Tests\Domain\Shared\ValueObjects\Casts;

use Domain\Exam\Models\Question;
use Domain\Shared\ValueObjects\AnswerKey;
use Domain\Shared\ValueObjects\WordLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class AnswerKeyCastTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_and_reads_back_an_answer_key(): void
    {
        $key = new AnswerKey(['15 March', 'March 15'], new WordLimit(1, true));

        $question = Question::factory()->create(['answer_key' => $key]);

        $stored = $question->fresh()?->answer_key;
        $this->assertInstanceOf(AnswerKey::class, $stored);
        $this->assertTrue($stored->equals($key));
    }

    public function test_stores_the_documented_json_shape(): void
    {
        $question = Question::factory()->create(['answer_key' => new AnswerKey(['café'], new WordLimit(1, false))]);

        $raw = DB::table('questions')->where('id', $question->id)->value('answer_key');

        $this->assertIsString($raw);
        $this->assertSame(
            ['accepted' => ['café'], 'word_limit' => ['max_words' => 1, 'allows_number' => false]],
            json_decode($raw, true),
        );
    }

    public function test_stores_a_key_without_a_word_limit(): void
    {
        $question = Question::factory()->create(['answer_key' => new AnswerKey(['NOT GIVEN'])]);

        $this->assertNull($question->fresh()?->answer_key?->wordLimit);
    }

    public function test_a_question_may_have_no_answer_key_yet(): void
    {
        $question = Question::factory()->create(['answer_key' => null]);

        $this->assertNull($question->fresh()?->answer_key);
    }

    public function test_rejects_anything_but_an_answer_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Question::factory()->create(['answer_key' => ['accepted' => ['TRUE']]]);
    }
}
