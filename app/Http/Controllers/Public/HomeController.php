<?php

namespace App\Http\Controllers\Public;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingSearch;
use App\Domains\Listing\Models\Listing;
use App\Domains\Reference\Catalog;
use App\Domains\Reference\Models\Province;
use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(ListingSearch $search, ListingPresenter $presenter, Catalog $catalog): Response
    {
        return Inertia::render('public/home', [
            'featured' => array_map(fn (Listing $l) => $presenter->card($l), $search->newest(8)->all()),
            'provinces' => $catalog->provinces(),
            'categories' => $catalog->categories(),
            'locations' => $this->locations(),
        ])->withViewData('seo', Seo::page('/', __('ui')['home.title'], __('ui')['home.subtitle']));
    }

    /**
     * A chosen set of places, taken from the reference data. No ranking implied.
     *
     * @return list<array{id: int, name: string, districts: list<array{id: int, name: string}>}>
     */
    private function locations(): array
    {
        $wanted = config('site.featured_locations');
        $provinces = Province::query()->active()->whereIn('code', array_keys($wanted))->with('districts')->get()->keyBy('code');
        $rows = [];

        foreach ($wanted as $code => $names) {
            if (! isset($provinces[$code])) {
                continue;
            }
            $province = $provinces[$code];
            $rows[] = [
                'id' => $province->id,
                'name' => $province->label(),
                'districts' => array_values($province->districts->whereIn('name', $names)
                    ->map(fn ($d) => ['id' => $d->id, 'name' => $d->label()])->all()),
            ];
        }

        return $rows;
    }
}
