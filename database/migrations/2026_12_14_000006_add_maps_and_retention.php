<?php

use App\Domains\Property\PublicLocation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Adds columns and one table. No existing data is removed. */
return new class extends Migration
{
    private const REPORT_PEOPLE = ['inquiry_id' => 'inquiries', 'reporter_id' => 'users', 'reported_id' => 'users'];

    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('properties', function (Blueprint $table) {
            // The only coordinates the public ever receives.
            $table->decimal('public_latitude', 10, 7)->nullable();
            $table->decimal('public_longitude', 10, 7)->nullable();
        });
        foreach (DB::table('properties')->whereNotNull('latitude')->whereNotNull('longitude')->get(['id', 'latitude', 'longitude']) as $row) {
            [$lat, $lng] = PublicLocation::of((float) $row->latitude, (float) $row->longitude);
            DB::table('properties')->where('id', $row->id)->update(['public_latitude' => $lat, 'public_longitude' => $lng]);
        }

        Schema::table('inquiries', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->index();
        });
        DB::table('inquiries')->where('status', 'closed')->update(['closed_at' => DB::raw('updated_at')]);

        // Reports are kept on their own schedule, so they outlive what they point at.
        Schema::table('user_reports', function (Blueprint $table) {
            foreach (self::REPORT_PEOPLE as $column => $references) {
                $table->dropForeign([$column]);
                $table->unsignedBigInteger($column)->nullable()->change();
                $table->foreign($column)->references('id')->on($references)->nullOnDelete();
            }
        });

        Schema::create('retention_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('ran_at');
            $table->timestamp('inquiry_cutoff');
            $table->timestamp('report_cutoff')->nullable();
            $table->unsignedInteger('inquiries_deleted');
            $table->unsignedInteger('replies_deleted');
            $table->unsignedInteger('notifications_deleted');
            $table->unsignedInteger('reports_deleted');
            // Numbers only: nothing personal survives in the audit record.
            $table->json('inquiry_ids');
            $table->json('report_ids');
        });
    }

    public function down(): void
    {
        // Report columns stay nullable: rows may already hold nulls.
        Schema::dropIfExists('retention_runs');
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex(['closed_at']);
            $table->dropColumn('closed_at');
        });
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn(['public_latitude', 'public_longitude']));
        Schema::table('universities', fn (Blueprint $table) => $table->dropColumn(['latitude', 'longitude']));
    }
};
