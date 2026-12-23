<?php

namespace App\Http\Controllers\Settings;

use App\Domains\Identity\AccountEraser;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): Response|SymfonyResponse|RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $languageChanged = $request->user()->isDirty('locale') && $request->user()->locale;
        $request->user()->save();

        if ($request->user()->locale) {
            app()->setLocale($request->user()->locale);
            Cookie::queue(SetLocale::COOKIE, $request->user()->locale, 60 * 24 * 365);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        // <html lang/dir> only changes on a full page load.
        return $languageChanged ? Inertia::location(route('profile.edit')) : to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, AccountEraser $eraser): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $eraser->erase($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/');
    }
}
