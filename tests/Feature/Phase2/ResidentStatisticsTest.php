<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\Models\ResidentCount;
use App\Domains\Property\Models\Property;
use App\Domains\Reference\ImportReferenceData;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\PropertyType;
use App\Domains\Reference\Models\University;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    app(ImportReferenceData::class)->run();
    $this->seed(RoleSeeder::class);
    $this->owner = user(['publisher_type' => 'owner']);
    [$this->koc, $this->beykoz] = University::query()->whereIn('name', ['Koç Üniversitesi', 'Beykoz Üniversitesi'])->orderByDesc('name')->pluck('id')->all();
    $this->pakistan = Nationality::where('code', 'PK')->value('id');
    $this->english = Language::where('code', 'en')->value('id');
});

function homeInput(array $residents = []): array
{
    $district = District::where('name', 'Kadıköy')->firstOrFail();

    return [
        'title' => 'Flat with residents', 'property_type_id' => PropertyType::where('code', 'apartment')->value('id'),
        'province_id' => $district->province_id, 'district_id' => $district->id,
        'total_rooms' => 4, 'bedrooms' => 3, 'bathrooms' => 1, 'furnished' => 'full', 'heating' => 'combi',
        ...$residents,
    ];
}

function row(int|string $id, int|string $count): array
{
    return ['id' => (string) $id, 'count' => (string) $count];
}

function publicListing(Property $property): Listing
{
    $listing = Listing::factory()->for($property)->create();
    foreach ([ListingStatus::Submitted, ListingStatus::Approved, ListingStatus::Published] as $status) {
        app(ListingWorkflow::class)->transition($listing, $status);
    }

    return $listing;
}

test('a publisher reports statistics when creating a property and updates them later', function () {
    $this->actingAs($this->owner)->post('/my/properties', homeInput([
        'residents_total' => '8',
        'resident_universities' => [row($this->koc, 4), row($this->beykoz, 3), row('other', 1)],
        'resident_nationalities' => [row($this->pakistan, 4)],
        'resident_languages' => [row($this->english, 5), ['id' => '', 'count' => '']],
    ]))->assertSessionHasNoErrors();

    $property = Property::firstOrFail();
    expect($property->residents_total)->toBe(8)
        ->and($property->residentCounts)->toHaveCount(5)
        ->and($property->residentsUpdatedBy->id)->toBe($this->owner->id)
        ->and($property->residents_updated_at)->not->toBeNull();

    // Saving the same figures keeps the date; changing them moves it.
    $first = $property->residents_updated_at;
    $this->travel(1)->days();
    $same = [
        'residents_total' => '8',
        'resident_universities' => [row($this->koc, 4), row($this->beykoz, 3), row('other', 1)],
        'resident_nationalities' => [row($this->pakistan, 4)],
        'resident_languages' => [row($this->english, 5)],
    ];
    $this->patch("/my/properties/{$property->id}", homeInput($same))->assertSessionHasNoErrors();
    expect($property->refresh()->residents_updated_at->equalTo($first))->toBeTrue();

    // Rows can be removed.
    $this->patch("/my/properties/{$property->id}", homeInput(['residents_total' => '6', 'resident_universities' => [row($this->koc, 3)]]))
        ->assertSessionHasNoErrors();
    expect($property->refresh()->residentCounts()->count())->toBe(1)
        ->and($property->residents_updated_at->greaterThan($first))->toBeTrue();

    $this->get("/my/properties/{$property->id}/edit")->assertInertia(
        fn (Page $page) => $page->where('property.residents_total', 6)->where('property.resident_universities.0.count', '3'),
    );
});

test('every figure is optional and totals need not match', function () {
    $this->actingAs($this->owner)->post('/my/properties', homeInput())->assertSessionHasNoErrors();
    $this->post('/my/properties', homeInput(['residents_total' => '5']))->assertSessionHasNoErrors();
    $this->post('/my/properties', homeInput(['residents_total' => '9', 'resident_nationalities' => [row($this->pakistan, 3)]]))
        ->assertSessionHasNoErrors();

    expect(Property::count())->toBe(3)->and(ResidentCount::count())->toBe(1);
});

