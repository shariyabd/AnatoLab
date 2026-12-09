<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The source register (handover 36). Every health statement and red flag
 * cites one of these rows; nothing health-related exists without a source.
 *
 * `trust_tier`: 1 = government / clinical guideline, 2 = major institution or
 * peer-reviewed, 3 = general reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->string('publisher');
            $table->string('url', 2048);
            $table->string('source_type', 32);
            $table->unsignedTinyInteger('trust_tier');
            $table->date('accessed_at');
            $table->text('licence_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_sources');
    }
};
