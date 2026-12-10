<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row of voice settings per learner (handover 23).
 *
 * `voice_uri` is the browser's own voice id, so it is only meaningful on the
 * device that listed it; the client ignores one it cannot find. `gender` is
 * female|male|any, `mode` toggle|hold|continuous, `rate` 0.75–1.25.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('voice_uri')->nullable();
            $table->string('gender', 10)->nullable();
            $table->decimal('rate', 3, 2)->default(1.00);
            $table->string('mode', 12)->default('toggle');
            $table->boolean('auto_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_preferences');
    }
};
