<?php

declare(strict_types=1);

namespace Tests\Domain\Exam\Actions;

use Domain\Exam\Actions\PublishExamVersion;
use Domain\Exam\Data\PublishExamVersionData;
use Domain\Exam\Events\ExamPublished;
use Domain\Exam\Exceptions\ExamVersionAlreadyPublished;
use Domain\Exam\Exceptions\ExamVersionNotPublishable;
use Domain\Exam\Models\ExamVersion;
use Domain\Exam\Models\Question;
use Domain\Exam\States\Draft;
use Domain\Exam\States\Published;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class PublishExamVersionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ExamPublished::class]);
    }

    public function test_publishes_the_learners_complete_draft_and_announces_it(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();

        $published = $this->publish($version->learner_id, $version->id);

        $this->assertInstanceOf(Published::class, $published->state);
        $this->assertInstanceOf(Published::class, ExamVersion::query()->findOrFail($version->id)->state);
        Event::assertDispatched(
            ExamPublished::class,
            fn (ExamPublished $event): bool => $event->learnerId === $version->learner_id
                && $event->examId === $version->exam_id
                && $event->examVersionId === $version->id,
        );
    }

    public function test_an_incomplete_draft_is_not_published(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        Question::query()->inVersion($version->id)->where('number', 12)->update(['answer_key' => null]);

        try {
            $this->publish($version->learner_id, $version->id);
            $this->fail('An incomplete draft should not be published.');
        } catch (ExamVersionNotPublishable $exception) {
            $this->assertSame([12], $exception->questionsWithoutAnswer);
        }

        $this->assertInstanceOf(Draft::class, ExamVersion::query()->findOrFail($version->id)->state);
        Event::assertNotDispatched(ExamPublished::class);
    }

    public function test_a_published_version_is_not_published_again(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->published()->create();

        $this->expectException(ExamVersionAlreadyPublished::class);

        try {
            $this->publish($version->learner_id, $version->id);
        } finally {
            Event::assertNotDispatched(ExamPublished::class);
        }
    }

    public function test_cannot_publish_another_learners_draft(): void
    {
        $version = ExamVersion::factory()->withReadingTest()->create();
        $other = ExamVersion::factory()->create();

        try {
            $this->publish($other->learner_id, $version->id);
            $this->fail('Another learner should not find the version.');
        } catch (ModelNotFoundException) {
            $this->assertInstanceOf(Draft::class, ExamVersion::query()->findOrFail($version->id)->state);
        }

        Event::assertNotDispatched(ExamPublished::class);
    }

    private function publish(int $learnerId, int $versionId): ExamVersion
    {
        return app(PublishExamVersion::class)->execute(new PublishExamVersionData($learnerId, $versionId));
    }
}
