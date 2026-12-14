<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Individual resident records are replaced by counts the publisher reports.
 * Existing records are added up first, so no household figures are lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedSmallInteger('residents_total')->nullable();
            $table->foreignId('residents_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('residents_updated_at')->nullable();
        });

        // One row per counted group. A null reference means "other".
        Schema::create('property_resident_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['university', 'nationality', 'language']);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedSmallInteger('residents');
            $table->unique(['property_id', 'category', 'reference_id'], 'resident_counts_group_unique');
            $table->index(['category', 'reference_id']);
        });

        $this->addUpExistingRecords();

        Schema::dropIfExists('language_occupancy');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('occupancies');
    }

    /** Current residents count towards the total; only consenting ones towards groups. */
    private function addUpExistingRecords(): void
    {
        $today = today()->toDateString();
        $current = DB::table('occupancies')
            ->where('starts_on', '<=', $today)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->get();
        $consented = DB::table('consent_records')->whereNull('withdrawn_at')->pluck('occupancy_id')->flip();

        foreach ($current->groupBy('property_id') as $propertyId => $residents) {
            DB::table('properties')->where('id', $propertyId)->update([
                'residents_total' => $residents->count(),
                'residents_updated_by' => DB::table('properties')->where('id', $propertyId)->value('owner_id'),
                'residents_updated_at' => now(),
            ]);

            $agreed = $residents->filter(fn ($r) => $consented->has($r->id));
            $groups = [
                'university' => $agreed->pluck('university_id'),
                'nationality' => $agreed->pluck('nationality_id'),
                'language' => DB::table('language_occupancy')->whereIn('occupancy_id', $agreed->pluck('id'))->pluck('language_id'),
            ];

            foreach ($groups as $category => $ids) {
                foreach ($ids->filter()->countBy() as $id => $count) {
                    DB::table('property_resident_counts')->insert([
                        'property_id' => $propertyId, 'category' => $category, 'reference_id' => $id, 'residents' => $count,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Individual records cannot be rebuilt from counts, so only the new
        // structures are removed.
        Schema::dropIfExists('property_resident_counts');
        Schema::table('properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('residents_updated_by');
            $table->dropColumn(['residents_total', 'residents_updated_at']);
        });
    }
};
