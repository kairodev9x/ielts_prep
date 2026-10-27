<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The band each graded essay got per criterion (ADR-0011). Assessment ids are
        // stored, never joined (ADR-0014).
        Schema::create('criterion_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->unsignedBigInteger('submission_id');
            $table->string('criterion');
            $table->decimal('band', 2, 1);
            $table->timestamp('occurred_at');
            $table->timestamps();

            // An essay is recorded once, however often its event arrives.
            $table->unique(['submission_id', 'criterion']);
            $table->index(['learner_id', 'criterion', 'occurred_at']);
        });

        Schema::create('criterion_masteries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->string('criterion');
            // Mean band over the latest essays, e.g. 6.25.
            $table->decimal('average_band', 3, 2);
            $table->unsignedSmallInteger('sample_size');
            $table->timestamps();

            $table->unique(['learner_id', 'criterion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criterion_masteries');
        Schema::dropIfExists('criterion_outcomes');
    }
};
