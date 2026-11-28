<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next, int $maxAge = 60, int $sMaxAge = 300): Response
    {
        $response = $next($request);

        $isAnonymousRead = in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $request->headers->has('Authorization')
            && $request->user() === null
            && $request->user('sanctum') === null
            && $response->headers->getCookies() === []
            && $response->getStatusCode() === 200;

        if ($isAnonymousRead) {
            $response->headers->set(
                'Cache-Control',
                "public, max-age={$maxAge}, s-maxage={$sMaxAge}, stale-while-revalidate=600"
            );
            $response->headers->set('Vary', 'Accept-Encoding, Authorization');
        } else {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
