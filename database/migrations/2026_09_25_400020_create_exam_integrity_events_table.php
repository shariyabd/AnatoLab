<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the consent-based client proctor observed during a session.
 *
 * Append-only and observational (handover 18 §2.6): an event is shown on the
 * result and may flag it, but never changes a score.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_integrity_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_session_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('type', 32);
            $table->json('detail')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['assessment_session_id', 'type', 'occurred_at'], 'session_type_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_integrity_events');
    }
};
