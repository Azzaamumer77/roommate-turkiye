<?php

use App\Domains\Property\Models\Property;
use App\Domains\Property\NearbyUniversities;
use App\Domains\Property\PublicLocation;
use App\Domains\Reference\ImportReferenceData;
use App\Domains\Reference\Models\University;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Page;

/** Distinctive digits, so a leak of the pin anywhere in a response is found. */
const PIN = ['latitude' => 41.0137913, 'longitude' => 29.0876543];

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->publisher = user(['publisher_type' => 'owner']);
    $this->listing = publishedFlat($this->publisher);
    $this->property = $this->listing->property;
    $this->property->district->update(['latitude' => 40.99, 'longitude' => 29.03]);
    $this->property->fill([...PIN, 'address' => 'Gizli Sokak 17'])->save();
    config(['maps.style_url' => 'https://maps.example.test/style.json']);
});

function university(string $name, ?float $lat, ?float $lng): University
{
    return University::create(['code' => "test-$name", 'name' => $name, 'latitude' => $lat, 'longitude' => $lng]);
}

test('the public point is the centre of a grid square and follows the pin', function () {
    [$lat, $lng] = PublicLocation::of(...array_values(PIN));
    expect((float) $this->property->public_latitude)->toBe($lat)->and((float) $this->property->public_longitude)->toBe($lng)
        ->and($lat)->toBe(41.015)->and($lng)->toBe(29.082)
        ->and(NearbyUniversities::km(PIN['latitude'], PIN['longitude'], $lat, $lng) * 1000)->toBeLessThan(PublicLocation::RADIUS_METRES);

    // Anywhere else in the square looks the same from outside.
    expect(PublicLocation::of(41.0101, 29.0761))->toBe([$lat, $lng]);

    $this->property->update(['latitude' => 41.0305]);
    expect((float) $this->property->public_latitude)->toBe(41.035);

    $this->property->update(['latitude' => null, 'longitude' => null]);
    expect($this->property->public_latitude)->toBeNull();
});

test('a publisher sets and moves the pin through the property form', function () {
    $form = [
        'title' => 'Flat', 'property_type_id' => $this->property->property_type_id,
        'province_id' => $this->property->province_id, 'district_id' => $this->property->district_id,
        'total_rooms' => 3, 'bedrooms' => 2, 'bathrooms' => 1, 'furnished' => 'full', 'heating' => 'combi',
    ];
    $this->actingAs($this->publisher)->post('/my/properties', [...$form, 'latitude' => 39.9251, 'longitude' => 32.8371])
        ->assertSessionHasNoErrors();
    $made = Property::query()->latest('id')->firstOrFail();
    expect([(float) $made->public_latitude, (float) $made->public_longitude])->toBe(PublicLocation::of(39.9251, 32.8371));

    $this->patch("/my/properties/{$made->id}", [...$form, 'latitude' => 39.9551, 'longitude' => 32.8371])->assertSessionHasNoErrors();
    expect((float) $made->refresh()->public_latitude)->toBe(39.955);

    // A request cannot choose the public point, and the pin must be in the country.
    $this->patch("/my/properties/{$made->id}", [...$form, 'latitude' => 39.9551, 'longitude' => 32.8371, 'public_latitude' => 39.9551])
        ->assertSessionHasNoErrors();
    expect((float) $made->refresh()->public_latitude)->toBe(39.955);
    $this->patch("/my/properties/{$made->id}", [...$form, 'latitude' => 51.5, 'longitude' => 0.1])->assertSessionHasErrors('latitude');

    // Only the owner gets the pin back.
    $this->get("/my/properties/{$made->id}/edit")->assertInertia(fn (Page $page) => $page->where('property.latitude', '39.9551000'));
    $this->actingAs(user())->get("/my/properties/{$made->id}/edit")->assertForbidden();
});

