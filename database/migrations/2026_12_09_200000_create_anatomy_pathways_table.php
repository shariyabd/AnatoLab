<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordered anatomical pathways — blood flow, airway, digestion … (handover 20).
 *
 * A pathway spans structures *and* organs, so it is its own table rather than
 * a chain of `flows_into` relations: a relation cannot say "then the whole of
 * the lungs", and consumers need one authoritative step order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anatomy_pathways', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name');
            $table->string('kind', 20);
            // The primary organ; null for a pathway that crosses organs.
            $table->foreignId('organ_id')->nullable()->constrained('organs')->nullOnDelete();
            $table->foreignId('body_system_id')->nullable()->constrained('body_systems')->nullOnDelete();
            $table->text('description')->nullable();
            // {en: [...], bn: [...]} phrases a learner may use to ask for it.
            $table->json('aliases')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anatomy_pathways');
    }
};
