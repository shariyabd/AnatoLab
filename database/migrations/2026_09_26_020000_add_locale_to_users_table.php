<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A student's chosen interface language (handover 19, contract C3).
 *
 * Nullable on purpose: null means "never chosen", and SetLocale then falls
 * through to the session, the cookie and the browser's Accept-Language. A
 * default of 'en' would make every existing account look like it had picked
 * English and would hide a Bangla browser's preference from them forever.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 8)->nullable()->after('difficulty_preference');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });
    }
};
