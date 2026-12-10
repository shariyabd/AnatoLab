<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The ordered stops of a tour (handover 31). Which source column is used
 * depends on `kind` (App\Enums\TourStopKind): `pathway_id` for a pathway
 * stop, `structure_slugs` for a structures stop, `health_topics` for a health
 * stop. Story and assessment stops read the organ and `tour_questions`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('key', 50);
            $table->string('kind', 20);
            $table->string('title');
            $table->text('intro')->nullable();
            $table->foreignId('pathway_id')->nullable()->constrained('anatomy_pathways')->nullOnDelete();
            // Slugs of structures on the tour's organ, in order.
            $table->json('structure_slugs')->nullable();
            // HealthTopicType values.
            $table->json('health_topics')->nullable();
            $table->unsignedSmallInteger('estimated_seconds');
            $table->timestamps();

            $table->unique(['tour_id', 'position']);
            $table->unique(['tour_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_stops');
    }
};
