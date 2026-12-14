<?php

use App\Domains\Analytics\UsageReport;
use App\Domains\Identity\StaffRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('reports zero when nothing has happened', function () {
    expect(array_sum(app(UsageReport::class)->lastDays(30)['totals']))->toBe(0);
});

it('counts real page views and registrations, but not crawlers', function () {
    $this->get('/')->assertOk();
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();
    $this->withHeader('User-Agent', 'Mozilla/5.0')->post('/register', [
        'name' => 'New Person', 'email' => 'new@example.test', 'password' => 'password', 'password_confirmation' => 'password',
    ]);

    $totals = app(UsageReport::class)->lastDays(30)['totals'];

    expect($totals['page_views'])->toBe(1)->and($totals['registrations'])->toBe(1);
    expect(DB::table('events')->whereNotNull('session_hash')->count())->toBeGreaterThan(0);
});

it('gives the dashboard recorded figures', function () {
    $this->actingAs(staff(StaffRole::Analyst))->get('/admin/analytics')->assertOk()
        ->assertInertia(fn ($page) => $page->where('totals.page_views', 0)->where('days', 30));
});
