<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The language a knowledge document is written in (handover 19, lane C8).
 *
 * Nullable, and null reads as English: every document indexed before the
 * corpus became bilingual is English, so no backfill is needed. Retrieval
 * prefers the reader's locale and falls back to English
 * (RetrievalService::search, CorpusExcerptFinder::find).
 *
 * On the document only. Chunks reach their document through `document_id`,
 * and every vector a store returns carries that id, so a chunk-level copy
 * would be one more column that could drift from its parent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_documents', function (Blueprint $table): void {
            $table->string('locale', 8)->nullable()->after('source_type');
            $table->index('locale');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_documents', function (Blueprint $table): void {
            $table->dropIndex(['locale']);
            $table->dropColumn('locale');
        });
    }
};
