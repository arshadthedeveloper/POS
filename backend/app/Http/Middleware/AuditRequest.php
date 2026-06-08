<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Attaches a request ID to logs + response headers and (asynchronously) writes
 * an entry to the tamper-evident audit_log for any non-GET write call.
 */
class AuditRequest
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('X-Request-Id', $request->header('X-Request-Id', (string) Str::ulid()));

        $response = $next($request);

        $response->headers->set('X-Request-Id', $request->header('X-Request-Id'));

        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) && $response->getStatusCode() < 500) {
            \App\Jobs\WriteAuditEntry::dispatchAfterResponse(
                tenantId: tenant_id(),
                actorType: $request->user() ? 'user' : null,
                actorId: $request->user()?->id,
                event: 'http.' . strtolower($request->method()) . '.' . $request->route()?->getName() ?: $request->path(),
                payload: [
                    'path'   => $request->path(),
                    'status' => $response->getStatusCode(),
                    'ip'     => $request->ip(),
                ],
            );
        }

        return $response;
    }
}
