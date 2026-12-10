<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tour's fixed closing question set (handover 31). Questions have no stable
 * slug, so the set is a real foreign key; adaptive selection (handover 26)
 * is a seam in TourAssessmentService, not a column here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');

            $table->unique(['tour_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_questions');
    }
};
