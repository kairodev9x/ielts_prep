<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hidden from the library, never deleted (ADR-0021).
        Schema::table('exams', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable()->after('skill');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });
    }
};
