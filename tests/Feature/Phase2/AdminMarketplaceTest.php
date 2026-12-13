<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingReport;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->listing = Listing::factory()->create();
    app(ListingWorkflow::class)->transition($this->listing, ListingStatus::Submitted);
    $this->moderator = staff(StaffRole::Moderator);
    $this->url = "/admin/listings/{$this->listing->id}";
});

function publish(Listing $listing): void
{
    app(ListingWorkflow::class)->transition($listing->refresh(), ListingStatus::Published);
}

test('a moderator sees the queue and approves', function () {
    $this->actingAs($this->moderator)->get('/admin/moderation')->assertOk()->assertInertia(
        fn (Page $page) => $page->component('admin/records')->has('rows', 1),
    );
    $this->post("$this->url/approve")->assertSessionHasNoErrors();

    expect($this->listing->refresh()->status)->toBe(ListingStatus::Approved);
});

test('rejecting needs a reason that the publisher can read', function () {
    $this->actingAs($this->moderator)->post("$this->url/reject")->assertSessionHasErrors('reason');
    $this->post("$this->url/reject", ['reason' => 'Photos are missing'])->assertSessionHasNoErrors();

    $this->actingAs($this->listing->publisher)->get('/my/listings')->assertInertia(
        fn (Page $page) => $page->where('listings.0.status', 'rejected')->where('listings.0.reason', 'Photos are missing'),
    );
});

test('a suspension hides the listing and the publisher cannot undo it', function () {
    $this->actingAs($this->moderator)->post("$this->url/approve");
    publish($this->listing);
    $this->post("$this->url/suspend")->assertSessionHasNoErrors();

    expect($this->listing->refresh()->isVisible())->toBeFalse();
    $this->actingAs($this->listing->publisher)->post("/my/listings/{$this->listing->id}/status", ['to' => 'published'])
        ->assertSessionHasErrors('to');
});

test('suspending a publisher hides their listings', function () {
    $this->actingAs($this->moderator)->post("$this->url/approve");
    publish($this->listing);
    $publisher = $this->listing->publisher;

    $this->post("/admin/publishers/{$publisher->id}/suspend")->assertRedirect();
    expect($this->listing->refresh()->isVisible())->toBeFalse();

    $this->post("/admin/publishers/{$this->moderator->id}/verify")->assertForbidden();
});

test('a report reaches the queue and can be resolved', function () {
    $this->actingAs($this->moderator)->post("$this->url/approve");
    publish($this->listing);
    auth()->logout();

    $this->post("/listings/{$this->listing->id}/report", ['reason' => 'fraud'])->assertSessionHasNoErrors();
    $report = ListingReport::firstOrFail();
    $this->actingAs($this->moderator)->post("/admin/reports/{$report->id}", ['status' => 'resolved'])->assertRedirect();

    expect($report->refresh()->status)->toBe('resolved')->and($report->handled_by)->toBe($this->moderator->id);
});

test('ordinary users and analysts cannot moderate', function () {
    foreach ([user(), staff(StaffRole::Analyst), $this->listing->publisher] as $someone) {
        $this->actingAs($someone)->post("$this->url/approve")->assertForbidden();
        $this->actingAs($someone)->get('/admin/properties')->assertForbidden();
    }

    expect($this->listing->refresh()->status)->toBe(ListingStatus::Submitted);
});

test('archiving a property archives its listings and they can be searched for', function () {
    $admin = staff(StaffRole::Admin);
    $this->actingAs($admin)->post("/admin/properties/{$this->listing->property_id}/archive")->assertRedirect();

    expect($this->listing->refresh()->archived_at)->not->toBeNull();
    $this->get('/admin/listings?status=archived')->assertInertia(fn (Page $page) => $page->has('rows', 1));
    $this->get('/admin/listings?q=zzzz')->assertInertia(fn (Page $page) => $page->has('rows', 0));
    $this->get('/admin/properties?status=archived')->assertOk();
    $this->get('/admin/publishers')->assertOk();
});
