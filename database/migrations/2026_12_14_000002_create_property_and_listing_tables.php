<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('verified_publisher_at')->nullable();
            $table->timestamp('publishing_suspended_at')->nullable();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('property_type_id')->constrained();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->foreignId('province_id')->constrained();
            $table->foreignId('district_id')->constrained();
            $table->foreignId('neighborhood_id')->nullable()->constrained();
            // Typed by the publisher where no neighbourhood list is loaded.
            $table->string('neighborhood_name', 150)->nullable();
            // Private: shown to the owner and staff only.
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedTinyInteger('total_rooms');
            $table->unsignedTinyInteger('bedrooms');
            $table->unsignedTinyInteger('bathrooms');
            $table->smallInteger('floor')->nullable();
            $table->enum('furnished', ['none', 'partial', 'full'])->default('none');
            $table->enum('heating', ['central', 'combi', 'air_conditioner', 'stove', 'other', 'none'])->default('combi');
            $table->boolean('is_sample')->default(false);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['province_id', 'district_id', 'neighborhood_id']);
        });

        foreach (['amenity', 'house_rule', 'university'] as $related) {
            Schema::create("property_$related", function (Blueprint $table) use ($related) {
                $table->foreignId('property_id')->constrained()->cascadeOnDelete();
                $table->foreignId("{$related}_id")->constrained();
                $table->primary(['property_id', "{$related}_id"]);
            });
        }

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->enum('room_type', ['bedroom', 'living_room', 'studio', 'dormitory_room'])->default('bedroom');
            $table->boolean('is_private')->default(true);
            $table->enum('gender_preference', ['any', 'female', 'male'])->default('any');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->boolean('is_available')->default(true);
            $table->enum('furnished', ['none', 'partial', 'full'])->default('full');
            $table->timestamps();
        });

        Schema::create('room_amenity', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained();
            $table->primary(['room_id', 'amenity_id']);
        });

        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->enum('bed_type', ['single', 'double', 'bunk'])->default('single');
            $table->enum('bunk_position', ['upper', 'lower'])->nullable();
            $table->boolean('is_available')->default(true);
            $table->enum('occupancy_status', ['vacant', 'reserved', 'occupied'])->default('vacant');
            $table->timestamps();
            $table->unique(['room_id', 'label']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained('users');
            $table->foreignId('property_id')->constrained();
            $table->foreignId('room_id')->nullable()->constrained();
            $table->foreignId('bed_id')->nullable()->constrained();
            $table->foreignId('listing_type_id')->constrained();
            $table->string('title', 150);
            $table->text('description');
            $table->string('text_locale', 5)->default('tr');
            $table->decimal('rent', 12, 2);
            $table->decimal('deposit', 12, 2)->default(0);
            $table->decimal('commission', 12, 2)->default(0);
            $table->char('currency', 3)->default('TRY');
            $table->boolean('bills_included')->default(false);
            $table->date('available_from');
            $table->unsignedTinyInteger('min_stay_months')->default(1);
            $table->enum('gender_preference', ['any', 'female', 'male'])->default('any');
            $table->string('status', 20)->default('draft')->index();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->index(['status', 'rent']);
        });

        // Units held by live listings. The unique key is the database's own
        // guard against offering the same unit twice.
        Schema::create('listing_units', function (Blueprint $table) {
            $table->string('unit_key', 40)->primary();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('listing_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('listing_price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->decimal('rent', 12, 2);
            $table->decimal('deposit', 12, 2);
            $table->decimal('commission', 12, 2);
            $table->char('currency', 3);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });

        Schema::create('listing_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('reason', ['fraud', 'wrong_information', 'discrimination', 'unavailable', 'other']);
            $table->string('details', 1000)->nullable();
            $table->enum('status', ['open', 'resolved', 'dismissed'])->default('open')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        // Analytics only: no foreign keys, so business tables never depend on it.
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->unsignedBigInteger('listing_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('session_hash', 64)->nullable();
            $table->string('locale', 5)->nullable();
            $table->json('properties')->nullable();
            $table->timestamp('occurred_at');
            $table->index(['name', 'occurred_at']);
            $table->index(['listing_id', 'name']);
        });

        // A resident is described, never named.
        Schema::create('occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bed_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('university_id')->nullable()->constrained();
            $table->foreignId('nationality_id')->nullable()->constrained();
            $table->enum('gender', ['female', 'male'])->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('language_occupancy', function (Blueprint $table) {
            $table->foreignId('occupancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained();
            $table->primary(['occupancy_id', 'language_id']);
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occupancy_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 40);
            $table->string('notice_version', 20);
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['consent_records', 'language_occupancy', 'occupancies', 'events', 'listing_reports', 'listing_price_history', 'listing_status_history', 'listing_units', 'listings', 'beds', 'room_amenity', 'rooms', 'property_university', 'property_house_rule', 'property_amenity', 'properties'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['verified_publisher_at', 'publishing_suspended_at']));
    }
};
