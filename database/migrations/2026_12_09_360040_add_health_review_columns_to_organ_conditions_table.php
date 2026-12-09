<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Richer condition fields and a review status (handover 36).
 *
 * Every existing row reads `unreviewed`: it was written before the review
 * workflow existed, and the health hub labels it so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organ_conditions', function (Blueprint $table): void {
            $table->text('mechanism')->nullable();
            $table->text('diagnosis_overview')->nullable();
            $table->json('treatment_categories')->nullable();
            $table->json('seek_help')->nullable();
            $table->string('review_status', 16)->default('unreviewed');
        });
    }

    public function down(): void
    {
        Schema::table('organ_conditions', function (Blueprint $table): void {
            $table->dropColumn(['mechanism', 'diagnosis_overview', 'treatment_categories', 'seek_help', 'review_status']);
        });
    }
};
