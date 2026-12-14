<?php

namespace App\Domains\Messaging;

use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Messaging\Models\UserReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Removes old closed inquiries, and old handled reports on their own schedule.
 * Open reports, and inquiries that still have a report, are never touched.
 */
final class Retention
{
    /**
     * @return array{inquiries: int, replies: int, notifications: int, reports: int}
     */
    public function run(bool $apply): array
    {
        $months = (int) config('contact.retention.months');
        $reportMonths = (int) config('contact.retention.report_months');
        if ($months < 1 || $reportMonths < 0) {
            throw new RuntimeException('Retention periods must be at least one month (reports: 0 keeps them).');
        }
        $cutoff = now()->subMonthsNoOverflow($months);
        $reportCutoff = $reportMonths === 0 ? null : now()->subMonthsNoOverflow($reportMonths);

        return DB::transaction(function () use ($apply, $cutoff, $reportCutoff) {
            $reportIds = $reportCutoff === null ? [] : UserReport::query()
                ->where('status', '!=', 'open')->where('handled_at', '<=', $reportCutoff)
                ->pluck('id')->all();

            $inquiryIds = Inquiry::query()
                ->where('status', 'closed')->where('closed_at', '<=', $cutoff)
                ->whereDoesntHave('reports', fn (Builder $q) => $q->whereKeyNot($reportIds))
                ->lockForUpdate()->pluck('id')->all();

            $replies = DB::table('inquiry_replies')->whereIn('inquiry_id', $inquiryIds)->count();
            $notifications = DB::table('notifications')
                ->whereIn('data->url', array_map(fn (int $id) => "/my/inquiries/$id", $inquiryIds));
            $counts = [
                'inquiries' => count($inquiryIds),
                'replies' => $replies,
                'notifications' => (clone $notifications)->count(),
                'reports' => count($reportIds),
            ];

            if ($apply) {
                $notifications->delete();
                UserReport::query()->whereKey($reportIds)->delete();
                // Replies go with their inquiry.
                Inquiry::query()->whereKey($inquiryIds)->delete();

                DB::table('retention_runs')->insert([
                    'ran_at' => now(),
                    'inquiry_cutoff' => $cutoff,
                    'report_cutoff' => $reportCutoff,
                    'inquiries_deleted' => $counts['inquiries'],
                    'replies_deleted' => $counts['replies'],
                    'notifications_deleted' => $counts['notifications'],
                    'reports_deleted' => $counts['reports'],
                    'inquiry_ids' => json_encode($inquiryIds),
                    'report_ids' => json_encode($reportIds),
                ]);
                Log::info('Retention cleanup', $counts);
            }

            return $counts;
        });
    }
}
