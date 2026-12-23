<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per import run. Places belong to a run, and only the run marked
        // "active" is ever read, so a failed or half-finished import cannot affect
        // what visitors see and the last good dataset stays until a replacement
        // has been validated.
        Schema::create('place_imports', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30)->default('openstreetmap');
            $table->string('area', 60);
            $table->string('source_name')->nullable();
            $table->timestamp('source_timestamp')->nullable();
            $table->string('status', 12)->default('running')->index();
            $table->unsignedInteger('places_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->decimal('min_latitude', 9, 5)->nullable();
            $table->decimal('max_latitude', 9, 5)->nullable();
            $table->decimal('min_longitude', 9, 5)->nullable();
            $table->decimal('max_longitude', 9, 5)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('place_imports')->cascadeOnDelete();
            $table->char('osm_type', 1);
            $table->unsignedBigInteger('osm_id');
            $table->string('category', 32);
            $table->string('name')->nullable();
            $table->json('names')->nullable();
            $table->string('brand', 120)->nullable();
            $table->string('wikidata', 20)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->geometry('location', 'point', 4326);
            $table->unique(['import_id', 'osm_type', 'osm_id', 'category']);
            $table->index(['import_id', 'category']);
            $table->spatialIndex('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
        Schema::dropIfExists('place_imports');
    }
};
