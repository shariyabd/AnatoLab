<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One sourced, age-banded, human-reviewed health statement (handover 36).
 *
 * `body` is English; Bangla lives in content_translations. Only `approved`
 * rows reach a learner, and only a human approves (final PRD program §2
 * rule 8).
 *
 * Two columns beyond the published contract:
 * - `key`: the data file's stable identifier, so the seeder can upsert and
 *   `bn.php` can translate by key.
 * - `approved_body`: the English body as it stood at the last approval, so the
 *   review queue can show what changed since then.
 *
 * `health_source_id` restricts deletes: a source still cited cannot vanish.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_statements', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->nullable()->unique();
            $table->foreignId('health_topic_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->string('nutrition_role', 16)->nullable();
            $table->string('age_band', 16)->default('all');
            $table->json('regions')->nullable();
            $table->foreignId('health_source_id')->constrained()->restrictOnDelete();
            $table->string('evidence_reference');
            $table->unsignedInteger('content_version')->default(1);
            $table->string('review_status', 16)->default('draft');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->text('approved_body')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['health_topic_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_statements');
    }
};
