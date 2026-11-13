<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One question slot in a session, and the student's current answer to it.
 *
 * Created for every question when the session starts, so `position` fixes the
 * order the student sees. In exam mode the selection columns may change until
 * submit; `was_correct` and `attempt_id` are only written once the answer has
 * been graded through AssessmentService::recordAttempt() — immediately in
 * practice mode, at submit in exam mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_session_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_session_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');

            $table->foreignId('selected_option_id')
                ->nullable()
                ->constrained('question_options')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('selected_structure_id')
                ->nullable()
                ->constrained('anatomical_structures')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->text('answer_text')->nullable();

            $table->timestamp('answered_at')->nullable();
            $table->boolean('flagged')->default(false);
            $table->unsignedInteger('time_spent_ms')->nullable();
            $table->boolean('hint_used')->default(false);

            $table->boolean('was_correct')->nullable();
            $table->foreignId('attempt_id')
                ->nullable()
                ->constrained('attempts')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['assessment_session_id', 'question_id'], 'session_question_unique');
            $table->index(['assessment_session_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_session_answers');
    }
};
