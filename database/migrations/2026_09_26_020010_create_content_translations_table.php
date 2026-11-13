<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Translated content for any model (handover 19, contract C3).
 *
 * One row per (model, locale, field). The base columns on each content table
 * stay the English source of truth; this table only carries the other
 * locales, so an untranslated field falls back to the base column rather than
 * to nothing (App\Models\Concerns\HasTranslations).
 *
 * `value` is longText because the translatable fields include lesson bodies
 * and JSON lists (stored as JSON strings). The unique key doubles as the index
 * the eager load in `withTranslations()` reads: type + id-list + locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_translations', function (Blueprint $table): void {
            $table->id();
            $table->string('translatable_type');
            $table->unsignedBigInteger('translatable_id');
            $table->string('locale', 8);
            $table->string('field', 64);
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->unique(
                ['translatable_type', 'translatable_id', 'locale', 'field'],
                'content_translations_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_translations');
    }
};
