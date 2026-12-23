<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->listing = Listing::factory()->create();
    app(ListingWorkflow::class)->transition($this->listing, ListingStatus::Submitted);
});

test('the dashboard counts stored records', function () {
    $this->actingAs(staff(StaffRole::Admin))->get('/admin')->assertOk()->assertInertia(
        fn (Page $page) => $page->component('admin/overview')
            ->where('counts.pending', 1)
            ->where('market.listings', 1)
            ->where('market.properties', 1)
            ->where('market.queue.0.title', $this->listing->title)
            ->where('market.statuses.0', ['status' => 'submitted', 'value' => 1])
            ->has('market.types', 1)
            ->has('registrationDays', 14)
            ->where('moderationQueue', 1),
    );
});

test('dashboard figures follow the permissions of the viewer', function (StaffRole $role) {
    $member = staff($role);
    $may = fn (string $permission) => $member->checkPermissionTo($permission);

    $this->actingAs($member)->get('/admin')->assertOk()->assertInertia(
        function (Page $page) use ($may) {
            $props = $page->toArray()['props'];

            expect($props['market'] !== null)->toBe($may('listings.manage'))
                ->and($props['moderationQueue'] !== null)->toBe($may('listings.manage'))
                ->and($props['newInquiries'] !== null)->toBe($may('inquiries.support'))
                ->and($props['registrationDays'] !== null)->toBe($may('users.view') || $may('analytics.view'))
                ->and($props['newUsers'] !== [])->toBe($may('users.view'));
        },
    );
})->with(StaffRole::cases());

test('the menu count is not sent outside the admin area', function () {
    $this->actingAs(staff(StaffRole::Admin))->get('/dashboard')->assertInertia(
        fn (Page $page) => $page->where('moderationQueue', null),
    );
});
