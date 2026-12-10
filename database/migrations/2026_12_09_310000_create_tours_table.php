<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guided anatomy tours (handover 31): seeded, ordered walks through one organ.
 *
 * `title` and `summary` are translatable through `content_translations`;
 * the columns hold English.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->foreignId('organ_id')->constrained('organs')->cascadeOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            // {en: [...], bn: [...]} phrases a learner may use to ask for it.
            $table->json('aliases')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
