<?php

namespace App\Http\Controllers\Public;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\Models\Listing;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Receives the few events only the browser can see. */
class EventController extends Controller
{
    public const CHANNELS = ['whatsapp', 'instagram', 'facebook', 'telegram', 'x', 'email', 'qr', 'native', 'copy'];

    public function __invoke(Request $request, EventRecorder $events): Response
    {
        $data = $request->validate([
            'name' => ['required', Rule::in(array_column(EventName::fromBrowser(), 'value'))],
            'listing' => ['required', 'integer'],
            'channel' => ['nullable', Rule::in(self::CHANNELS)],
        ]);

        if (Listing::query()->visible()->whereKey($data['listing'])->exists()) {
            $events->record(EventName::from($data['name']), (int) $data['listing'], array_filter(['channel' => $data['channel'] ?? null]));
        }

        return response()->noContent();
    }
}
