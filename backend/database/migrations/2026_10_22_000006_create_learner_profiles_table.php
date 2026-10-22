<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learner_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->unique()->constrained('users');
            $table->timestamps();
        });

        // How the learner did on each question of each scored attempt: the history mastery
        // is computed from (ADR-0011). Practice ids are stored, never joined (ADR-0014).
        Schema::create('question_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->unsignedBigInteger('attempt_id');
            $table->unsignedBigInteger('question_id');
            $table->string('question_type');
            $table->boolean('is_correct');
            $table->timestamp('occurred_at');
            $table->timestamps();

            // An attempt is recorded once, however often its event arrives.
            $table->unique(['attempt_id', 'question_id']);
            // The latest outcomes of one type.
            $table->index(['learner_id', 'question_type', 'occurred_at']);
        });

        Schema::create('question_type_masteries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->string('question_type');
            // Share of right answers in the window, 0–1.
            $table->decimal('mastery', 4, 3);
            $table->unsignedSmallInteger('sample_size');
            $table->timestamps();

            $table->unique(['learner_id', 'question_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_type_masteries');
        Schema::dropIfExists('question_outcomes');
        Schema::dropIfExists('learner_profiles');
    }
};
