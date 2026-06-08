<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Caches the response body+status of a write request keyed by
 * (tenant, user, route, Idempotency-Key). Retries within the TTL replay the
 * stored response — never re-executing the controller.
 *
 *   Route::post('/orders', ...)->middleware('idempotent');
 */
class IdempotencyKey
{
    protected const TTL = 60 * 60 * 24; // 24h

    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->getMethod(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if (! $key) {
            // For high-stakes endpoints the controller can require the header
            // explicitly; the middleware itself is permissive.
            return $next($request);
        }

        if (strlen($key) > 128 || ! preg_match('/^[A-Za-z0-9_\-]+$/', $key)) {
            throw new HttpException(400, 'Invalid Idempotency-Key.');
        }

        $cacheKey = sprintf(
            'idemp:%s:%s:%s:%s',
            tenant()?->id ?? 'central',
            $request->user()?->id ?? 'anon',
            md5($request->getMethod() . $request->path()),
            $key,
        );

        if ($cached = Cache::get($cacheKey)) {
            return response($cached['body'], $cached['status'])
                ->withHeaders($cached['headers']);
        }

        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            Cache::put($cacheKey, [
                'body'    => $response->getContent(),
                'status'  => $response->getStatusCode(),
                'headers' => collect($response->headers->all())
                    ->only(['content-type', 'x-request-id'])
                    ->toArray(),
            ], self::TTL);
        }

        return $response;
    }
}
