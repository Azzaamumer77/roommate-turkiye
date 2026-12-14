<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Messaging\Models\UserReport;
use App\Domains\Notify\SiteNotification;
use App\Domains\Property\Models\Property;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->publisher = user(['name' => 'Pinar Publisher', 'email' => 'private-publisher@example.com']);
    $this->seeker = user(['name' => 'Sam Seeker', 'email' => 'private-seeker@example.com']);
    $this->listing = publishedFlat($this->publisher);
});

function publishedFlat(User $publisher): Listing
{
    $property = Property::factory()->create(['owner_id' => $publisher->id]);
    $listing = Listing::factory()->for($property)->create(['publisher_id' => $publisher->id]);
    foreach ([ListingStatus::Submitted, ListingStatus::Approved, ListingStatus::Published] as $status) {
        app(ListingWorkflow::class)->transition($listing, $status);
    }

    return $listing;
}

/** @return array<string, mixed> */
function question(array $change = []): array
{
    return ['type' => 'viewing', 'message' => 'Could I see the room on Saturday?', ...$change];
}

function ask(array $change = [], ?Listing $listing = null)
{
    $test = test();

    return $test->actingAs($test->seeker)->post('/listings/'.($listing ?? $test->listing)->id.'/inquiries', question($change));
}

function asked(array $change = []): Inquiry
{
    ask($change)->assertSessionHasNoErrors();

    return Inquiry::query()->latest('id')->firstOrFail();
}

test('a verified seeker sends an inquiry and the publisher is told', function () {
    $inquiry = asked(['phone' => '+90 555 123 45 67', 'phone_on_whatsapp' => true]);

    expect($inquiry->only(['publisher_id', 'seeker_id', 'type', 'status', 'phone', 'phone_on_whatsapp']))->toBe([
        'publisher_id' => $this->publisher->id, 'seeker_id' => $this->seeker->id, 'type' => 'viewing',
        'status' => 'new', 'phone' => '+90 555 123 45 67', 'phone_on_whatsapp' => true,
    ]);
    $note = $this->publisher->notifications()->where('data->kind', 'inquiry_received')->firstOrFail();
    expect($note->data['url'])->toBe("/my/inquiries/{$inquiry->id}");
});

test('guests and unverified users cannot send inquiries', function () {
    $this->post("/listings/{$this->listing->id}/inquiries", question())->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())
        ->post("/listings/{$this->listing->id}/inquiries", question())->assertRedirect('/email/verify');

    expect(Inquiry::count())->toBe(0);
});

test('nobody can write to their own listing or to one that is not public', function () {
    $this->actingAs($this->publisher)->post("/listings/{$this->listing->id}/inquiries", question())
        ->assertSessionHasErrors(['contact' => __('ui')['inquiry.own_listing']]);

    $draft = Listing::factory()->for($this->listing->property)->create(['publisher_id' => $this->publisher->id]);
    ask([], $draft)->assertSessionHasErrors(['contact' => __('ui')['inquiry.unavailable']]);

    expect(Inquiry::count())->toBe(0);
});

test('messages are validated and cleaned', function () {
    ask(['message' => 'short'])->assertSessionHasErrors('message');
    ask(['message' => str_repeat('a', 2001)])->assertSessionHasErrors('message');
    ask(['type' => 'loan'])->assertSessionHasErrors('type');
    ask(['phone' => 'call me <b>now</b>'])->assertSessionHasErrors('phone');

    $inquiry = asked(['message' => "  Is the room \u{202E}still free?\x07  "]);
    expect($inquiry->message)->toBe('Is the room still free?')->and($inquiry->phone_on_whatsapp)->toBeFalse();
});

