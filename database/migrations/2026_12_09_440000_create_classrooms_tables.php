<?php

declare(strict_types=1);

use App\Enums\ClassroomMemberRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handover 44: classrooms and their members.
 *
 * One users table (docs/architecture.md §14): a teacher is a `users` row with
 * role `teacher`, so `teacher_id` points at `users`, not at a teachers table.
 *
 * Classes are archived, never deleted, so `teacher_id` cascades only for the
 * case where the account itself is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            // Nullable: a class name is often all a teacher wants to write.
            $table->text('description')->nullable();
            // 8 characters from the unambiguous alphabet in JoinCodeGenerator.
            $table->string('join_code', 8)->unique();
            $table->boolean('join_enabled')->default(true);
            // Null while the class is active; set when the teacher archives it.
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('classroom_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16)->default(ClassroomMemberRole::Student->value);
            $table->timestamp('joined_at');

            $table->unique(['classroom_id', 'user_id']);
            // "Which classes is this student in" runs on every lesson read.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_members');
        Schema::dropIfExists('classrooms');
    }
};
