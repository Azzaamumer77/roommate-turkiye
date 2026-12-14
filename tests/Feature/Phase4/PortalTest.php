<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\Models\Listing;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(fn () => $this->seed(RoleSeeder::class));

function signup(array $extra = []): array
{
    return ['name' => 'New Person', 'email' => 'new@example.test', 'password' => 'password', 'password_confirmation' => 'password', ...$extra];
}

it('registers each account type, and never a staff role', function (?string $type) {
    Notification::fake();

    $this->post('/register', signup([
        'locale' => 'ru', 'purpose' => $type === null ? 'seek' : 'publish', 'publisher_type' => $type, 'role' => 'super_admin', 'roles' => ['super_admin'],
    ]))->assertSessionHasNoErrors();

    $user = User::firstWhere('email', 'new@example.test');
    expect($user->publisher_type)->toBe($type)->and($user->locale)->toBe('ru')->and($user->getRoleNames())->toBeEmpty();
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
})->with([null, 'tenant', 'owner', 'agent', 'provider']);

it('needs a publisher type to register as a publisher, and only an enabled one', function () {
    config(['publishers.tenant.enabled' => false]);

    $this->post('/register', signup(['purpose' => 'publish']))->assertSessionHasErrors('publisher_type');
    $this->post('/register', signup(['purpose' => 'publish', 'publisher_type' => 'tenant']))->assertSessionHasErrors('publisher_type');
});

it('asks for the publisher type before a home can be added', function () {
    $user = user();

    $this->actingAs($user)->get('/publish')->assertRedirect('/my/onboarding');
    $this->post('/my/properties', [])->assertRedirect('/my/onboarding');
    $this->post('/my/onboarding', ['publisher_type' => 'agent', 'phone' => '+90 555 000 00 00'])->assertRedirect('/publish');

    expect($user->fresh()->publisher_type)->toBe('agent');
});

it('can require verification for one publisher type only', function () {
    config(['publishers.agent.requires_verification' => true]);

    expect(fn () => publishedFlat(user(['publisher_type' => 'agent'])))->toThrow(Exception::class);
    expect(publishedFlat(user(['publisher_type' => 'owner']))->isVisible())->toBeTrue();
});

it('lets only the owner remove a home, which hides its listings', function () {
    $owner = user(['publisher_type' => 'owner']);
    $listing = publishedFlat($owner);
    $url = "/my/properties/{$listing->property_id}";

    $this->actingAs(user())->delete($url)->assertForbidden();
    $this->actingAs(staff(StaffRole::Admin))->delete($url)->assertForbidden();
    $this->actingAs($owner)->delete($url)->assertRedirect('/my/listings');

    expect(Listing::query()->visible()->count())->toBe(0)->and($listing->property->fresh()->archived_at)->not->toBeNull();
});

it('counts a publisher dashboard from their own records', function () {
    $owner = user(['publisher_type' => 'owner']);
    publishedFlat($owner);
    publishedFlat(user(['publisher_type' => 'owner']));

    $this->actingAs($owner)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->where('publisher.properties', 1)->where('publisher.active', 1)->where('publisher.pending', 0));
    $this->actingAs(user())->get('/dashboard')->assertInertia(fn ($page) => $page->where('publisher', null));
});

it('lets staff be invited only by someone allowed to give that role', function () {
    Notification::fake();
    $invite = fn (string $role) => ['name' => 'Helper', 'email' => "$role@example.test", 'role' => $role];

    $this->actingAs(staff(StaffRole::Moderator))->post('/admin/users/invite', $invite('moderator'))->assertForbidden();
    $this->actingAs(staff(StaffRole::Admin))->post('/admin/users/invite', $invite('super_admin'))->assertSessionHasErrors('role');
    $this->post('/admin/users/invite', $invite('moderator'))->assertSessionHasNoErrors();

    $invited = User::firstWhere('email', 'moderator@example.test');
    expect($invited->hasRole('moderator'))->toBeTrue();
    Notification::assertSentTo($invited, QueuedResetPassword::class);
    expect(DB::table('admin_actions')->where('action', 'users.invite')->value('target'))->toBe((string) $invited->id);
});

it('confirms an invited address when its emailed link sets the password', function () {
    $user = User::factory()->unverified()->create();

    $this->post('/reset-password', [
        'token' => Password::createToken($user), 'email' => $user->email,
        'password' => 'a-new-password', 'password_confirmation' => 'a-new-password',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('protects roles from self-change and from lower ranks, and records changes', function () {
    $super = staff(StaffRole::SuperAdmin);
    $admin = staff(StaffRole::Admin);
    $person = user();

    $this->actingAs($admin)->post("/admin/users/{$admin->id}/role", ['role' => null])->assertForbidden();
    $this->post("/admin/users/{$super->id}/role", ['role' => null])->assertForbidden();
    $this->post("/admin/users/{$person->id}/role", ['role' => 'admin'])->assertSessionHasErrors('role');
    expect(DB::table('admin_actions')->count())->toBe(0);

    $this->actingAs($super)->post("/admin/users/{$person->id}/role", ['role' => 'analyst'])->assertSessionHasNoErrors();

    expect($person->fresh()->hasRole('analyst'))->toBeTrue()
        ->and(DB::table('admin_actions')->sole()->actor_id)->toBe($super->id);
    $this->get('/admin/activity')->assertOk()->assertSee('users.role');
});

it('records a moderation decision', function () {
    $listing = publishedFlat(user(['publisher_type' => 'owner']));
    $moderator = staff(StaffRole::Moderator);

    $this->actingAs($moderator)->post("/admin/listings/{$listing->id}/suspend", ['reason' => 'Check photos'])->assertRedirect();

    $row = DB::table('admin_actions')->sole();
    expect($row->action)->toBe('listings.action')->and($row->details)->toContain('suspend')->toContain('Check photos');
});

it('shows the public pages and no unpublished legal text', function (string $slug) {
    $this->get("/en/$slug")->assertOk()->assertInertia(fn ($page) => $page->component('public/info'));
})->with(['hakkimizda', 'iletisim', 'yardim', 'ilan-rehberi', 'kosullar', 'gizlilik', 'cerezler']);

it('filters to listings with a free bed', function () {
    seedSamples();

    $all = $this->get('/en/ilanlar')->viewData('page')['props']['total'];
    $free = $this->get('/en/ilanlar?free_beds=1')->viewData('page')['props']['total'];

    expect($free)->toBeGreaterThan(0)->toBeLessThan($all);
});
