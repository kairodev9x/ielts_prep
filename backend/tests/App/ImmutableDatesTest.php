<?php

declare(strict_types=1);

namespace Tests\App;

use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Exam\Models\Exam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// AppServiceProvider: Date::use(CarbonImmutable::class).
final class ImmutableDatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_now_is_immutable(): void
    {
        $this->assertInstanceOf(CarbonImmutable::class, now());
    }

    public function test_model_timestamps_are_immutable(): void
    {
        $exam = Exam::factory()->create();
        $learner = User::query()->findOrFail($exam->learner_id);

        $this->assertInstanceOf(CarbonImmutable::class, $exam->created_at);
        $this->assertInstanceOf(CarbonImmutable::class, $learner->created_at);
    }

    public function test_date_arithmetic_leaves_the_original_alone(): void
    {
        $exam = Exam::factory()->create();
        $createdAt = $exam->created_at;
        $this->assertNotNull($createdAt);

        $later = $createdAt->addHour();

        // A mutable date would return itself, moved by an hour.
        $this->assertTrue($later->greaterThan($createdAt));
    }
}