test('no public response contains the pin or the address', function () {
    $urls = [listingUrl($this->listing), listingUrl($this->listing, '/en'), '/ilanlar', '/ilanlar?view=map', '/',
        "/listing-cards?ids={$this->listing->id}", '/en/ilanlar?view=map'];

    foreach ($urls as $url) {
        $body = $this->get($url)->assertOk()->getContent();
        expect($body)->not->toContain('41.013', '29.0876', 'Gizli', 'public_latitude');
    }

    expect($this->property->toArray())->not->toHaveKeys(['latitude', 'longitude', 'address']);
});

test('listing pages and map markers use the same approximate point', function () {
    $this->get(listingUrl($this->listing))->assertInertia(fn (Page $page) => $page
        ->where('listing.location', 'area')->where('listing.lat', 41.015)->where('listing.lng', 29.082));
    $this->get('/ilanlar?view=map')->assertInertia(fn (Page $page) => $page
        ->has('markers', 1)->where('markers.0.lat', 41.015)->where('markers.0.lng', 29.082)
        ->where('markers.0.id', $this->listing->id)->where('map.style', 'https://maps.example.test/style.json'));

    $this->property->update(['latitude' => null, 'longitude' => null]);
    $this->get(listingUrl($this->listing))->assertInertia(fn (Page $page) => $page
        ->where('listing.location', 'district')->where('listing.lat', 40.99));
});

test('markers follow the filters and are only sent for the map', function () {
    $other = publishedFlat(user());
    $other->update(['rent' => 99000]);

    $this->get('/ilanlar')->assertInertia(fn (Page $page) => $page->where('markers', null));
    $this->get('/ilanlar?view=map')->assertInertia(fn (Page $page) => $page->has('markers', 2));
    $this->get('/ilanlar?view=map&rent_min=90000')->assertInertia(fn (Page $page) => $page
        ->has('markers', 1)->where('markers.0.id', $other->id));
    $this->get('/ilanlar?view=map&rent_min=999999')->assertInertia(fn (Page $page) => $page->has('markers', 0));
});

test('university distances are straight lines from the public point', function () {
    // One degree of latitude.
    expect(NearbyUniversities::km(40, 29, 41, 29))->toEqualWithDelta(111.2, 0.1);

    university('Near', 41.042, 29.082);   // 3.0 km north of the public point
    university('Closest', 41.016, 29.083);
    university('Far', 41.5, 29.082);
    $unknown = university('Unknown', null, null);
    $this->property->universities()->sync([$unknown->id]);

    $expected = [['name' => 'Closest', 'km' => 0.5], ['name' => 'Near', 'km' => 3.0], ['name' => 'Unknown', 'km' => null]];
    expect(app(NearbyUniversities::class)->of($this->property->refresh()))->toEqual($expected);

    // Moving within the square changes nothing anyone can measure.
    $this->property->update(['latitude' => 41.0191, 'longitude' => 29.0779]);
    expect(app(NearbyUniversities::class)->of($this->property->refresh()))->toEqual($expected);

    $this->get(listingUrl($this->listing))->assertInertia(fn (Page $page) => $page->has('listing.universities', 3));
});

test('without a pin no distance is claimed', function () {
    $near = university('Near', 41.0, 29.03);
    $this->property->universities()->sync([$near->id]);
    $this->property->update(['latitude' => null, 'longitude' => null]);

    expect(app(NearbyUniversities::class)->of($this->property->refresh()))->toEqual([['name' => 'Near', 'km' => null]]);
});

test('imported universities keep blank coordinates blank', function () {
    app(ImportReferenceData::class)->run();

    $known = University::query()->where('code', 'Q896267')->firstOrFail();
    expect((float) $known->latitude)->toBeGreaterThan(41.0)
        ->and(University::query()->whereNull('latitude')->count())->toBeGreaterThan(50)
        ->and(University::query()->whereNotNull('latitude')->count())->toBeGreaterThan(100);
});

test('the pin picker starts at the chosen district', function () {
    $this->getJson("/locations/center?district={$this->property->district_id}")->assertExactJson(['lat' => 40.99, 'lng' => 29.03]);
    $this->getJson('/locations/center?district=999999')->assertOk()->assertExactJson([]);
});
