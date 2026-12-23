<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landmarks', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('kind', 24);
            $table->string('place_group', 16);
            $table->unsignedTinyInteger('tier');
            $table->string('name', 160);
            $table->json('names')->nullable();
            $table->string('wikidata', 20)->nullable();
            $table->json('wikidata_labels')->nullable();
            $table->timestamp('wikidata_checked_at')->nullable();
            $table->json('osm_refs');
            $table->string('geometry_kind', 8);
            $table->json('parts');
            // The real shape (point, line, area or several), latitude first, for the spatial index.
            $table->geometry('shape', 'geometry', 4326);
            $table->string('source', 160);
            $table->timestamp('source_timestamp')->nullable();
            $table->timestamp('verified_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['place_group', 'tier']);
            $table->spatialIndex('shape');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landmarks');
    }
};
