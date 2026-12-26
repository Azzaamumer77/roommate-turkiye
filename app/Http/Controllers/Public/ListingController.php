<?php

namespace App\Http\Controllers\Public;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingReport;
use App\Domains\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function show(Request $request, string $slug, ListingPresenter $presenter, EventRecorder $events): Response|RedirectResponse
    {
        abort_unless(preg_match('/-(\d{1,9})$/', $slug, $matches) === 1, 404);
        $listing = Listing::with(ListingPresenter::RELATIONS)->findOrFail((int) $matches[1]);

        // The publisher and staff may preview a listing that is not public.
        $visible = $listing->isVisible();
        abort_unless($visible || ($request->user() !== null && Gate::allows('view', $listing)), 404);

        $canonical = $presenter->slug($listing);
        $path = '/ilan/'.$canonical;

        if ($slug !== $canonical) {
            return redirect(Locales::path($path, app()->getLocale()), 301);
        }

        if ($visible) {
            $events->record(EventName::ListingViewed, $listing->id);
        }

        $data = $presenter->detail($listing);
        $title = __('ui')['category.'.$data['category']].' · '.$data['neighborhood'].', '.$data['district'];
        $price = number_format((float) $listing->rent, 0, ',', '.').' TL';

        return Inertia::render('public/listing', [
            'listing' => $data,
            'isPublic' => $visible,
            'similar' => Listing::query()->visible()->with(ListingPresenter::RELATIONS)
                ->whereKeyNot($listing->id)
                ->whereHas('property', fn ($q) => $q->where('district_id', $listing->property->district_id))
                ->latest('published_at')->limit(3)->get()
                ->map(fn (Listing $l) => $presenter->card($l))->values(),
            'ownListing' => $request->user()?->id === $listing->publisher_id,
        ])
            ->withViewData('seo', Seo::page($path, $title.' · '.$price, $data['description'], $listing->property->photos->first()?->urls()['large'] ?? null));
    }

    public function report(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isVisible(), 404);

        $first = ! $listing->reports()->where('status', 'open')->exists();
        $listing->reports()->create([
            ...$request->validate([
                'reason' => ['required', Rule::in(ListingReport::REASONS)],
                'details' => ['nullable', 'string', 'max:1000'],
            ]),
            'reporter_id' => $request->user()?->id,
        ]);

        // Staff are told once per listing, however many people report it.
        if ($first) {
            app(Notifier::class)->moderators('listing_reported', ['listing' => $listing->title]);
        }

        return back();
    }
}
