<?php

use Inertia\Testing\AssertableInertia as Page;

it('lets guests search and filter', function () {
    $this->get('/ilanlar')->assertOk()->assertInertia(
        fn (Page $page) => $page->component('public/search')->has('listings', 12),
    );

    $this->get('/ilanlar?province=Ankara&rent_max=15000')->assertInertia(
        fn (Page $page) => $page->has('listings', 1)->where('listings.0.province', 'Ankara'),
    );

    $this->get('/ilanlar?gender=female&bills_included=1&sort=price_asc')->assertInertia(
        fn (Page $page) => $page->has('listings', 3)->where('listings.0.rent', 6500),
    );
});

it('ignores invalid filter values instead of failing', function () {
    $this->get('/ilanlar?rent_max=lots&category=castle&province[]=x')->assertOk()->assertInertia(
        fn (Page $page) => $page->has('listings', 12),
    );
});

it('does not reveal a suppressed university through search', function () {
    // The Kadıköy home has residents at Marmara but too few to publish them.
    $this->get('/ilanlar?district=Kadıköy')->assertInertia(
        fn (Page $page) => $page->where('listings.0.household.universities', null),
    );

    // Medipol is published for the Beykoz home, so it can be searched.
    $this->get('/ilanlar?university=medipol')->assertInertia(
        fn (Page $page) => $page->has('listings', 1)->where('listings.0.district', 'Beykoz'),
    );
});

it('never sends residents or street addresses to the browser', function () {
    $this->get('/ilanlar')->assertInertia(
        fn (Page $page) => $page->missing('listings.0.residents')->missing('listings.0.street'),
    );
});

it('renders link preview tags with image, title and price', function () {
    $this->get('/ilan/kazimdirik-bornova-bed-space-9')
        ->assertOk()
        ->assertSee('property="og:title"', false)
        ->assertSee('6.500 TL')
        ->assertSee('/preview/scene-', false)
        ->assertSee('hreflang="ur"', false)
        ->assertSee('noindex', false);
});

it('redirects an outdated slug and returns 404 for a missing listing', function () {
    $this->get('/en/ilan/old-title-9')->assertRedirect('/en/ilan/kazimdirik-bornova-bed-space-9');
    $this->get('/ilan/nothing-999')->assertNotFound();
    $this->get('/ilan/no-number')->assertNotFound();
});