test('limits stop repeated inquiries', function () {
    ask()->assertSessionHasNoErrors();
    ask()->assertSessionHasNoErrors();
    // Two about the same listing in a day.
    ask()->assertSessionHasErrors(['contact' => __('ui')['inquiry.too_many']]);

    config(['contact.per_ten_minutes' => 3]);
    ask([], publishedFlat(user()))->assertSessionHasNoErrors();
    ask([], publishedFlat(user()))->assertSessionHasErrors('contact');

    $this->travel(11)->minutes();
    ask([], publishedFlat(user()))->assertSessionHasNoErrors();
    expect(Inquiry::count())->toBe(4);
});

test('the inbox shows a publisher only their own inquiries', function () {
    asked();

    $this->actingAs($this->publisher)->get('/my/inbox')->assertInertia(fn (Page $page) => $page
        ->component('account/inbox')->has('inquiries', 1)
        ->where('inquiries.0.name', 'Sam Seeker')->where('inquiries.0.unread', true)->where('inquiries.0.status', 'new')
        ->where('unread', 1));

    $this->actingAs(user())->get('/my/inbox')->assertInertia(fn (Page $page) => $page->has('inquiries', 0));

    $this->actingAs($this->seeker)->get('/my/inbox?box=sent')->assertInertia(fn (Page $page) => $page
        ->has('inquiries', 1)->where('inquiries.0.status', 'sent'));
});

test('other people cannot open or change an inquiry', function () {
    $id = asked()->id;
    $this->actingAs(user());

    $this->get("/my/inquiries/$id")->assertForbidden();
    $this->post("/my/inquiries/$id/reply", ['body' => 'hello'])->assertForbidden();
    $this->post("/my/inquiries/$id/status", ['status' => 'closed'])->assertForbidden();
    $this->post("/my/inquiries/$id/block")->assertForbidden();
    $this->post("/my/inquiries/$id/report", ['reason' => 'spam'])->assertForbidden();

    // The seeker may read it but not act as the publisher.
    $this->actingAs($this->seeker)->post("/my/inquiries/$id/reply", ['body' => 'hello'])->assertForbidden();
    $this->post("/my/inquiries/$id/status", ['status' => 'closed'])->assertForbidden();

    expect(Inquiry::findOrFail($id)->status)->toBe('new');
});

test('admins may read for support, moderators only after a report', function () {
    $id = asked()->id;

    $this->actingAs(staff(StaffRole::Admin))->get("/my/inquiries/$id")->assertOk()
        ->assertInertia(fn (Page $page) => $page->where('inquiry.role', 'staff'));
    $this->post("/my/inquiries/$id/reply", ['body' => 'hello'])->assertForbidden();
    $this->get('/admin/inquiries')->assertOk()->assertInertia(fn (Page $page) => $page->has('rows', 1));
    expect(Inquiry::findOrFail($id)->status)->toBe('new');

    $moderator = staff(StaffRole::Moderator);
    $this->actingAs($moderator)->get("/my/inquiries/$id")->assertForbidden();
    $this->get('/admin/inquiries')->assertForbidden();

    $this->actingAs($this->publisher)->post("/my/inquiries/$id/report", ['reason' => 'abuse'])->assertSessionHasNoErrors();
    $this->actingAs($moderator)->get("/my/inquiries/$id")->assertOk();
});

test('the publisher reads, replies and changes status; the seeker sees the reply', function () {
    $id = asked()->id;

    $this->actingAs($this->publisher)->get("/my/inquiries/$id")->assertOk();
    expect(Inquiry::findOrFail($id)->status)->toBe('read');

    $this->post("/my/inquiries/$id/reply", ['body' => 'Saturday at noon works.'])->assertSessionHasNoErrors();
    expect(Inquiry::findOrFail($id)->status)->toBe('replied')
        ->and($this->seeker->notifications()->where('data->kind', 'inquiry_reply')->count())->toBe(1);

    $this->actingAs($this->seeker)->get("/my/inquiries/$id")->assertInertia(fn (Page $page) => $page
        ->where('inquiry.replies.0.body', 'Saturday at noon works.'));

    $this->actingAs($this->publisher)->post("/my/inquiries/$id/status", ['status' => 'closed']);
    $this->post("/my/inquiries/$id/reply", ['body' => 'One more thing'])
        ->assertSessionHasErrors(['contact' => __('ui')['inquiry.closed']]);
    $this->post("/my/inquiries/$id/status", ['status' => 'done'])->assertSessionHasErrors('status');
    $this->post("/my/inquiries/$id/status", ['status' => 'new'])->assertRedirect('/my/inbox');
    expect(Inquiry::findOrFail($id)->status)->toBe('new');
});

