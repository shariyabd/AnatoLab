<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handover 44: class-scoped lessons.
 *
 * `classroom_id` null means a public curriculum lesson — every existing row —
 * so public lesson queries keep their behaviour. It restricts on delete rather
 * than nulling: nulling would silently publish a class's lesson to everyone.
 *
 * `author_id` is nullable because curriculum lessons are seeded, not authored by
 * an account; it nulls on delete so removing an account keeps the lesson.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->foreignId('classroom_id')->nullable()->after('organ_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->after('classroom_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('author_id');
            $table->dropConstrainedForeignId('classroom_id');
        });
    }
};
