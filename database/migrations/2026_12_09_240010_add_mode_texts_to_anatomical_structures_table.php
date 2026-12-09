<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handover 24: the only two content columns learning modes add. Student mode
 * reads the existing `description`; Explorer and Advanced fall back to it
 * when these are null. Both are translatable (content_translations).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anatomical_structures', function (Blueprint $table): void {
            $table->text('explorer_description')->nullable();
            $table->text('advanced_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('anatomical_structures', function (Blueprint $table): void {
            $table->dropColumn(['explorer_description', 'advanced_notes']);
        });
    }
};
