<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users');
            // Exam domain id (ADR-0014): indexed by the unique key below, no foreign key.
            $table->unsignedBigInteger('question_id');
            $table->text('answer')->nullable();
            // Set when the attempt is scored.
            $table->boolean('is_correct')->nullable();
            $table->timestamps();

            // One answer per question; autosave overwrites it.
            $table->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
    }
};
