<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an organ looks like when something has gone wrong (handover 19, C4).
 *
 * `visual_preset` is one of the C5 pathology preset keys
 * (App\Enums\PathologyPreset); the visual is illustrative, generated from the
 * healthy mesh, never patient imagery (decision D4). `target_structure` is a
 * model node name (`<organ>__<structure>`) the preset concentrates on, or
 * null for the whole organ.
 *
 * Slugs are unique per organ, not globally: "inflammation" of the stomach
 * and of the liver are different rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organ_conditions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organ_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 120);
            $table->string('name');
            $table->string('category', 32);
            $table->string('visual_preset', 64);
            $table->decimal('intensity', 4, 3)->default(0.6);
            $table->string('target_structure')->nullable();
            $table->text('summary');
            $table->json('causes');
            $table->json('signs');
            $table->json('prevention');
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['organ_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organ_conditions');
    }
};
