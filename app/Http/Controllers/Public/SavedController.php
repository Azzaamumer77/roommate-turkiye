<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class SavedController extends Controller
{
    public function __invoke(): Response
    {
        // Saved ids still live in the browser; the cards are fetched by id.
        return Inertia::render('public/saved')
            ->withViewData('seo', Seo::page('/kaydedilenler', __('ui')['saved.title'], __('ui')['home.subtitle']));
    }
}
