<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SinglePlayerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicUnitController extends Controller
{
    public function __construct(
        private SinglePlayerService $singlePlayerService
    ) {}

    public function show(string $shareSlug, Request $request): Response
    {
        try {
            $rawSource = $request->query('src', $request->query('utm_source'));
            $data = $this->singlePlayerService->resolvePublicUnit($shareSlug, is_string($rawSource) ? $rawSource : null);

            return response()
                ->view('public.unit-share', $data)
                ->header('Cache-Control', 'no-store, private');
        } catch (ModelNotFoundException) {
            abort(404, 'الوحدة غير موجودة');
        }
    }
}
