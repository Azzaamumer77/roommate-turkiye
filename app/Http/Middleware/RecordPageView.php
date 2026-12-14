<?php

namespace App\Http\Middleware;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** First-party count of public page views. Stores no address and no page URL. */
class RecordPageView
{
    public function __construct(private readonly EventRecorder $events) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->isSuccessful()) {
            $this->events->record(EventName::PageViewed);
        }

        return $response;
    }
}
