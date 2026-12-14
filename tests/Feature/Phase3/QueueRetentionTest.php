<?php

use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Messaging\Models\UserReport;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->publisher = user();
    $this->seeker = user();
    $this->listing = publishedFlat($this->publisher);
});

function sendQuestion(): void
{
    $test = test();
    $test->actingAs($test->seeker)
        ->post("/listings/{$test->listing->id}/inquiries", ['type' => 'viewing', 'message' => 'Could I see the room?'])
        ->assertSessionHasNoErrors();
}

function work(): void
{
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true]);
}

/** A closed inquiry with a reply, closed the given number of months ago. */
function oldInquiry(int $months, string $status = 'closed'): Inquiry
{
    $test = test();
    $inquiry = Inquiry::create([
        'listing_id' => $test->listing->id, 'publisher_id' => $test->publisher->id, 'seeker_id' => $test->seeker->id,
        'type' => 'other', 'message' => 'Old question here', 'phone' => '+90 555 000 00 00',
        'status' => $status, 'closed_at' => $status === 'closed' ? now()->subMonths($months) : null,
    ]);
    $inquiry->forceFill(['created_at' => now()->subMonths($months + 1)])->save();
    $inquiry->replies()->create(['sender_id' => $test->publisher->id, 'body' => 'Old answer']);

    return $inquiry;
}

function userReport(Inquiry $inquiry, string $status, ?int $handledMonths = null): UserReport
{
    return UserReport::create([
        'inquiry_id' => $inquiry->id, 'reporter_id' => $inquiry->publisher_id, 'reported_id' => $inquiry->seeker_id,
        'reason' => 'spam', 'status' => $status,
        'handled_at' => $handledMonths === null ? null : now()->subMonths($handledMonths),
    ]);
}

test('email waits for the worker while the in-app notification is immediate', function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);

    sendQuestion();

    expect($this->publisher->notifications()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and(Mail::mailer('array')->getSymfonyTransport()->messages())->toHaveCount(0);

    work();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(Mail::mailer('array')->getSymfonyTransport()->messages())->toHaveCount(1)
        ->and($this->publisher->notifications()->count())->toBe(1);
});

test('a failing provider is retried, then kept as a failed job that can be replayed', function () {
    config(['queue.default' => 'database', 'mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'nothing']]);

    sendQuestion();
    expect(Inquiry::count())->toBe(1);

    foreach ([1, 2, 3, 4, 5] as $attempt) {
        work();
        expect(DB::table('failed_jobs')->count())->toBe($attempt === 5 ? 1 : 0);
        $this->travel(2)->hours();
    }
    expect(DB::table('jobs')->count())->toBe(0);

    config(['mail.default' => 'array', 'mail.mailers.broken' => ['transport' => 'array']]);
    Mail::purge('broken');
    Artisan::call('queue:retry', ['id' => ['all']]);
    work();
    expect(DB::table('failed_jobs')->count())->toBe(0)->and(DB::table('jobs')->count())->toBe(0);
});

test('account emails are queued too', function () {
    Notification::fake();
    $this->seeker->sendEmailVerificationNotification();
    $this->seeker->sendPasswordResetNotification('token');

    Notification::assertSentTo($this->seeker, QueuedVerifyEmail::class);
    Notification::assertSentTo($this->seeker, QueuedResetPassword::class);
});

test('a queued password reset does not store the token in the clear', function () {
    config(['queue.default' => 'database']);
    $this->seeker->sendPasswordResetNotification('very-secret-token');

    expect(DB::table('jobs')->value('payload'))->not->toContain('very-secret-token');
});

test('closing starts the retention clock and reopening stops it', function () {
    sendQuestion();
    $id = Inquiry::firstOrFail()->id;
    $this->actingAs($this->publisher)->post("/my/inquiries/$id/status", ['status' => 'closed']);
    $closed = Inquiry::findOrFail($id)->closed_at;
    expect($closed)->not->toBeNull();

    $this->travel(1)->days();
    $this->post("/my/inquiries/$id/status", ['status' => 'closed']);
    expect(Inquiry::findOrFail($id)->closed_at?->equalTo($closed))->toBeTrue();

    $this->post("/my/inquiries/$id/status", ['status' => 'read']);
    expect(Inquiry::findOrFail($id)->closed_at)->toBeNull();
});

test('a dry run deletes nothing', function () {
    oldInquiry(13);

    $this->artisan('inquiries:cleanup')->expectsOutputToContain('nothing was deleted')->assertSuccessful();

    expect(Inquiry::count())->toBe(1)->and(DB::table('retention_runs')->count())->toBe(0);
});

test('only inquiries closed longer than the period are removed, and it is recorded', function () {
    $old = oldInquiry(13);
    $recent = oldInquiry(11);
    $active = oldInquiry(30, 'replied');
    $this->publisher->notifications()->create([
        'id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['kind' => 'inquiry_received', 'url' => "/my/inquiries/{$old->id}", 'params' => []],
    ]);

    $this->artisan('inquiries:cleanup --apply')->assertSuccessful();

    expect(Inquiry::orderBy('id')->pluck('id')->all())->toBe([$recent->id, $active->id])
        ->and(DB::table('inquiry_replies')->where('inquiry_id', $old->id)->count())->toBe(0)
        ->and($this->publisher->notifications()->where('data->url', "/my/inquiries/{$old->id}")->count())->toBe(0);
    $run = DB::table('retention_runs')->sole();
    expect([$run->inquiries_deleted, $run->replies_deleted, $run->notifications_deleted])->toBe([1, 1, 1])
        ->and(json_decode($run->inquiry_ids))->toBe([$old->id])
        ->and(json_encode($run))->not->toContain('Old question', '555 000');
});

test('reports follow their own period and hold their inquiry', function () {
    $open = oldInquiry(40);
    userReport($open, 'open');
    $recentlyHandled = oldInquiry(40);
    userReport($recentlyHandled, 'resolved', 2);
    $longHandled = oldInquiry(40);
    userReport($longHandled, 'dismissed', 25);

    $this->artisan('inquiries:cleanup --apply')->assertSuccessful();

    expect(Inquiry::orderBy('id')->pluck('id')->all())->toBe([$open->id, $recentlyHandled->id])
        ->and(UserReport::count())->toBe(2);

    config(['contact.retention.report_months' => 0]);
    $this->travel(5)->years();
    $this->artisan('inquiries:cleanup --apply');
    expect(UserReport::count())->toBe(2)->and(Inquiry::count())->toBe(2);
});

test('a report survives its inquiry and accounts being deleted', function () {
    $report = userReport(oldInquiry(1), 'open');

    $this->seeker->delete();

    expect($report->fresh()?->only(['inquiry_id', 'reported_id']))->toBe(['inquiry_id' => null, 'reported_id' => null]);
});

test('the daily cleanup is off until it is switched on, and bad periods are refused', function () {
    $job = collect(app(Schedule::class)->events())
        ->first(fn (Event $e) => str_contains((string) $e->command, 'inquiries:cleanup'));

    expect(config('contact.retention.enabled'))->toBeFalse()->and($job->filtersPass(app()))->toBeFalse();
    config(['contact.retention.enabled' => true]);
    expect($job->filtersPass(app()))->toBeTrue();

    oldInquiry(13);
    config(['contact.retention.months' => 0]);
    expect(fn () => Artisan::call('inquiries:cleanup', ['--apply' => true]))->toThrow(RuntimeException::class);
    expect(Inquiry::count())->toBe(1);
});
