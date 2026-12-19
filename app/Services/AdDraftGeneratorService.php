<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FinishingType;
use App\Enums\PropertyType;
use App\Models\Category;
use App\Models\Marketplace;
use App\Models\Setting;
use App\Models\User;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdDraftGeneratorService
{
    public function __construct(
        private MatchingService $matchingService,
    ) {}

    /**
     * Generate a structured ad draft, market price comparison, tags, and missing-items checklist from a short prompt.
     *
     * @param  array{prompt: string, tone?: ?string, marketplace_id?: ?int}  $input
     * @return array<string, mixed>
     */
    public function generate(array $input, int $userId): array
    {
        $prompt = trim((string) $input['prompt']);
        $tone = (string) ($input['tone'] ?? 'practical');
        $user = User::query()
            ->select(['id', 'phone'])
            ->with('vendorProfile:id,user_id,marketplace_id,work_phone,whatsapp')
            ->find($userId);

        $parsed = $this->matchingService->parseNaturalPrompt($prompt);
        $criteria = $parsed['parsed_criteria'] ?? [];

        $cityId = ! empty($criteria['city_id']) ? (int) $criteria['city_id'] : null;
        $areaIds = array_values(array_filter(array_map('intval', $criteria['preferred_area_ids'] ?? [])));
        $areaId = $areaIds[0] ?? null;
        $matchedAreas = $parsed['matched_areas'] ?? [];
        $matchedCity = $parsed['matched_city'] ?? null;

        if ($areaId !== null && $cityId === null && ! empty($matchedAreas[0]['city_id'])) {
            $cityId = (int) $matchedAreas[0]['city_id'];
        }

        $price = $this->extractPrice($prompt, $criteria);
        $priceUnit = (string) ($criteria['price_unit'] ?? 'monthly');
        $bedroomsCount = isset($criteria['bedrooms_min']) ? (int) $criteria['bedrooms_min'] : null;
        $bathroomsCount = $this->extractBathrooms($prompt);
        $areaSqm = $this->extractAreaSqm($prompt);
        $propertyType = $criteria['property_types'][0] ?? null;
        $finishingType = $criteria['finishing_types'][0] ?? null;
        $isFurnished = (bool) ($criteria['is_furnished'] ?? false)
            || in_array($finishingType, [
                FinishingType::Furnished->value,
                FinishingType::FurnishedModern->value,
                FinishingType::FurnishedClassic->value,
            ], true);
        $isForStudents = (bool) ($criteria['is_for_students'] ?? false);
        $isForExpats = (bool) ($criteria['is_for_expats'] ?? false);
        $isRoomRental = $propertyType === PropertyType::Room->value || $tone === 'student';

        [$marketplaceId, $categoryId, $categoryName] = $this->resolveMarketplaceAndCategory(
            requestedMarketplaceId: ! empty($input['marketplace_id'])
                ? (int) $input['marketplace_id']
                : ($user?->vendorProfile?->marketplace_id ? (int) $user->vendorProfile->marketplace_id : null),
            propertyType: $propertyType,
            isForStudents: $isForStudents,
            isForExpats: $isForExpats,
            isFurnished: $isFurnished
        );

        $cityName = (string) ($matchedCity['name'] ?? '');
        $areaName = (string) ($matchedAreas[0]['name'] ?? '');

        $monthlyPrice = $price !== null ? $this->toMonthlyAmount($price, $priceUnit) : null;
        $priceBreakdown = $monthlyPrice !== null && $monthlyPrice > 0
            ? [
                'monthly' => (int) round($monthlyPrice),
                'weekly' => (int) round($monthlyPrice / 4.0),
                'yearly' => (int) round($monthlyPrice * 12.0),
            ]
            : null;

        $marketComparison = $this->buildMarketComparison($areaId, $areaName, $cityId, $cityName, $monthlyPrice, $propertyType, $priceUnit);

        $draftCopy = $this->generateCopyWithAiOrFallback(
            prompt: $prompt,
            tone: $tone,
            context: [
                'city_name' => $cityName,
                'area_name' => $areaName,
                'category_name' => $categoryName,
                'property_type' => $propertyType,
                'price' => $price,
                'price_unit' => $priceUnit,
                'bedrooms_count' => $bedroomsCount,
                'bathrooms_count' => $bathroomsCount,
                'area_sqm' => $areaSqm,
                'finishing_type' => $finishingType,
                'is_furnished' => $isFurnished,
                'is_for_students' => $isForStudents,
                'is_for_expats' => $isForExpats,
                'has_parking' => (bool) ($criteria['parking_required'] ?? false),
                'pets_allowed' => (bool) ($criteria['pets_required'] ?? false),
                'market_comparison' => $marketComparison,
            ]
        );

        $hasPhone = ! empty($user?->phone)
            || ! empty($user?->vendorProfile?->work_phone)
            || ! empty($user?->vendorProfile?->whatsapp);

        $missingChecklist = [
            [
                'key' => 'images',
                'label' => 'رفع 3 صور واضحة على الأقل للوحدة (حد أقصى 10 صور)',
                'done' => false,
            ],
            [
                'key' => 'phone',
                'label' => $hasPhone ? 'رقم الهاتف / الواتساب مسجل في ملفك' : 'إضافة رقم هاتف أو واتساب في إعدادات الحساب للتواصل',
                'done' => $hasPhone,
            ],
            [
                'key' => 'location',
                'label' => ($cityId && $areaId)
                    ? "تم تحديد الموقع: {$cityName} - {$areaName}"
                    : 'تحديد المحافظة والمنطقة بدقة في الخطوة الثانية',
                'done' => (bool) ($cityId && $areaId),
            ],
            [
                'key' => 'specs',
                'label' => ($areaSqm && $bathroomsCount !== null)
                    ? 'تم تحديد المساحة وعدد الحمامات'
                    : 'مراجعة المساحة بالمتر وعدد الحمامات في الخطوة الثالثة',
                'done' => (bool) ($areaSqm && $bathroomsCount !== null),
            ],
        ];

        return [
            'draft' => [
                'marketplace_id' => $marketplaceId ? (string) $marketplaceId : '',
                'category_id' => $categoryId ? (string) $categoryId : '',
                'city_id' => $cityId ? (string) $cityId : '',
                'area_id' => $areaId ? (string) $areaId : '',
                'title' => $draftCopy['title'],
                'description' => $draftCopy['description'],
                'price' => $price !== null ? (string) ((int) round($price)) : '',
                'price_unit' => $priceUnit,
                'property_type' => $propertyType ?? '',
                'bedrooms_count' => $bedroomsCount !== null ? (string) $bedroomsCount : '',
                'bathrooms_count' => $bathroomsCount !== null ? (string) $bathroomsCount : '',
                'area_sqm' => $areaSqm !== null ? (string) $areaSqm : '',
                'finishing_type' => $finishingType ?? '',
                'is_furnished' => $isFurnished,
                'is_for_students' => $isForStudents,
                'is_for_expats' => $isForExpats,
                'pets_allowed' => (bool) ($criteria['pets_required'] ?? false),
                'has_parking' => (bool) ($criteria['parking_required'] ?? false),
                'is_room_rental' => $isRoomRental,
            ],
            'tags' => $draftCopy['tags'],
            'price_breakdown' => $priceBreakdown,
            'market_comparison' => $marketComparison,
            'missing_checklist' => $missingChecklist,
            'used_ai' => $draftCopy['used_ai'],
        ];
    }

    /**
     * @param  array<string, mixed>  $criteria
     */
    private function extractPrice(string $prompt, array $criteria): ?float
    {
        if (isset($criteria['budget_max']) && is_numeric($criteria['budget_max']) && (float) $criteria['budget_max'] > 0) {
            return (float) $criteria['budget_max'];
        }

        if (isset($criteria['budget_min']) && is_numeric($criteria['budget_min']) && (float) $criteria['budget_min'] > 0) {
            return (float) $criteria['budget_min'];
        }

        $normalized = $this->normalizeArabic($prompt);

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(الف|الاف|الآف|ألف)/u', $normalized, $m)) {
            $val = (float) str_replace(',', '', $m[1]);

            return $val < 500 ? $val * 1000.0 : $val;
        }

        if (preg_match('/(\d{3,6})\s*(?:ج\.?م|جنيه|جنيها|شهريا|في الشهر|باليوم|يوميا|اسبوعيا|سنويا)?/u', $normalized, $m)) {
            $val = (float) $m[1];
            if ($val >= 300) {
                return $val;
            }
        }

        return null;
    }

    private function extractBathrooms(string $prompt): ?int
    {
        $normalized = $this->normalizeArabic($prompt);

        if (preg_match('/(\d+)\s*(?:حمام|حمامات)/u', $normalized, $m)) {
            return max(0, min(50, (int) $m[1]));
        }

        if (str_contains($normalized, 'حمامين')) {
            return 2;
        }

        if (preg_match('/\bحمام\b/u', $normalized)) {
            return 1;
        }

        return null;
    }

    private function extractAreaSqm(string $prompt): ?int
    {
        $normalized = $this->normalizeArabic($prompt);

        if (preg_match('/(\d{2,4})\s*(?:متر|م2|م²)/u', $normalized, $m)) {
            return max(1, min(50000, (int) $m[1]));
        }

        return null;
    }

    /**
     * @return array{0: ?int, 1: ?int, 2: string}
     */
    private function resolveMarketplaceAndCategory(
        ?int $requestedMarketplaceId,
        ?string $propertyType,
        bool $isForStudents,
        bool $isForExpats,
        bool $isFurnished
    ): array {
        $catalog = CacheVersion::remember('marketplace', 'ai_draft_catalog', [], 600, static function (): array {
            $marketplaces = Marketplace::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'slug', 'name'])
                ->toArray();

            $categories = Category::query()
                ->orderBy('sort_order')
                ->get(['id', 'marketplace_id', 'slug', 'name'])
                ->toArray();

            return compact('marketplaces', 'categories');
        });

        $marketplaces = collect($catalog['marketplaces']);
        $marketplaceId = $requestedMarketplaceId;

        if (! $marketplaceId || ! $marketplaces->contains('id', $marketplaceId)) {
            $defaultMp = $marketplaces->firstWhere('slug', 'real-estate') ?? $marketplaces->first();
            $marketplaceId = $defaultMp ? (int) $defaultMp['id'] : null;
        }

        if (! $marketplaceId) {
            return [null, null, ''];
        }

        $categories = collect($catalog['categories'])->where('marketplace_id', $marketplaceId);
        if ($categories->isEmpty()) {
            return [$marketplaceId, null, ''];
        }

        $preferredSlugs = match (true) {
            $propertyType === PropertyType::Room->value => ['rooms'],
            $isForStudents || $isForExpats => ['expats', 'rooms', 'apartments'],
            in_array($propertyType, [PropertyType::Villa->value, PropertyType::Chalet->value], true) => ['villas', 'apartments'],
            in_array($propertyType, [PropertyType::Office->value, PropertyType::Shop->value], true) => ['commercial', 'offices'],
            $isFurnished => ['furnished', 'apartments'],
            default => ['apartments'],
        };

        $matched = null;
        foreach ($preferredSlugs as $slug) {
            $matched = $categories->first(static fn (array $cat): bool => str_contains(strtolower((string) $cat['slug']), $slug));
            if ($matched) {
                break;
            }
        }

        $matched ??= $categories->first();

        return [
            $marketplaceId,
            $matched ? (int) $matched['id'] : null,
            $matched ? (string) $matched['name'] : '',
        ];
    }

    /**
     * Build a reliable monthly-only market benchmark, filtering outliers and requiring >= 5 units before showing %.
     *
     * @return array<string, mixed>
     */
    private function buildMarketComparison(
        ?int $areaId,
        string $areaName,
        ?int $cityId,
        string $cityName,
        ?float $monthlyPrice,
        ?string $propertyType = null,
        string $priceUnit = 'monthly'
    ): array {
        if (! $areaId && ! $cityId) {
            return [
                'verdict' => 'no_data',
                'scope_label' => '',
                'sample_count' => 0,
                'avg_monthly_price' => null,
                'diff_pct' => null,
                'summary' => 'حدد المنطقة في الجملة لنقارن السعر تلقائياً بمتوسط الإعلانات الشهرية فيها.',
            ];
        }

        if ($priceUnit !== 'monthly') {
            return [
                'verdict' => 'unit_mismatch',
                'scope_label' => $areaName ?: $cityName,
                'sample_count' => 0,
                'avg_monthly_price' => null,
                'diff_pct' => null,
                'summary' => 'المقارنة التلقائية تُحسب للإيجار الشهري فقط لتفادي خلط الأسعار اليومية والسنوية.',
            ];
        }

        // Keep strict property_type filtering when known so apartments are never compared with villas or offices
        $typeFilter = ($propertyType !== null && $propertyType !== '') ? $propertyType : null;

        $bench = CacheVersion::remember(
            'ads',
            'ad_draft_bench_v4',
            ['area_id' => $areaId, 'city_id' => $cityId, 'property_type' => $typeFilter],
            600,
            function () use ($areaId, $cityId, $typeFilter): array {
                $fetchPrices = static function (string $scope, int $scopeId, ?string $type): array {
                    $query = DB::table('ads')
                        ->where('ads.status', 'active')
                        ->where('ads.price_unit', 'monthly')
                        ->where('ads.price', '>', 0)
                        ->whereNull('ads.deleted_at');

                    if ($scope === 'area') {
                        $query->where('ads.area_id', $scopeId);
                    } else {
                        $query->join('areas', 'ads.area_id', '=', 'areas.id')
                            ->where('areas.city_id', $scopeId);
                    }

                    if ($type !== null && $type !== '') {
                        $query->where('ads.property_type', $type);
                    }

                    return $query->orderByDesc('ads.id')
                        ->limit(200)
                        ->pluck('ads.price')
                        ->map(static fn (mixed $v): float => (float) $v)
                        ->all();
                };

                $candidateSpecs = [];
                if ($areaId) {
                    $candidateSpecs[] = ['scope' => 'area', 'id' => $areaId, 'type' => $typeFilter];
                }
                if ($cityId) {
                    $candidateSpecs[] = ['scope' => 'city', 'id' => $cityId, 'type' => $typeFilter];
                }

                // Evaluate candidate queries lazily and return immediately once >= 5 monthly units remain after outlier filtering
                $bestLimited = null;
                foreach ($candidateSpecs as $spec) {
                    $filtered = $this->filterOutliers($fetchPrices($spec['scope'], $spec['id'], $spec['type']));
                    if (count($filtered) >= 5) {
                        return [
                            'scope' => $spec['scope'],
                            'sample_count' => count($filtered),
                            'avg_monthly_price' => (int) round(array_sum($filtered) / count($filtered)),
                        ];
                    }
                    if ($bestLimited === null && $filtered !== []) {
                        $bestLimited = [
                            'scope' => $spec['scope'],
                            'sample_count' => count($filtered),
                            'avg_monthly_price' => (int) round(array_sum($filtered) / count($filtered)),
                        ];
                    }
                }

                return $bestLimited ?? [
                    'scope' => $areaId ? 'area' : 'city',
                    'sample_count' => 0,
                    'avg_monthly_price' => null,
                ];
            }
        );

        $avg = $bench['avg_monthly_price'];
        $sampleCount = (int) $bench['sample_count'];
        $isCityFallback = $areaId !== null && $areaName !== '' && ($bench['scope'] ?? '') === 'city' && $cityName !== '';
        $scopeLabel = ($bench['scope'] ?? '') === 'area'
            ? ($areaName !== '' ? $areaName : ($cityName !== '' ? $cityName : 'المنطقة المختارة'))
            : ($cityName !== '' ? $cityName : ($areaName !== '' ? $areaName : 'المحافظة المختارة'));
        $typeLabel = $typeFilter ? PropertyType::tryFrom($typeFilter)?->label() : null;
        $typeQualifier = $typeLabel ? " لوحدات ({$typeLabel})" : '';
        $fallbackPrefix = $isCityFallback ? "لا توجد بيانات كافية في {$areaName} — المقارنة بمتوسط {$cityName}{$typeQualifier}" : '';

        if (! $avg || $sampleCount === 0) {
            $emptyScope = $areaId !== null ? 'في هذه المنطقة أو المحافظة' : 'في هذه المحافظة';

            return [
                'verdict' => 'no_data',
                'scope_label' => $scopeLabel,
                'sample_count' => 0,
                'avg_monthly_price' => null,
                'diff_pct' => null,
                'summary' => $typeLabel
                    ? "لا توجد إعلانات شهرية كافية لوحدات ({$typeLabel}) {$emptyScope} حالياً للمقارنة."
                    : "لا توجد إعلانات شهرية كافية {$emptyScope} حالياً للمقارنة.",
            ];
        }

        $formattedAvg = number_format((float) $avg, 0);

        if ($sampleCount < 5) {
            $summary = $isCityFallback
                ? "{$fallbackPrefix}، والبيانات المتاحة محدودة ({$sampleCount} وحدة شهرية) — متوسط استرشادي {$formattedAvg} ج.م / شهر بدون نسبة مقارنة."
                : "البيانات المتاحة حالياً محدودة ({$sampleCount} وحدة شهرية{$typeQualifier} في {$scopeLabel}) — متوسط استرشادي {$formattedAvg} ج.م / شهر بدون نسبة مقارنة.";

            return [
                'verdict' => 'insufficient_data',
                'scope_label' => $scopeLabel,
                'sample_count' => $sampleCount,
                'avg_monthly_price' => $avg,
                'diff_pct' => null,
                'summary' => $summary,
            ];
        }

        if (! $monthlyPrice || $monthlyPrice <= 0) {
            $summary = $isCityFallback
                ? "{$fallbackPrefix}: {$formattedAvg} ج.م / شهر (بناءً على {$sampleCount} وحدة شهرية)."
                : "متوسط الإيجار الشهري الحالي{$typeQualifier} في {$scopeLabel} هو {$formattedAvg} ج.م (بناءً على {$sampleCount} وحدة شهرية).";

            return [
                'verdict' => 'benchmark_only',
                'scope_label' => $scopeLabel,
                'sample_count' => $sampleCount,
                'avg_monthly_price' => $avg,
                'diff_pct' => null,
                'summary' => $summary,
            ];
        }

        $diffPct = (int) round((($monthlyPrice - $avg) / $avg) * 100);

        if ($diffPct > 10) {
            $verdict = 'above_market';
            $summary = $isCityFallback
                ? "{$fallbackPrefix} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية): السعر أعلى بنسبة {$diffPct}% — يُنصح بإبراز المميزات الإضافية في العنوان."
                : "السعر أعلى من متوسط {$scopeLabel}{$typeQualifier} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية) بنسبة {$diffPct}% — يُنصح بإبراز المميزات الإضافية في العنوان.";
        } elseif ($diffPct < -10) {
            $verdict = 'below_market';
            $abs = abs($diffPct);
            $summary = $isCityFallback
                ? "{$fallbackPrefix} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية): السعر أقل بنسبة {$abs}% — يجذب استفسارات سريعة."
                : "سعر جذاب وأقل من متوسط {$scopeLabel}{$typeQualifier} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية) بنسبة {$abs}% — يجذب استفسارات سريعة.";
        } else {
            $verdict = 'competitive';
            $summary = $isCityFallback
                ? "{$fallbackPrefix} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية): السعر متوازن ومنافس جداً."
                : "سعر متوازن ومنافس جداً لمتوسط {$scopeLabel}{$typeQualifier} ({$formattedAvg} ج.م / شهر، {$sampleCount} وحدة شهرية).";
        }

        return [
            'verdict' => $verdict,
            'scope_label' => $scopeLabel,
            'sample_count' => $sampleCount,
            'avg_monthly_price' => $avg,
            'diff_pct' => $diffPct,
            'summary' => $summary,
        ];
    }

    /**
     * Exclude extreme price outliers outside [0.25x, 4x] of the median price.
     *
     * @param  list<float>  $prices
     * @return list<float>
     */
    private function filterOutliers(array $prices): array
    {
        $clean = array_values(array_filter($prices, static fn (float $p): bool => $p > 0));
        $count = count($clean);
        if ($count < 3) {
            return $clean;
        }

        sort($clean);
        $mid = intdiv($count, 2);
        $median = ($count % 2 === 0) ? (($clean[$mid - 1] + $clean[$mid]) / 2.0) : $clean[$mid];

        if ($median <= 0) {
            return $clean;
        }

        $low = $median * 0.25;
        $high = $median * 4.0;
        $filtered = array_values(array_filter($clean, static fn (float $p): bool => $p >= $low && $p <= $high));

        return $filtered !== [] ? $filtered : $clean;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{title: string, description: string, tags: array<int, string>, used_ai: bool}
     */
    private function generateCopyWithAiOrFallback(string $prompt, string $tone, array $context): array
    {
        $fallback = $this->buildDeterministicDraftCopy($prompt, $tone, $context);

        $aiEnabled = (bool) Setting::get('ai_enabled', true);
        $provider = strtolower(trim((string) (Setting::get('ai_provider') ?: config('services.ai.provider', 'glm'))));
        $apiKey = trim((string) (Setting::get('gemini_api_key') ?: config('services.ai.gemini_api_key', '')));

        if (! $aiEnabled || $provider !== 'gemini' || $apiKey === '') {
            return [...$fallback, 'used_ai' => false];
        }

        $model = trim((string) (Setting::get('gemini_model') ?: config('services.ai.gemini_model', 'gemini-3.5-flash-lite')));
        $toneLabel = match ($tone) {
            'luxury' => 'فاخر ومقنع يبرز الهدوء وجودة التشطيب',
            'student' => 'واضح ومباشر للطلبة والمغتربين يركز على القرب من الخدمات والمواصلات',
            default => 'عملي واحترافي واضح ومباشر',
        };

        $systemPrompt = "أنت خبير صياغة إعلانات عقارية في منصة 'إيجاركو' في مصر.\n"
            ."المطلوب تحويل جملة المعلن القصيرة إلى مسودة إعلان كاملة بصيغة JSON فقط بدون أي نص إضافي.\n"
            ."الأسلوب المطلوب: {$toneLabel}.\n"
            ."قواعد إلزامية:\n"
            ."- لا تخترع أرقام أو مميزات غير مذكورة في جملة المعلن أو السياق.\n"
            ."- العنوان (`title`): احترافي وواضح من 6 إلى 14 كلمة بدون إيموجي.\n"
            ."- الوصف (`description`): لا يقل عن 80 حرفاً، مقسّم بوضوح لفقرات أو نقاط قصيرة تشمل المواصفات والموقع والمزايا وشروط التواصل.\n"
            ."- الوسوم (`tags`): مصفوفة من 3 إلى 6 وسوم عربية قصيرة (مثل المنطقة، نوع الوحدة، مفروش/طلاب).\n"
            .'أعد كائن JSON فقط بالمفاتيح: {"title": "...", "description": "...", "tags": ["..."]}';

        $userPayload = "جملة المعلن: {$prompt}\n"
            .'البيانات المستخرجة: '.json_encode($context, JSON_UNESCAPED_UNICODE);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
                ->timeout(20)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'system_instruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $userPayload]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 1500,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                return [...$fallback, 'used_ai' => false];
            }

            $parts = $response->json('candidates.0.content.parts', []);
            $raw = collect(is_array($parts) ? $parts : [])
                ->filter(static fn (mixed $p): bool => is_array($p) && empty($p['thought']) && isset($p['text']) && is_string($p['text']))
                ->pluck('text')
                ->implode('');

            $decoded = json_decode(trim($raw), true);
            if (! is_array($decoded)) {
                return [...$fallback, 'used_ai' => false];
            }

            $title = trim((string) ($decoded['title'] ?? ''));
            $description = trim((string) ($decoded['description'] ?? ''));
            $tags = collect($decoded['tags'] ?? [])
                ->filter(static fn (mixed $t): bool => is_string($t) && trim($t) !== '')
                ->map(static fn (string $t): string => trim($t))
                ->unique()
                ->take(6)
                ->values()
                ->all();

            if (mb_strlen($title) < 5 || mb_strlen($description) < 30) {
                return [...$fallback, 'used_ai' => false];
            }

            return [
                'title' => $title,
                'description' => $description,
                'tags' => $tags !== [] ? $tags : $fallback['tags'],
                'used_ai' => true,
            ];
        } catch (\Throwable $e) {
            Log::warning('AI Ad Draft generation fallback triggered: '.$e->getMessage());

            return [...$fallback, 'used_ai' => false];
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{title: string, description: string, tags: array<int, string>}
     */
    private function buildDeterministicDraftCopy(string $prompt, string $tone, array $context): array
    {
        $typeLabel = $this->propertyTypeLabel($context['property_type'] ?? null);
        $areaName = trim((string) ($context['area_name'] ?? ''));
        $cityName = trim((string) ($context['city_name'] ?? ''));
        $location = trim(implode(' - ', array_filter([$areaName, $cityName])));
        $rooms = isset($context['bedrooms_count']) ? (int) $context['bedrooms_count'] : null;
        $isFurnished = (bool) ($context['is_furnished'] ?? false);

        $titleParts = [$typeLabel];
        if ($rooms !== null && $rooms > 0) {
            $titleParts[] = "{$rooms} غرف";
        }
        if ($isFurnished) {
            $titleParts[] = 'مفروشة بالكامل';
        }
        if ($location !== '') {
            $titleParts[] = "في {$location}";
        }
        if ($tone === 'luxury') {
            $titleParts[] = 'بتشطيب راقٍ وموقع مميز';
        } elseif ($tone === 'student') {
            $titleParts[] = 'مناسبة للطلبة والمغتربين';
        }

        $title = mb_substr(implode(' ', $titleParts), 0, 120);

        $lines = [
            "وحدة متاحة للإيجار: {$prompt}.",
            '',
            'أبرز المواصفات:',
            '- النوع: '.$typeLabel.($isFurnished ? ' (مفروشة وجاهزة للسكن الفوري)' : ''),
        ];

        if ($location !== '') {
            $lines[] = "- الموقع: {$location} بالقرب من الخدمات الرئيسية والمواصلات.";
        }
        if ($rooms !== null && $rooms > 0) {
            $lines[] = "- التقسيم: {$rooms} غرف مريحة".($context['bathrooms_count'] ? " و{$context['bathrooms_count']} حمام" : '').'.';
        }
        if (! empty($context['area_sqm'])) {
            $lines[] = "- المساحة التقريبية: {$context['area_sqm']} متر مربع.";
        }
        if (! empty($context['price'])) {
            $unitLabel = match ($context['price_unit'] ?? 'monthly') {
                'daily' => 'ج.م / يوم',
                'weekly' => 'ج.م / أسبوع',
                'yearly' => 'ج.م / سنة',
                default => 'ج.م / شهر',
            };
            $lines[] = '- القيمة الإيجارية: '.number_format((float) $context['price'], 0)." {$unitLabel}.";
        }

        $lines[] = '';
        $lines[] = 'المعاينة متاحة بالتنسيق المسبق عبر الهاتف أو الواتساب المسجل بالإعلان.';

        $tags = array_values(array_unique(array_filter([
            $typeLabel,
            $areaName,
            $cityName,
            $isFurnished ? 'مفروش' : null,
            ! empty($context['is_for_students']) ? 'سكن طلبة' : null,
            ! empty($context['is_for_expats']) ? 'للمغتربين' : null,
            ! empty($context['has_parking']) ? 'جراج خاص' : null,
        ])));

        return [
            'title' => $title,
            'description' => implode("\n", $lines),
            'tags' => array_slice($tags, 0, 6),
        ];
    }

    private function propertyTypeLabel(?string $type): string
    {
        if ($type === null || $type === '') {
            return 'وحدة سكنية';
        }

        return PropertyType::tryFrom($type)?->label() ?? 'وحدة سكنية';
    }

    private function toMonthlyAmount(float $amount, string $unit): float
    {
        return match ($unit) {
            'daily' => $amount * 30.0,
            'weekly' => $amount * 4.0,
            'yearly' => $amount / 12.0,
            default => $amount,
        };
    }

    private function normalizeArabic(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[إأآا]/u', 'ا', $text) ?? $text;
        $text = preg_replace('/[ة]/u', 'ه', $text) ?? $text;
        $text = preg_replace('/[ى]/u', 'ي', $text) ?? $text;

        return trim(preg_replace('/[ًٌٍَُِّْ]/u', '', $text) ?? $text);
    }
}
