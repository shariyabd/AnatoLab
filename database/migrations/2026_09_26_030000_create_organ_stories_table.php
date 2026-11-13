<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One organ's own story (handover 19, contract C4): how it works, what it
 * needs, what harms it, how it talks to the rest of the body, and a short
 * first-person narration to be spoken aloud.
 *
 * One row per organ (`organ_id` unique). Every text and JSON column is
 * translatable through `content_translations`; these columns hold English.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organ_stories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organ_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('how_it_works');
            // [{icon, title, detail}]
            $table->json('needs');
            // [{icon, title, detail}]
            $table->json('harms');
            // [{partner, organ?, channel: nerve|hormone|blood|lymph|mechanical, message}]
            $table->json('communication');
            // First person, 80–140 words.
            $table->text('narration');
            // [{label, value}]
            $table->json('daily_numbers')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organ_stories');
    }
};
