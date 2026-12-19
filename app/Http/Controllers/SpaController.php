<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SpaBootstrapService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpaController extends Controller
{
    /**
     * Exact static routes defined in resources/js/app.jsx.
     *
     * @var list<string>
     */
    private const STATIC_ROUTES = [
        'search',
        'rooms',
        'matching',
        'credit-score',
        'old-rent',
        'inspections',
        'b2b',
        'contracts',
        'coming-soon',
        'about',
        'contact',
        'terms',
        'privacy',
        'faq',
        'profile',
        'notifications',
        'saved',
        'favorites',
        'login',
        'register',
        'dashboard',
        'auth/callback',
    ];

    /**
     * Parameterized route patterns matching resources/js/app.jsx.
     *
     * @var list<string>
     */
    private const PATTERN_ROUTES = [
        '#^m/[^/]+$#D',
        '#^ads/[^/]+$#D',
        '#^u/[^/]+$#D',
        '#^vendors/[^/]+$#D',
        '#^inspections/share/[^/]+$#D',
        '#^reset-password/[^/]+$#D',
        '#^dashboard/.+$#D',
    ];

    public function __construct(
        private readonly SpaBootstrapService $spaBootstrapService
    ) {}

    public function __invoke(Request $request): Response
    {
        $path = trim($request->path(), '/');
        if ($path === 'ar') {
            $path = '';
        } elseif (str_starts_with($path, 'ar/')) {
            $path = substr($path, 3);
        }

        $isHome = $path === '';
        $status = ($isHome || $this->isKnownSpaPath($path)) ? 200 : 404;

        return response()->view('app', [
            'bootstrap' => $this->spaBootstrapService->forRequest($isHome),
        ], $status);
    }

    private function isKnownSpaPath(string $path): bool
    {
        if (in_array($path, self::STATIC_ROUTES, true)) {
            return true;
        }

        foreach (self::PATTERN_ROUTES as $pattern) {
            if (preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
