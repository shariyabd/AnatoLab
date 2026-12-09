<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warning signs that mean "get help now" (handover 36). `body_system_id` null
 * means the flag is general rather than about one system. Label, description
 * and action text are English; Bangla lives in content_translations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('red_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->foreignId('body_system_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->text('description');
            $table->text('action_text');
            $table->foreignId('health_source_id')->constrained()->restrictOnDelete();
            $table->string('review_status', 16)->default('draft');
            $table->json('regions')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('red_flags');
    }
};
