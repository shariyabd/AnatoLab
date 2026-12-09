<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A health topic of one subject: a body system, an organ or a structure
 * (handover 36). `subject_type` is one of `body_system|organ|structure`, not a
 * class name: content_translations already keys by class name, and a global
 * morph map would rename those rows, so the topic resolves its own subject.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_topics', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 16);
            $table->unsignedBigInteger('subject_id');
            $table->string('topic', 32);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['subject_type', 'subject_id', 'topic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_topics');
    }
};
