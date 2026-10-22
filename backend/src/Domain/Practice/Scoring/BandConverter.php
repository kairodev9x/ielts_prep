<?php

declare(strict_types=1);

namespace Domain\Practice\Scoring;

use Domain\Shared\Enums\Module;
use Domain\Shared\Enums\Skill;
use Domain\Shared\ValueObjects\Band;
use InvalidArgumentException;

/**
 * Turns the number of correct answers out of 40 into a band (GLOSSARY: RawScore → Band).
 *
 * Sources:
 * - The full rows are the Reading conversion tables printed with the practice tests in
 *   the Cambridge IELTS books (Cambridge University Press & Assessment).
 * - They agree with every reference point published on ielts.org, "IELTS scoring in
 *   detail" (https://ielts.org/take-a-test/your-results/ielts-scoring-in-detail):
 *   Academic 15 → 5, 23 → 6, 30 → 7, 35 → 8; General Training 15 → 4, 23 → 5, 30 → 6, 35 → 7.
 *
 * ielts.org notes that the exact marks per band vary slightly between test versions,
 * so a band from a practice test is an estimate. Below the lowest row of a table the
 * band is 2.0.
 */
final class BandConverter
{
    public const int QUESTION_COUNT = 40;

    private const float BELOW_TABLE = 2.0;

    /** Lowest raw score for each band, highest band first. */
    private const array ACADEMIC_READING = [
        39 => 9.0, 37 => 8.5, 35 => 8.0, 33 => 7.5, 30 => 7.0, 27 => 6.5, 23 => 6.0,
        19 => 5.5, 15 => 5.0, 13 => 4.5, 10 => 4.0, 8 => 3.5, 6 => 3.0, 4 => 2.5,
    ];

    /** Lowest raw score for each band, highest band first. */
    private const array GENERAL_TRAINING_READING = [
        40 => 9.0, 39 => 8.5, 37 => 8.0, 36 => 7.5, 34 => 7.0, 32 => 6.5, 30 => 6.0,
        27 => 5.5, 23 => 5.0, 19 => 4.5, 15 => 4.0, 12 => 3.5, 9 => 3.0, 6 => 2.5,
    ];

    public function convert(Module $module, Skill $skill, int $rawScore): Band
    {
        if ($skill !== Skill::Reading) {
            throw new InvalidArgumentException("No band table for {$skill->value} yet.");
        }

        if ($rawScore < 0 || $rawScore > self::QUESTION_COUNT) {
            throw new InvalidArgumentException("A raw score is between 0 and 40, got {$rawScore}.");
        }

        $table = match ($module) {
            Module::Academic => self::ACADEMIC_READING,
            Module::GeneralTraining => self::GENERAL_TRAINING_READING,
        };

        foreach ($table as $minimum => $band) {
            if ($rawScore >= $minimum) {
                return new Band($band);
            }
        }

        return new Band(self::BELOW_TABLE);
    }
}
