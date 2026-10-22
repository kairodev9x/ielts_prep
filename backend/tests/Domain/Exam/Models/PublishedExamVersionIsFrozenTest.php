<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Models;

use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Models\ExamVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// ADR-0003: the model itself refuses changes to a published version.
final class PublishedExamVersionIsFrozenTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_version_cannot_be_saved_with_changes(): void
    {
        $version = ExamVersion::factory()->published()->create(['number' => 1]);

        $version->number = 2;

        $this->expectException(ExamVersionAlreadyPublished::class);

        $version->save();
    }

    public function test_a_draft_version_can_be_saved(): void
    {
        $version = ExamVersion::factory()->create(['number' => 1]);

        $version->number = 2;
        $version->save();

        $this->assertSame(2, ExamVersion::query()->findOrFail($version->id)->number);
    }
}
