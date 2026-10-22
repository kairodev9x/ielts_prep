<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_job_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users');
            // Private disk only: a PDF is never reachable by URL.
            $table->string('disk');
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedSmallInteger('page_count');
            $table->char('sha256', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_documents');
    }
};
