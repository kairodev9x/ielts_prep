<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->string('title');
            $table->string('module');
            $table->string('state');
            // Pages chosen by the learner (ADR-0012), numbered from 1.
            $table->unsignedSmallInteger('question_page_from');
            $table->unsignedSmallInteger('question_page_to');
            $table->unsignedSmallInteger('answer_page_from')->nullable();
            $table->unsignedSmallInteger('answer_page_to')->nullable();
            // Exam domain id (ADR-0014): indexed, no foreign key.
            $table->unsignedBigInteger('exam_version_id')->nullable()->index();
            $table->text('failure_reason')->nullable();
            // AI usage of the latest extraction run (ADR-0012).
            $table->string('ai_model')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_jobs');
    }
};
