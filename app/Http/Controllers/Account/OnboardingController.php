<?php

namespace App\Http\Controllers\Account;

use App\Domains\Identity\PublisherType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Chooses the publisher type and completes the contact details. */
class OnboardingController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('account/onboarding', [
            'types' => PublisherType::enabled(),
            'current' => $request->user()->publisher_type,
            'phone' => $request->user()->phone,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate([
            'publisher_type' => ['required', Rule::in(PublisherType::enabled())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
        ]));

        return to_route('publish');
    }
}
