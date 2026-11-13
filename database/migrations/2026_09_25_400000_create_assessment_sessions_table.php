<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An assessment session: a practice round or an exam (handover 18, C2).
 *
 * `uuid` is the only identifier that leaves the server — sequential ids would
 * let one student count everyone else's exams. The score columns are null
 * until the session is finished; they are written once, at submit, so the
 * history list is a row read rather than a regrade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->string('mode', 16);
            $table->string('scope_type', 16);
            $table->string('scope_slug')->nullable();
            $table->string('title');
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->unsignedSmallInteger('question_count');
            $table->unsignedTinyInteger('pass_mark');
            $table->unsignedInteger('time_limit_seconds')->nullable();
            $table->boolean('proctored')->default(false);

            $table->string('status', 16);
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedSmallInteger('max_score')->nullable();
            $table->decimal('percent', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->boolean('flagged')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_sessions');
    }
};
