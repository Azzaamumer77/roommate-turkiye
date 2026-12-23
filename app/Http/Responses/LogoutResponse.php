<?php

namespace App\Http\Responses;

use Inertia\Inertia;
use Laravel\Fortify\Http\Responses\LogoutResponse as FortifyLogoutResponse;

class LogoutResponse extends FortifyLogoutResponse
{
    public function toResponse($request)
    {
        // Set after the session was replaced: the browser drops the key to the
        // signed-in pages in its history, so Back cannot show them again.
        Inertia::clearHistory();

        return parent::toResponse($request);
    }
}
