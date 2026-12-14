<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Identity\StaffRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Staff accounts are created by invitation only. A super administrator manages
 * every role; an administrator manages moderators and analysts.
 */
class StaffController extends Controller
{
    /** @return list<string> */
    public static function assignable(User $actor): array
    {
        return match (true) {
            $actor->hasRole(StaffRole::SuperAdmin->value) => array_column(StaffRole::cases(), 'value'),
            $actor->hasRole(StaffRole::Admin->value) => [StaffRole::Moderator->value, StaffRole::Analyst->value],
            default => [],
        };
    }

    public function invite(Request $request): RedirectResponse
    {
        $allowed = self::assignable($request->user());
        abort_if($allowed === [], 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::in($allowed)],
        ]);

        // The password is unknown to everyone; the invitee sets one from the email link.
        $user = User::create(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => Str::password(40), 'locale' => app()->getLocale()]);
        $user->assignRole($data['role']);
        Password::sendResetLink(['email' => $user->email]);
        $request->attributes->set('audit_target', $user->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui')['admin.invited']]);

        return back();
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        $allowed = self::assignable($request->user());
        // Nobody changes their own role, or a role above what they may give.
        abort_if($allowed === [] || $user->is($request->user()), 403);
        abort_if($user->getRoleNames()->diff($allowed)->isNotEmpty(), 403);
        $data = $request->validate(['role' => ['nullable', Rule::in($allowed)]]);

        $user->syncRoles(array_filter([$data['role'] ?? null]));

        return back();
    }
}
