<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_sources', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('url')->nullable();
            $table->string('licence');
            $table->string('attribution')->nullable();
            $table->timestamps();
        });

        Schema::create('reference_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_source_id')->constrained();
            $table->string('dataset');
            $table->char('checksum', 64);
            $table->unsignedInteger('rows_total');
            $table->unsignedInteger('rows_created');
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });

        // Columns shared by every reference table. Rows are deactivated, never deleted.
        $common = function (Blueprint $table): void {
            $table->json('names')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('data_source_id')->nullable()->constrained();
            $table->timestamps();
        };

        Schema::create('provinces', function (Blueprint $table) use ($common) {
            $table->id();
            $table->char('code', 2)->unique();
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $common($table);
        });

        Schema::create('districts', function (Blueprint $table) use ($common) {
            $table->id();
            $table->foreignId('province_id')->constrained();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $common($table);
            $table->index(['province_id', 'name']);
        });

        Schema::create('neighborhoods', function (Blueprint $table) use ($common) {
            $table->id();
            $table->foreignId('district_id')->constrained();
            // Accent sensitive, so that for example "Sırt" and "Şırt" stay distinct.
            $table->string('name')->collation('utf8mb4_0900_as_ci');
            $common($table);
            $table->unique(['district_id', 'name']);
        });

        Schema::create('universities', function (Blueprint $table) use ($common) {
            $table->id();
            $table->foreignId('province_id')->nullable()->constrained();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $common($table);
        });

        foreach (['nationalities', 'languages'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($common) {
                $table->id();
                $table->string('code', 8)->unique();
                $common($table);
            });
        }

        foreach (['property_types', 'listing_types', 'amenities', 'house_rules'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($common, $name) {
                $table->id();
                $table->string('code')->unique();
                if ($name === 'amenities') {
                    $table->enum('scope', ['property', 'room'])->default('property');
                }
                $table->unsignedSmallInteger('position')->default(0);
                $common($table);
            });
        }
    }

    public function down(): void
    {
        foreach (['house_rules', 'amenities', 'listing_types', 'property_types', 'languages', 'nationalities', 'universities', 'neighborhoods', 'districts', 'provinces', 'reference_imports', 'data_sources'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
