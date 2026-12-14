<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Media\PhotoLibrary;
use App\Domains\Property\Models\Property;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    Storage::fake('media');
    $this->seed(RoleSeeder::class);
    $this->owner = user(['publisher_type' => 'owner']);
    $this->property = Property::factory()->create(['owner_id' => $this->owner->id]);
    $this->url = "/my/properties/{$this->property->id}/photos";
});

function photo(string $name = 'room.jpg', int $width = 1600, int $height = 1200): UploadedFile
{
    return UploadedFile::fake()->image($name, $width, $height);
}

/** A path that stays readable: a fake upload removes its file when released. */
function photoPath(): string
{
    static $kept = [];
    $kept[] = $file = photo();

    return $file->getRealPath();
}

function liveListing(Property $property): Listing
{
    $listing = Listing::factory()->for($property)->create();
    foreach ([ListingStatus::Submitted, ListingStatus::Approved, ListingStatus::Published] as $status) {
        app(ListingWorkflow::class)->transition($listing, $status);
    }

    return $listing;
}

test('the owner uploads several photos and smaller WebP versions are made', function () {
    $this->actingAs($this->owner);
    foreach (['a.jpg', 'b.jpeg', 'c.png', 'd.webp'] as $name) {
        $this->post($this->url, ['photo' => photo($name, 2400, 1600)])->assertSessionHasNoErrors();
    }

    $photos = $this->property->photos()->get();
    expect($photos->pluck('position')->all())->toBe([1, 2, 3, 4]);

    foreach (['large' => 1920, 'card' => 800, 'thumb' => 320] as $variant => $width) {
        $info = getimagesizefromstring(Storage::disk('media')->get($photos[0]->path($variant)));
        expect($info[0])->toBe($width)->and($info['mime'])->toBe('image/webp');
    }
    // Only the re-encoded versions are kept, under a random folder.
    expect(Storage::disk('media')->allFiles())->toHaveCount(12)
        ->and($photos[0]->uuid)->toHaveLength(36);
});

test('small pictures are not enlarged', function () {
    $this->actingAs($this->owner)->post($this->url, ['photo' => photo('a.jpg', 500, 400)])->assertSessionHasNoErrors();

    expect(PropertyPhoto::firstOrFail()->only(['width', 'height']))->toBe(['width' => 500, 'height' => 400]);
});

