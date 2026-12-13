<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Reference\ImportReferenceData;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\Neighborhood;
use App\Domains\Reference\Models\Province;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    app(ImportReferenceData::class)->run();
});

test('the import links districts and neighbourhoods to their parents', function () {
    $istanbul = Province::where('code', '34')->firstOrFail();
    $kadikoy = $istanbul->districts()->where('name', 'Kadıköy')->firstOrFail();

    expect(Province::count())->toBe(81)
        ->and($istanbul->districts()->count())->toBe(39)
        ->and($kadikoy->neighborhoods()->pluck('name'))->toContain('Caferağa');
});

test('repeating the import adds nothing and keeps staff choices', function () {
    $counts = fn () => [Province::count(), District::count(), Neighborhood::count(), Nationality::count()];
    $before = $counts();
    $province = Province::where('code', '06')->firstOrFail();
    $province->update(['is_active' => false, 'names' => ['ar' => 'أنقرة']]);

    app(ImportReferenceData::class)->run();

    expect($counts())->toBe($before)
        ->and($province->refresh()->is_active)->toBeFalse()
        ->and($province->label('ar'))->toBe('أنقرة')
        ->and($province->label('en'))->toBe('Ankara');
});

test('nationality names are localised', function () {
    $pakistan = Nationality::where('code', 'PK')->firstOrFail();

    expect($pakistan->label('tr'))->toBe('Pakistan')
        ->and($pakistan->label('ru'))->toBe('Пакистан');
});

test('selectors return only the children of the chosen parent', function () {
    $istanbul = Province::where('code', '34')->firstOrFail();
    $kadikoy = District::where('name', 'Kadıköy')->firstOrFail();

    $this->getJson("/locations/districts?province={$istanbul->id}")->assertOk()->assertJsonCount(39);
    $names = $this->getJson("/locations/neighborhoods?district={$kadikoy->id}")->assertOk()->json('*.name');

    expect($names)->toContain('Caferağa')->not->toContain('Sinanpaşa');
});

test('only staff with the permission can change reference data', function () {
    $this->seed(RoleSeeder::class);
    $province = Province::firstOrFail();
    $url = "/admin/reference/provinces/{$province->id}";

    $this->actingAs(user())->patch($url, ['is_active' => false])->assertForbidden();
    $this->actingAs(staff(StaffRole::Moderator))->patch($url, ['is_active' => false])->assertForbidden();
    $this->actingAs(staff(StaffRole::Admin))->patch($url, ['is_active' => false])->assertRedirect();

    expect($province->refresh()->is_active)->toBeFalse();
    $this->actingAs(staff(StaffRole::Admin))->get('/admin/locations')->assertOk();
});

test('province codes are the plate numbers', function () {
    expect(Province::whereIn('code', ['01', '06', '34', '81'])->orderBy('code')->pluck('name')->all())
        ->toBe(['Adana', 'Ankara', 'İstanbul', 'Düzce']);
});
