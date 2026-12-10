<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One student's place in one tour (handover 31): the stop they are on, the
 * stops they finished, and the closing practice session.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('current_stop_key', 50)->nullable();
            $table->json('completed_stop_keys');
            $table->foreignId('assessment_session_id')->nullable()->constrained('assessment_sessions')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tour_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_progress');
    }
};
