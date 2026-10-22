<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('writing_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->string('state');
            // MVP: the Task 2 question is typed in with the essay (ARCHITECTURE: Assessment).
            $table->text('prompt');
            $table->text('essay');
            $table->unsignedSmallInteger('word_count');
            $table->timestamp('submitted_at');
            // Set once graded.
            $table->decimal('overall_band', 2, 1)->nullable();
            $table->json('criterion_scores')->nullable();
            $table->timestamp('graded_at')->nullable();
            // Grading failure: a code for the learner, the detail for us.
            $table->string('failure_code')->nullable();
            $table->text('failure_reason')->nullable();
            // AI usage of the latest grading run.
            $table->string('ai_model')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('writing_submissions');
    }
};