test('impossible figures are refused', function (array $residents, string $field) {
    $residents = array_map(fn ($value) => is_array($value)
        ? array_map(fn (array $r) => row($r[0] === 'koc' ? $this->koc : $r[0], $r[1]), $value)
        : $value, $residents);

    $this->actingAs($this->owner)->post('/my/properties', homeInput($residents))->assertSessionHasErrors($field);
    expect(Property::count())->toBe(0);
})->with([
    'a group above the total' => [['residents_total' => '3', 'resident_universities' => [['koc', 4]]], 'resident_universities.0.count'],
    'universities adding up above the total' => [['residents_total' => '5', 'resident_universities' => [['koc', 3], ['other', 3]]], 'resident_universities'],
    'groups without a total' => [['residents_total' => '', 'resident_universities' => [['koc', 2]]], 'residents_total'],
    'the same group twice' => [['residents_total' => '9', 'resident_universities' => [['koc', 2], ['koc', 2]]], 'resident_universities.0.id'],
    'a row without a number' => [['residents_total' => '9', 'resident_universities' => [['koc', '']]], 'resident_universities.0.count'],
]);

test('messages are translated', function (string $locale) {
    $this->owner->update(['locale' => $locale]);
    app()->setLocale($locale);

    $this->actingAs($this->owner)
        ->post('/my/properties', homeInput(['residents_total' => '1', 'resident_universities' => [row($this->koc, 2)]]))
        ->assertSessionHasErrors(['resident_universities.0.count' => trans('ui', [], $locale)['rule.residents_over_total']]);
})->with(['tr', 'en', 'ur', 'ar', 'ru', 'es']);

test('only the owner and administrators can change the figures', function () {
    $property = Property::factory()->create(['owner_id' => $this->owner->id]);
    $input = homeInput(['residents_total' => '4']);

    $this->actingAs(user())->patch("/my/properties/{$property->id}", $input)->assertForbidden();
    expect($property->refresh()->residents_total)->toBeNull();

    $admin = staff(StaffRole::Admin);
    $this->actingAs($admin)->patch("/my/properties/{$property->id}", $input)->assertSessionHasNoErrors();
    expect($property->refresh()->residents_total)->toBe(4)->and($property->residentsUpdatedBy->id)->toBe($admin->id);

    $this->get('/admin/properties')->assertOk()->assertSee($admin->name);
});

test('the public page shows only what may be published', function (string $locale) {
    $property = Property::factory()->create(['owner_id' => $this->owner->id]);
    $this->actingAs($this->owner)->patch("/my/properties/{$property->id}", homeInput([
        'residents_total' => '8',
        'resident_universities' => [row($this->koc, 4), row($this->beykoz, 2), row('other', 1)],
        'resident_nationalities' => [row($this->pakistan, 7)],
    ]))->assertSessionHasNoErrors();
    $url = listingUrl(publicListing($property->refresh()), $locale === 'tr' ? '' : "/$locale");
    auth()->logout();

    $this->get($url)->assertOk()->assertInertia(fn (Page $page) => $page
        ->where('listing.household.total', null)
        ->has('listing.household.universities', 1)
        ->where('listing.household.universities.0.count', 4)
        ->where('listing.household.nationalities.0.count', 7)
        ->where('listing.household.languages', [])
        ->missing('listing.household.gender_split'));

    // A search by the suppressed university finds nothing.
    $this->get("/ilanlar?university={$this->beykoz}")->assertInertia(fn (Page $page) => $page->has('listings', 0));
    $this->get("/ilanlar?university={$this->koc}")->assertInertia(fn (Page $page) => $page->has('listings', 1));
})->with(['tr', 'en', 'ur', 'ar', 'ru', 'es']);
