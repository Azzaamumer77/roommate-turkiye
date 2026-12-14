<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/** A person's own notifications. Every query starts from the signed-in user. */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $page = $request->user()->notifications()->paginate(30);

        return Inertia::render('account/notifications', [
            'notifications' => array_map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'],
                'params' => (object) $n->data['params'],
                'date' => $n->created_at?->toDateString(),
                'unread' => $n->read_at === null,
            ], $page->items()),
            'pages' => ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $found = $request->user()->notifications()->findOrFail($notification);
        $found->markAsRead();

        return redirect()->to($found->data['url']);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
