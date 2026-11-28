<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SpaBootstrapService;
use Illuminate\View\View;

class SpaController extends Controller
{
    public function __construct(
        private readonly SpaBootstrapService $spaBootstrapService
    ) {}

    public function __invoke(?string $any = null): View
    {
        $isHome = $any === null || $any === '';

        return view('app', [
            'bootstrap' => $this->spaBootstrapService->forRequest($isHome),
        ]);
    }
}