test('email addresses and unshared phone numbers are never exposed', function () {
    $this->publisher->update(['phone' => '+90 500 000 00 00']);
    $this->seeker->update(['phone' => '+90 511 111 11 11']);
    $id = asked()->id;

    foreach ([[$this->publisher, "/my/inquiries/$id"], [$this->seeker, "/my/inquiries/$id"], [$this->publisher, '/my/inbox']] as [$who, $url]) {
        $props = $this->actingAs($who)->get($url)->viewData('page')['props'];
        unset($props['auth']);
        expect(json_encode($props))->not->toContain('private-publisher', 'private-seeker', '500 000', '511 111');
    }
    $this->app['auth']->logout();
    $this->get(listingUrl($this->listing))->assertDontSee('private-publisher')->assertDontSee('500 000');
});

test('a blocked person can no longer write, and can be unblocked', function () {
    $id = asked()->id;
    $this->actingAs($this->publisher)->post("/my/inquiries/$id/block");

    $other = publishedFlat($this->publisher);
    ask([], $other)->assertSessionHasErrors(['contact' => __('ui')['inquiry.not_allowed']]);
    $this->actingAs($this->publisher)->post("/my/inquiries/$id/reply", ['body' => 'hi'])->assertSessionHasErrors('contact');

    $this->delete("/my/inquiries/$id/block");
    ask([], $other)->assertSessionHasNoErrors();
});

test('a report reaches moderators, who can suspend the sender', function () {
    $moderator = staff(StaffRole::Moderator);
    $id = asked()->id;

    $this->actingAs($this->publisher)->post("/my/inquiries/$id/report", ['reason' => 'spam', 'details' => 'Advertising']);
    $this->post("/my/inquiries/$id/report", ['reason' => 'spam']);
    $report = UserReport::sole();
    expect($report->reported_id)->toBe($this->seeker->id)
        ->and($moderator->notifications()->where('data->kind', 'user_reported')->count())->toBe(1);

    $this->actingAs($moderator)->get('/admin/moderation')->assertInertia(fn (Page $page) => $page
        ->where('reports.0.title', 'Sam Seeker'));
    $this->post("/admin/messaging/{$this->seeker->id}/suspend")->assertRedirect();
    ask([], publishedFlat(user()))->assertSessionHasErrors(['contact' => __('ui')['inquiry.not_allowed']]);

    $this->actingAs($moderator)->post("/admin/messaging/{$this->seeker->id}/restore");
    $this->post("/admin/user-reports/{$report->id}", ['status' => 'resolved']);
    expect($report->fresh()->status)->toBe('resolved');
    ask([], publishedFlat(user()))->assertSessionHasNoErrors();

    $this->actingAs($this->publisher)->post("/admin/messaging/{$this->seeker->id}/suspend")->assertForbidden();
});

