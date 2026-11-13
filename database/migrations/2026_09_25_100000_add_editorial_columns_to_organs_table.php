<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editorial copy and Body Atlas placement for an organ — handover 18, C1.
 *
 * All nullable: the taxonomy rows handover 16 seeds have no copy and no model
 * to place, and the Explore information panel renders a section only when its
 * value is present, so an empty column is a hidden section rather than an error.
 *
 * `key_facts` is `[{icon, label, value}]` (resources/js/types/explore.ts,
 * OrganKeyFact). `atlas_placement` is `{position: [x,y,z], size, rotation:
 * [x,y,z]}` in atlas space — y up, body height 10, +x the patient's left,
 * +z anterior — and is deliberately NOT in FIT_SIZE pivot space: it places a
 * whole normalised model, it does not address a point on one (invariant 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organs', function (Blueprint $table): void {
            $table->string('tagline')->nullable()->after('description');
            $table->json('key_facts')->nullable()->after('tagline');
            $table->text('did_you_know')->nullable()->after('key_facts');
            $table->text('medical_importance')->nullable()->after('did_you_know');
            $table->json('atlas_placement')->nullable()->after('medical_importance');
        });
    }

    public function down(): void
    {
        Schema::table('organs', function (Blueprint $table): void {
            $table->dropColumn(['tagline', 'key_facts', 'did_you_know', 'medical_importance', 'atlas_placement']);
        });
    }
};
