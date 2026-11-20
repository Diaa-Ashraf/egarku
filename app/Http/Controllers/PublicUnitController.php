<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SinglePlayerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicUnitController extends Controller
{
    public function __construct(
        private SinglePlayerService $singlePlayerService
    ) {}

    public function show(string $shareSlug, Request $request): View
    {
        try {
            $source = $request->query('src', $request->query('utm_source'));
            $data = $this->singlePlayerService->resolvePublicUnit($shareSlug, is_string($source) ? $source : null);

            return view('public.unit-share', $data);
        } catch (ModelNotFoundException) {
            abort(404, 'الوحدة غير موجودة');
        }
    }
}
