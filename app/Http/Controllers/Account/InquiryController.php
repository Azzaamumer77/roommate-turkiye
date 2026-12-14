<?php

namespace App\Http\Controllers\Account;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Blocks;
use App\Domains\Messaging\ContactRefused;
use App\Domains\Messaging\Inquiries;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Messaging\Models\InquiryReply;
use App\Domains\Messaging\Models\UserReport;
use App\Domains\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\InquiryRequest;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function __construct(
        private readonly Inquiries $inquiries,
        private readonly Blocks $blocks,
        private readonly ListingPresenter $presenter,
    ) {}

    public function store(InquiryRequest $request, Listing $listing): RedirectResponse
    {
        $this->guarded(fn () => $this->inquiries->send($listing, $request->user(), [
            'type' => $request->string('type')->toString(),
            'message' => $request->string('message')->toString(),
            'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
            'phone_on_whatsapp' => $request->boolean('phone_on_whatsapp'),
        ]));

        return back();
    }

    /** Received inquiries for publishers, sent ones for seekers. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $sent = $request->query('box') === 'sent';
        $page = Inquiry::query()->where($sent ? 'seeker_id' : 'publisher_id', $user->id)
            ->with(['listing', 'seeker'])->latest('id')->paginate(25)->withQueryString();

        return Inertia::render('account/inbox', [
            'box' => $sent ? 'sent' : 'received',
            'inquiries' => array_map(fn (Inquiry $i) => [
                'id' => $i->id,
                'name' => $sent ? null : $i->seeker->name,
                'listing' => $i->listing->title,
                'preview' => str($i->message)->squish()->limit(120)->toString(),
                'date' => $i->created_at->toDateString(),
                'status' => $sent ? $this->seekerStatus($i) : $i->status,
                'unread' => ! $sent && $i->status === 'new',
            ], $page->items()),
            'pages' => ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
        ]);
    }

    public function show(Request $request, Inquiry $inquiry): Response
    {
        Gate::authorize('view', $inquiry);
        $user = $request->user();
        $isPublisher = $user->id === $inquiry->publisher_id;
        $isSeeker = $user->id === $inquiry->seeker_id;

        // Opening it marks it read for the publisher. The seeker is never told.
        if ($isPublisher && $inquiry->status === 'new') {
            $inquiry->update(['status' => 'read']);
        }

        $inquiry->load(['listing.property.district', 'listing.property.neighborhood', 'listing.type', 'seeker', 'replies']);
        $other = $isPublisher ? $inquiry->seeker_id : $inquiry->publisher_id;

        return Inertia::render('account/inquiry', [
            'inquiry' => [
                'id' => $inquiry->id,
                'listing' => [
                    'id' => $inquiry->listing_id,
                    'title' => $inquiry->listing->title,
                    'url' => $inquiry->listing->isVisible()
                        ? Locales::path('/ilan/'.$this->presenter->slug($inquiry->listing), app()->getLocale())
                        : null,
                ],
                'role' => $isPublisher ? 'publisher' : ($isSeeker ? 'seeker' : 'staff'),
                'name' => $inquiry->seeker->name,
                'type' => $inquiry->type,
                'message' => $inquiry->message,
                'phone' => $inquiry->phone,
                'whatsapp' => $inquiry->phone_on_whatsapp,
                'date' => $inquiry->created_at->toDateString(),
                'status' => $isSeeker ? $this->seekerStatus($inquiry) : $inquiry->status,
                'replies' => $inquiry->replies->map(fn (InquiryReply $r) => [
                    'id' => $r->id, 'body' => $r->body, 'date' => $r->created_at->toDateString(),
                ]),
                'blocked_by_me' => ($isPublisher || $isSeeker) && $this->blocks->has($user->id, $other),
                'closed' => $inquiry->status === 'closed',
            ],
        ]);
    }

    public function reply(Request $request, Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('respond', $inquiry);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $this->guarded(fn () => $this->inquiries->reply($inquiry, $request->user(), InquiryRequest::clean($data['body'])));

        return back();
    }

    public function status(Request $request, Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('respond', $inquiry);
        $data = $request->validate(['status' => ['required', Rule::in(Inquiry::STATUSES)]]);
        $this->inquiries->setStatus($inquiry, $data['status']);

        // Marking it new while staying on the page would mark it read again.
        return $data['status'] === 'new' ? to_route('my.inbox') : back();
    }

    public function report(Request $request, Inquiry $inquiry, Notifier $notifier): RedirectResponse
    {
        Gate::authorize('takePart', $inquiry);
        $data = $request->validate([
            'reason' => ['required', Rule::in(UserReport::REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        $me = $request->user()->id;
        $first = ! UserReport::query()->where('inquiry_id', $inquiry->id)->where('status', 'open')->exists();

        UserReport::query()->firstOrCreate(
            ['inquiry_id' => $inquiry->id, 'reporter_id' => $me, 'status' => 'open'],
            [...$data, 'reported_id' => $me === $inquiry->publisher_id ? $inquiry->seeker_id : $inquiry->publisher_id],
        );
        if ($first) {
            $notifier->moderators('user_reported');
        }

        return back();
    }

    public function block(Request $request, Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('takePart', $inquiry);
        $me = $request->user()->id;
        $other = $me === $inquiry->publisher_id ? $inquiry->seeker_id : $inquiry->publisher_id;

        $request->isMethod('delete') ? $this->blocks->remove($me, $other) : $this->blocks->add($me, $other);

        return back();
    }

    private function seekerStatus(Inquiry $inquiry): string
    {
        // No read receipts: until a reply or closing, it is simply sent.
        return in_array($inquiry->status, ['replied', 'closed'], true) ? $inquiry->status : 'sent';
    }

    /** @param  callable(): mixed  $action */
    private function guarded(callable $action): void
    {
        try {
            $action();
        } catch (ContactRefused $e) {
            throw ValidationException::withMessages(['contact' => __('ui')['inquiry.'.$e->getMessage()]]);
        }
    }
}