test('unsuitable files are refused', function (Closure $file, string $reason) {
    $this->actingAs($this->owner)->post($this->url, ['photo' => $file()])
        ->assertSessionHasErrors(['photo' => __('ui')[$reason]]);

    expect(PropertyPhoto::count())->toBe(0)->and(Storage::disk('media')->allFiles())->toBe([]);
})->with([
    'a gif' => [fn () => photo('a.gif'), 'media.type'],
    'a picture named .php' => [fn () => UploadedFile::fake()->createWithContent('shell.php', photo()->getContent()), 'media.type'],
    'text named .jpg' => [fn () => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;'), 'media.invalid'],
    'a broken image' => [fn () => UploadedFile::fake()->createWithContent('a.png', "\x89PNG\r\n\x1a\nnot really"), 'media.invalid'],
    'too heavy' => [fn () => photo()->size(9000), 'media.too_large'],
    'too small' => [fn () => photo('a.jpg', 200, 200), 'media.too_small'],
]);

test('content hidden inside a picture does not survive', function () {
    $file = UploadedFile::fake()->createWithContent('a.jpg', photo()->getContent().'<?php system($_GET["c"]); ?>');
    $this->actingAs($this->owner)->post($this->url, ['photo' => $file])->assertSessionHasNoErrors();

    foreach (Storage::disk('media')->allFiles() as $path) {
        expect(Storage::disk('media')->get($path))->not->toContain('<?php');
    }
});

test('the number of photos is limited', function () {
    config(['media.max_per_property' => 1]);
    $this->actingAs($this->owner)->post($this->url, ['photo' => photo()]);
    $this->post($this->url, ['photo' => photo()])->assertSessionHasErrors(['photo' => __('ui')['media.too_many']]);

    expect(PropertyPhoto::count())->toBe(1)->and(Storage::disk('media')->allFiles())->toHaveCount(3);
});

test('the order can be changed, the first being the cover, and photos deleted', function () {
    $this->actingAs($this->owner);
    foreach (range(1, 3) as $ignored) {
        $this->post($this->url, ['photo' => photo()]);
    }
    [$a, $b, $c] = $this->property->photos()->get()->all();
    $foreign = app(PhotoLibrary::class)->add(Property::factory()->create(), photoPath(), null);

    $this->patch("{$this->url}/order", ['ids' => [$c->id, $foreign->id, $a->id, $b->id]])->assertSessionHasNoErrors();
    expect($this->property->photos()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($foreign->refresh()->position)->toBe(1);

    $this->delete("/my/photos/{$c->id}")->assertNotFound();
    $this->delete("/my/photos/{$c->uuid}")->assertRedirect();
    expect($this->property->photos()->pluck('id')->all())->toBe([$a->id, $b->id])
        ->and(Storage::disk('media')->exists($c->path('large')))->toBeFalse()
        ->and(Storage::disk('media')->exists($a->path('large')))->toBeTrue();
});

test('nobody else can add, order or delete photos, and admins can', function () {
    $photo = app(PhotoLibrary::class)->add($this->property, photoPath(), null);

    foreach ([user(), staff(StaffRole::Analyst)] as $stranger) {
        $this->actingAs($stranger);
        $this->post($this->url, ['photo' => photo()])->assertForbidden();
        $this->patch("{$this->url}/order", ['ids' => [$photo->id]])->assertForbidden();
        $this->delete("/my/photos/{$photo->uuid}")->assertForbidden();
    }
    expect(PropertyPhoto::count())->toBe(1);

    $this->actingAs(staff(StaffRole::Admin))->delete("/my/photos/{$photo->uuid}")->assertRedirect();
    expect(PropertyPhoto::count())->toBe(0);
});

test('a guest cannot upload', function () {
    $this->post($this->url, ['photo' => photo()])->assertRedirect('/login');
});

test('photos of an unpublished home stay private', function () {
    $photo = app(PhotoLibrary::class)->add($this->property, photoPath(), null);
    $url = $photo->url('card');

    $this->get($url)->assertNotFound();
    $this->actingAs(user())->get($url)->assertNotFound();
    $this->actingAs($this->owner)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs(staff(StaffRole::Admin))->get($url)->assertOk();

    $listing = liveListing($this->property);
    auth()->logout();
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get("/media/{$photo->uuid}/original.webp")->assertNotFound();

    app(ListingWorkflow::class)->transition($listing, ListingStatus::Paused);
    $this->get($url)->assertNotFound();
});

test('the public pages show the photos, cover first, or an empty state', function (string $locale) {
    $listing = liveListing($this->property);
    $prefix = $locale === 'tr' ? '' : "/$locale";

    $this->get(listingUrl($listing, $prefix))->assertInertia(fn (Page $page) => $page->where('listing.images', []));

    $first = app(PhotoLibrary::class)->add($this->property, photoPath(), null);
    $second = app(PhotoLibrary::class)->add($this->property, photoPath(), null);
    app(PhotoLibrary::class)->reorder($this->property, [$second->id, $first->id]);

    $this->get(listingUrl($listing, $prefix))
        ->assertSee(url($second->url('large')), false)
        ->assertInertia(fn (Page $page) => $page->has('listing.images', 2)
            ->where('listing.images.0.large', $second->url('large')));
    $this->get("$prefix/ilanlar")->assertInertia(
        fn (Page $page) => $page->where('listings.0.images.0.card', $second->url('card')),
    );
})->with(['tr', 'en', 'ur', 'ar', 'ru', 'es']);

test('publisher and admin lists show the cover', function () {
    $listing = liveListing($this->property);
    $listing->publisher_id = $this->owner->id;
    $listing->save();
    $photo = app(PhotoLibrary::class)->add($this->property, photoPath(), null);

    $this->actingAs($this->owner)->get('/my/listings')->assertInertia(
        fn (Page $page) => $page->where('listings.0.image', $photo->url('thumb'))->where('properties.0.image', $photo->url('thumb')),
    );
    $this->get("/my/properties/{$this->property->id}/edit")->assertInertia(
        fn (Page $page) => $page->where('property.photos.0.uuid', $photo->uuid)->where('photoLimits.count', 20),
    );
    $this->actingAs(staff(StaffRole::Admin))->get('/admin/listings')->assertInertia(
        fn (Page $page) => $page->where('rows.0.image', $photo->url('thumb')),
    );
});

test('a sideways phone picture is turned upright and its camera data removed', function () {
    // A minimal EXIF block saying "turn a quarter clockwise to view" (6).
    $exif = "Exif\0\0".'MM'.pack('nNnnnNnnN', 42, 8, 1, 0x0112, 3, 1, 6, 0, 0);
    $jpeg = photo('a.jpg', 800, 400)->getContent();
    $turned = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

    $this->actingAs($this->owner)
        ->post($this->url, ['photo' => UploadedFile::fake()->createWithContent('a.jpg', $turned)])
        ->assertSessionHasNoErrors();
    $photo = PropertyPhoto::firstOrFail();

    expect($photo->only(['width', 'height']))->toBe(['width' => 400, 'height' => 800])
        ->and(Storage::disk('media')->get($photo->path('large')))->not->toContain('Exif');
});
