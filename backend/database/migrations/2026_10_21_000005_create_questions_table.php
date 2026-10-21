<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users');
            // Number as printed in the exam (1–40), unique across the whole version.
            $table->unsignedTinyInteger('number');
            $table->text('prompt')->nullable();
            // Choices of this question only (single-answer multiple choice).
            $table->json('options')->nullable();
            // Null while a draft is missing its answer; publishing requires one.
            $table->json('answer_key')->nullable();
            $table->timestamps();

            $table->unique(['question_group_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
