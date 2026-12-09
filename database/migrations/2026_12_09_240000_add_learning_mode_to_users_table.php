<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handover 24. Both nullable: a null `learning_mode` means "follow the
 * education level" (LearningModeResolver), a null `narrator` means none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('learning_mode', 12)->nullable();
            $table->string('narrator', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['learning_mode', 'narrator']);
        });
    }
};
