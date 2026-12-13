<?php

use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\Province;
use App\Domains\Reference\Models\University;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(fn () => seedSamples());

it('lets guests search and filter', function () {
    $ankara = Province::where('code', '06')->value('id');

    $this->get('/ilanlar')->assertOk()->assertInertia(
        fn (Page $page) => $page->component('public/search')->has('listings', 12)->where('total', 12),
    );

    $this->get("/ilanlar?province=$ankara&rent_max=15000")->assertInertia(
        fn (Page $page) => $page->has('listings', 1)->where('listings.0.province', 'Ankara'),
    );

    $this->get('/ilanlar?gender=female&bills_included=1&sort=price_asc')->assertInertia(
        fn (Page $page) => $page->has('listings', 3)->where('listings.0.rent', 6500),
    );

    $this->get('/ilanlar?category=bed_space&sort=price_desc')->assertInertia(
        fn (Page $page) => $page->has('listings', 2)->where('listings.0.rent', 8500),
    );
});

it('ignores invalid filter values instead of failing', function () {
    $this->get('/ilanlar?rent_max=lots&category=castle&province[]=x')->assertOk()->assertInertia(
        fn (Page $page) => $page->has('listings', 12),
    );
});

it('does not reveal a suppressed university through search or the listing', function () {
    $marmara = University::where('name', 'like', 'Marmara%')->value('id');
    $kadikoy = District::where('name', 'Kadıköy')->value('id');

    // Two residents there attend Marmara or have no publishable group.
    $this->get(listingUrl(sampleListing('shared_room', 'Kadıköy')))->assertInertia(
        fn (Page $page) => $page->where('listing.household.universities', null)->where('listing.household.gender_split', null),
    );

    // The publisher marked Marmara as nearby, so it may still be found.
    $this->get("/ilanlar?university=$marmara&district=$kadikoy")->assertInertia(
        fn (Page $page) => $page->has('listings', 1),
    );
});

it('shows published household groups by name', function () {
    $this->get(listingUrl(sampleListing('private_room', 'Sarıyer'), '/en'))->assertInertia(
        fn (Page $page) => $page->where('listing.household.universities.groups.0.count', 3)
            ->where('listing.household.nationalities.contributors', 6),
    );
});

it('never sends residents or street addresses to the browser', function () {
    $listing = sampleListing('private_room', 'Sarıyer');
    $listing->property->update(['address' => 'Secret Street 1', 'latitude' => 41.0851234, 'longitude' => 29.0561234]);

    $this->get(listingUrl($listing))
        ->assertDontSee('Secret Street')
        ->assertDontSee('41.0851')
        ->assertInertia(fn (Page $page) => $page->missing('listing.address')->where('listing.lat', 41.09));
});

it('renders link preview tags with image, title and price', function () {
    $this->get(listingUrl(sampleListing('bed_space', 'Bornova')))
        ->assertOk()
        ->assertSee('property="og:title"', false)
        ->assertSee('6.500 TL')
        ->assertSee('/preview/scene-', false)
        ->assertSee('hreflang="ur"', false)
        ->assertSee('noindex', false);
});

it('redirects an outdated slug and returns 404 for a missing listing', function () {
    $listing = sampleListing('bed_space', 'Bornova');

    $this->get("/en/ilan/old-title-{$listing->id}")->assertRedirect(listingUrl($listing, '/en'));
    $this->get('/ilan/nothing-999999')->assertNotFound();
    $this->get('/ilan/no-number')->assertNotFound();
});