test('moderation results and listing reports create notifications', function () {
    $moderator = staff(StaffRole::Moderator);
    $listing = Listing::factory()->for($this->listing->property)->create(['publisher_id' => $this->publisher->id]);
    app(ListingWorkflow::class)->transition($listing, ListingStatus::Submitted);

    $this->actingAs($moderator)->post("/admin/listings/{$listing->id}/reject", ['reason' => 'Rent is missing']);
    $rejected = $this->publisher->notifications()->where('data->kind', 'listing_rejected')->firstOrFail();
    expect($rejected->data['params']['reason'])->toBe('Rent is missing');

    app(ListingWorkflow::class)->transition($listing->refresh(), ListingStatus::Submitted, $this->publisher);
    $this->post("/admin/listings/{$listing->id}/approve");
    $this->post("/admin/listings/{$this->listing->id}/suspend", ['reason' => 'Check']);
    $this->post("/admin/listings/{$this->listing->id}/unsuspend");
    $this->post("/admin/publishers/{$this->publisher->id}/verify");

    $kinds = $this->publisher->notifications()->get()->pluck('data.kind');
    expect($kinds)->toContain('listing_approved', 'listing_suspended', 'listing_unsuspended', 'publisher_verify');

    $this->app['auth']->logout();
    $live = publishedFlat($this->publisher);
    foreach (range(1, 2) as $i) {
        $this->post("/listings/{$live->id}/report", ['reason' => 'fraud'])->assertSessionHasNoErrors();
    }
    expect($moderator->notifications()->where('data->kind', 'listing_reported')->count())->toBe(1);
});

test('notifications are private, open their page and can all be marked read', function () {
    asked();
    asked();
    $note = $this->publisher->notifications()->firstOrFail();

    $this->actingAs($this->seeker)->post("/notifications/{$note->id}/open")->assertNotFound();

    $this->actingAs($this->publisher)->get('/notifications')->assertInertia(fn (Page $page) => $page
        ->component('account/notifications')->where('unread', 2)->has('notifications', 2));
    $this->post("/notifications/{$note->id}/open")->assertRedirect($note->data['url']);
    expect($this->publisher->unreadNotifications()->count())->toBe(1);
    $this->post('/notifications/read-all');
    expect($this->publisher->unreadNotifications()->count())->toBe(0);
});

test('email goes to the log in the reader\'s language, without message text or phone', function () {
    $path = storage_path('framework/testing/mail.log');
    File::delete($path);
    config([
        'mail.default' => 'log',
        'mail.mailers.log.channel' => 'mailtest',
        'logging.channels.mailtest' => ['driver' => 'single', 'path' => $path],
    ]);
    $this->publisher->update(['locale' => 'ru']);
    $this->listing->update(['title' => 'Flat <script>x</script>']);

    asked(['message' => 'SECRET-WORDS in the message', 'phone' => '+90 555 123 45 67']);

    $mail = quoted_printable_decode(File::get($path));
    expect($mail)->toContain('private-publisher@example.com', 'Новое обращение', '/my/inquiries/', 'lang="ru"')
        ->toContain('&lt;script&gt;')
        ->not->toContain('SECRET-WORDS', '555 123');
});

test('every notification kind has a text in all six languages', function () {
    $kinds = ['inquiry_received', 'inquiry_reply', 'listing_approved', 'listing_rejected', 'listing_suspended',
        'listing_unsuspended', 'listing_reported', 'user_reported', 'publisher_verify', 'publisher_unverify',
        'publisher_suspend', 'publisher_unsuspend'];

    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);
        foreach ($kinds as $kind) {
            expect(__('ui'))->toHaveKey("notify.$kind");
        }
        $mail = (new SiteNotification('listing_rejected', '/my/listings', ['listing' => 'A', 'reason' => 'B'], true))->toMail($this->publisher);
        $html = view($mail->view[0], $mail->viewData)->render();
        expect($html)->toContain('lang="'.$locale.'"')->not->toContain(':listing', ':reason');
    }
});

test('a mail failure does not lose the inquiry', function () {
    config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'nothing']]);

    asked();

    expect($this->publisher->notifications()->count())->toBeGreaterThan(0);
});

test('guest pages do not query notifications', function () {
    Notification::fake();
    $this->get('/')->assertOk()->assertInertia(fn (Page $page) => $page->where('unread', 0));
});
