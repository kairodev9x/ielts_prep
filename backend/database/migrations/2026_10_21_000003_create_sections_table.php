<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users');
            $table->unsignedTinyInteger('position');
            $table->string('title')->nullable();
            $table->longText('passage')->nullable();
            $table->timestamps();

            $table->unique(['exam_version_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
