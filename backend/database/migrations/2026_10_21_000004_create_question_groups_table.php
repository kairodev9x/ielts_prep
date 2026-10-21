<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users');
            $table->unsignedTinyInteger('position');
            $table->string('question_type');
            $table->text('instruction');
            // Choices shared by every question of the group (list of headings, "choose TWO letters").
            $table->json('options')->nullable();
            $table->timestamps();

            $table->unique(['section_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_groups');
    }
};
