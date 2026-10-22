<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            // Exam domain ids (ADR-0014): indexed, no foreign key. The version is a published one.
            $table->unsignedBigInteger('exam_version_id')->index();
            // Practice mode works on one section; Test mode on the whole version (ADR-0007).
            $table->unsignedBigInteger('section_id')->nullable();
            $table->string('mode');
            $table->string('state');
            $table->timestamp('started_at');
            // Test mode only, computed by the server at start.
            $table->timestamp('deadline')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->unsignedTinyInteger('raw_score')->nullable();
            $table->unsignedTinyInteger('question_count')->nullable();
            $table->decimal('band', 2, 1)->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'created_at']);
            // The scheduler looks for Test attempts past their deadline (ADR-0007).
            $table->index(['state', 'deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
