<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spaced-repetition flashcards (handover 18, contract C4).
 *
 * One card per student per structure: the card *is* the scheduling state for
 * "does this student remember the left ventricle", so a second card for the
 * same pair would be two clocks disagreeing about one memory. UNIQUE enforces
 * that, and makes "add my weak areas" idempotent without a check-then-insert.
 *
 * The scheduling columns are exactly SM-2's state (App\Services\Progress\
 * Sm2Scheduler): ease factor, current interval, consecutive successful
 * repetitions, and lapses. `due_at` is derived from them at review time and
 * stored so "what is due" is one indexed range read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashcard_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            // Cascade: a card for a structure that no longer exists cannot be
            // shown, and keeping its schedule would count it as "due" forever.
            $table->foreignId('structure_id')
                ->constrained('anatomical_structures')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->decimal('ease', 4, 2)->default(2.5);
            $table->unsignedInteger('interval_days')->default(0);
            $table->unsignedInteger('repetitions')->default(0);
            $table->unsignedInteger('lapses')->default(0);

            $table->timestamp('due_at');
            $table->timestamp('last_reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'structure_id']);

            // "What is due for this student", ordered by how overdue.
            $table->index(['user_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flashcard_cards');
    }
};
