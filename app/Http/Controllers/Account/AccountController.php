<?php

namespace App\Http\Controllers\Account;

use App\Domains\Identity\PublisherType;
use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function overview(): Response
    {
        return Inertia::render('account/overview');
    }

    public function publish(Request $request): Response
    {
        return Inertia::render('account/publish', [
            'categories' => PreviewCatalog::CATEGORIES,
            'publisherTypes' => PublisherType::values(),
            'universities' => PreviewCatalog::UNIVERSITIES,
            'publisherType' => $request->user()->publisher_type,
        ]);
    }
}
