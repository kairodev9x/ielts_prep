<?php

declare(strict_types=1);

namespace Tests\Domain\Practice\Scoring;

use Domain\Practice\Scoring\BandConverter;
use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BandConverterTest extends TestCase
{
    /**
     * Reference points published on ielts.org, "IELTS scoring in detail".
     *
     * @return iterable<string, array{Module, int, string}>
     */
    public static function ieltsOrgReferencePoints(): iterable
    {
        yield 'Academic 15' => [Module::Academic, 15, '5.0'];
        yield 'Academic 23' => [Module::Academic, 23, '6.0'];
        yield 'Academic 30' => [Module::Academic, 30, '7.0'];
        yield 'Academic 35' => [Module::Academic, 35, '8.0'];
        yield 'General Training 15' => [Module::GeneralTraining, 15, '4.0'];
        yield 'General Training 23' => [Module::GeneralTraining, 23, '5.0'];
        yield 'General Training 30' => [Module::GeneralTraining, 30, '6.0'];
        yield 'General Training 35' => [Module::GeneralTraining, 35, '7.0'];
    }

    #[DataProvider('ieltsOrgReferencePoints')]
    public function test_matches_the_published_reference_points(Module $module, int $rawScore, string $band): void
    {
        $this->assertSame($band, (string) (new BandConverter)->convert($module, Skill::Reading, $rawScore));
    }

    /**
     * @return iterable<string, array{Module, int, string}>
     */
    public static function rowBoundaries(): iterable
    {
        yield 'Academic full marks' => [Module::Academic, 40, '9.0'];
        yield 'Academic 39' => [Module::Academic, 39, '9.0'];
        yield 'Academic 38' => [Module::Academic, 38, '8.5'];
        yield 'Academic 29' => [Module::Academic, 29, '6.5'];
        yield 'Academic 22' => [Module::Academic, 22, '5.5'];
        yield 'Academic lowest row' => [Module::Academic, 4, '2.5'];
        yield 'Academic below the table' => [Module::Academic, 3, '2.0'];
        yield 'Academic nothing right' => [Module::Academic, 0, '2.0'];
        yield 'General Training full marks' => [Module::GeneralTraining, 40, '9.0'];
        yield 'General Training 39' => [Module::GeneralTraining, 39, '8.5'];
        yield 'General Training 36' => [Module::GeneralTraining, 36, '7.5'];
        yield 'General Training 33' => [Module::GeneralTraining, 33, '6.5'];
        yield 'General Training lowest row' => [Module::GeneralTraining, 6, '2.5'];
        yield 'General Training below the table' => [Module::GeneralTraining, 5, '2.0'];
    }

    #[DataProvider('rowBoundaries')]
    public function test_converts_at_each_row_boundary(Module $module, int $rawScore, string $band): void
    {
        $this->assertSame($band, (string) (new BandConverter)->convert($module, Skill::Reading, $rawScore));
    }

    public function test_never_goes_down_as_the_score_goes_up(): void
    {
        $converter = new BandConverter;

        foreach (Module::cases() as $module) {
            $previous = 0.0;
            for ($rawScore = 0; $rawScore <= 40; $rawScore++) {
                $band = $converter->convert($module, Skill::Reading, $rawScore)->value;
                $this->assertGreaterThanOrEqual($previous, $band, "{$module->value} {$rawScore}");
                $previous = $band;
            }
        }
    }

    public function test_general_training_needs_more_answers_than_academic_for_the_same_band(): void
    {
        $converter = new BandConverter;

        for ($rawScore = 0; $rawScore <= 39; $rawScore++) {
            $this->assertLessThanOrEqual(
                $converter->convert(Module::Academic, Skill::Reading, $rawScore)->value,
                $converter->convert(Module::GeneralTraining, Skill::Reading, $rawScore)->value,
            );
        }
    }

    public function test_refuses_a_raw_score_outside_0_to_40(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BandConverter)->convert(Module::Academic, Skill::Reading, 41);
    }

    public function test_has_no_table_for_other_skills_yet(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BandConverter)->convert(Module::Academic, Skill::Listening, 30);
    }
}
