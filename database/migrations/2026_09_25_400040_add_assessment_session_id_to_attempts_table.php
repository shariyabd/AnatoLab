<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tie an attempt to the assessment session that produced it (handover 18, C2).
 *
 * Nullable: quiz answers and mission steps belong to no session. nullOnDelete
 * because the attempt is still a true piece of the student's mastery history
 * after the session record is gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table): void {
            $table->foreignId('assessment_session_id')
                ->nullable()
                ->after('mission_attempt_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assessment_session_id');
        });
    }
};
