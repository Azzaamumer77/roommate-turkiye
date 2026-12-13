<?php

namespace App\Http\Controllers\Public;

use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class SavedController extends Controller
{
    public function __invoke(PreviewCatalog $catalog): Response
    {
        // Saved ids live in the browser during the preview; Phase 2 stores them per account.
        return Inertia::render('public/saved', ['listings' => $catalog->all()])
            ->withViewData('seo', Seo::page('/kaydedilenler', __('ui')['saved.title'], __('ui')['home.subtitle']));
    }
}
