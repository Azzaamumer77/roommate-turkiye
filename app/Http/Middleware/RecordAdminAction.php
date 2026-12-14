<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Who changed what in the admin area. Only successful changes are written. */
class RecordAdminAction
{
    /** Inputs worth keeping; everything else (names, emails) stays out. */
    private const KEPT = ['reason', 'status', 'role', 'is_active'];

    public function handle(Request $request, Closure $next): Response
    {
        $errorsBefore = $request->session()->get('errors');
        $response = $next($request);

        if ($request->isMethodSafe() || $response->getStatusCode() >= 400
            || $request->session()->get('errors') !== $errorsBefore) {
            return $response;
        }

        $parameters = array_map(
            fn ($value) => $value instanceof Model ? $value->getKey() : $value,
            $request->route()?->parameters() ?? [],
        );
        $target = collect($parameters)->except(['action', 'kind'])->first() ?? $request->attributes->get('audit_target');

        DB::table('admin_actions')->insert([
            'actor_id' => $request->user()?->id,
            'action' => (string) str($request->route()?->getName())->after('admin.'),
            'target' => $target === null ? null : (string) $target,
            'details' => json_encode([...array_intersect_key($parameters, ['action' => true, 'kind' => true]), ...$request->only(self::KEPT)]),
            'created_at' => now(),
        ]);

        return $response;
    }
}
