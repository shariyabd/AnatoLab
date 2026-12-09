<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The ordered steps of an anatomy pathway (handover 20).
 *
 * `position` is the order consumers rely on, so it is unique per pathway.
 * A null `structure_id` is a whole-organ step ("the lungs"); `organ_id` is
 * always set so every step can be placed on a model.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anatomy_pathway_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pathway_id')->constrained('anatomy_pathways')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->foreignId('structure_id')->nullable()->constrained('anatomical_structures')->cascadeOnDelete();
            $table->foreignId('organ_id')->constrained('organs')->cascadeOnDelete();
            $table->string('caption')->nullable();
            // Label of the edge to the next step, e.g. "via the pulmonary valve".
            $table->string('edge_label')->nullable();
            $table->timestamps();

            $table->unique(['pathway_id', 'position'], 'anatomy_pathway_steps_position_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anatomy_pathway_steps');
    }
};
