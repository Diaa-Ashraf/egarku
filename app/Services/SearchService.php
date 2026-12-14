<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UsageEventType;
use App\Interfaces\SearchRepositoryInterface;
use App\Interfaces\Services\SearchServiceInterface;
use App\Support\CacheVersion;
use Illuminate\Support\Collection;

class SearchService implements SearchServiceInterface
{
    public function __construct(
        private SearchRepositoryInterface $searchRepository
    ) {}

    public function search(string $query, int $perPage = 20, array $filters = []): array
    {
        $rawQuery = trim($query);
        $normalizedQuery = $rawQuery !== '' ? $this->normalizeArabic($rawQuery) : '';
        $page = (int) ($filters['page'] ?? 1);

        $result = CacheVersion::remember(
            'search',
            'results',
            [
                'q' => $normalizedQuery,
                'per_page' => $perPage,
                'page' => $page,
                'filters' => $filters,
            ],
            300,
            function () use ($rawQuery, $perPage, $filters): array {
                $marketplaces = $this->searchRepository->getActiveMarketplaces();
                $cities = $this->searchRepository->getActiveCities();
                $areas = $this->searchRepository->getActiveAreas();
                $categories = $this->searchRepository->getActiveCategories();

                // 0. Parse natural Arabic constraints (budget, bedrooms, flags, area) before keyword search
                [$parsedFilters, $inferredCityId, $parsedQuery] = $rawQuery !== ''
                    ? $this->parseNaturalArabicQuery($rawQuery, $areas, $filters)
                    : [$filters, null, ''];

                $normalizedParsedQuery = $parsedQuery !== '' ? $this->normalizeArabic($parsedQuery) : '';

                // 1. استخراج المدينة وتصفية الكلمات
                [$detectedCity, $cleanQuery] = $parsedQuery !== ''
                    ? $this->extractCity($normalizedParsedQuery, $parsedQuery, $cities)
                    : [null, ''];

                // 2. فحص تطابق الكلمات مع سوق معين واستخراج السوق من الكلمات
                [$matchedMarketplace, $keywordForAds] = $cleanQuery !== ''
                    ? $this->extractMarketplace($cleanQuery, $marketplaces)
                    : [null, ''];

                $keywordForAds = $this->stripArabicStopWords($keywordForAds);

                // 3. تحديد بارامترات الاستعلام (الفلاتر الصريحة تتجاوز الاستنتاج التلقائي)
                $cityId = isset($parsedFilters['city_id']) ? (int) $parsedFilters['city_id'] : ($detectedCity?->id ?? $inferredCityId);
                $marketplaceId = isset($parsedFilters['marketplace_id']) ? (int) $parsedFilters['marketplace_id'] : $matchedMarketplace?->id;

                if (! $detectedCity && $cityId) {
                    $detectedCity = $cities->firstWhere('id', $cityId);
                }
                if (! $matchedMarketplace && $marketplaceId) {
                    $matchedMarketplace = $marketplaces->firstWhere('id', $marketplaceId);
                }

                // 4. تنفيذ البحث عن الإعلانات
                $adsPaginator = $this->searchRepository->searchAds($keywordForAds, $cityId, $marketplaceId, $perPage, $parsedFilters);
                $adsItems = $adsPaginator->items();

                // 5. اكتشاف السوق المقترح
                $suggestedMarketplace = $matchedMarketplace
                    ?: ($this->findMarketplaceFromCategories($cleanQuery, $categories, $marketplaces)
                        ?: (! empty($adsItems) ? $this->inferMarketplaceFromAds($adsItems, $marketplaces) : null));

                $suggestedMarketplaceData = null;
                if ($suggestedMarketplace) {
                    $suggestedMarketplaceData = [
                        'id' => $suggestedMarketplace->id,
                        'name' => $suggestedMarketplace->name,
                        'slug' => $suggestedMarketplace->slug,
                        'icon' => $suggestedMarketplace->icon,
                        'url' => "/marketplace/{$suggestedMarketplace->slug}",
                    ];
                }

                return [
                    'suggested_marketplace' => $suggestedMarketplaceData,
                    'ads' => $adsItems,
                    'meta' => [
                        'total' => $adsPaginator->total(),
                        'current_page' => $adsPaginator->currentPage(),
                        'last_page' => $adsPaginator->lastPage(),
                        'per_page' => $adsPaginator->perPage(),
                    ],
                    'suggested_marketplaces' => $adsPaginator->isEmpty() ? $marketplaces : [],
                    'detected_city' => $detectedCity ? ['id' => $detectedCity->id, 'name' => $detectedCity->name] : null,
                    'clean_query' => ! empty($keywordForAds) ? $keywordForAds : $rawQuery,
                ];
            }
        );

        $total = (int) ($result['meta']['total'] ?? 0);
        $eventType = $total === 0 ? UsageEventType::ZeroResultSearch : UsageEventType::SearchPerformed;
        app(UsageEventService::class)->record($eventType, [
            'marketplace_id' => $filters['marketplace_id'] ?? ($result['suggested_marketplace']['id'] ?? null),
            'city_id' => $filters['city_id'] ?? ($result['detected_city']['id'] ?? null),
            'area_id' => $filters['area_id'] ?? null,
            'meta' => [
                'query' => $rawQuery,
                'results_total' => $total,
            ],
        ]);

        return $result;
    }

    private function extractCity(string $normalizedQuery, string $rawQuery, $cities): array
    {
        $detectedCity = null;
        $cleanWords = explode(' ', $rawQuery);

        foreach ($cities as $city) {
            $normCity = $this->normalizeArabic($city->name);
            $stemCity = preg_replace('/^ال/', '', $normCity);

            if (str_contains($normalizedQuery, $normCity) || (! empty($stemCity) && str_contains($normalizedQuery, $stemCity))) {
                $detectedCity = $city;
                // إزالة اسم المدينة وحروف الجر الملتصقة بها
                $cleanWords = array_filter($cleanWords, function ($word) use ($normCity, $stemCity) {
                    $normWord = $this->normalizeArabic($word);
                    $cleanWord = preg_replace('/^(في|بـ|ب|من|عن|ال)/u', '', $normWord);

                    return ! in_array($normWord, ['في', 'ب', 'من', 'عن'])
                        && $normWord !== $normCity
                        && $cleanWord !== $stemCity;
                });
                break;
            }
        }

        return [$detectedCity, trim(implode(' ', $cleanWords))];
    }

    private function extractMarketplace(string $query, $marketplaces): array
    {
        $matchedMarketplace = null;
        $words = array_filter(explode(' ', $query));
        $normalizedQuery = $this->normalizeArabic($query);

        foreach ($marketplaces as $marketplace) {
            $normName = $this->normalizeArabic($marketplace->name);
            $slug = strtolower($marketplace->slug);

            // فحص التطابق بالاسم أو الـ slug
            if ($normalizedQuery === $normName || strtolower($query) === $slug || str_contains($normalizedQuery, $normName) || str_contains(strtolower($query), $slug)) {
                $matchedMarketplace = $marketplace;

                // تنقية الكلمات من اسم السوق
                $words = array_filter($words, function ($word) use ($normName, $slug) {
                    $normWord = $this->normalizeArabic($word);

                    return $normWord !== $normName && strtolower($word) !== $slug;
                });
                break;
            }
        }

        return [$matchedMarketplace, trim(implode(' ', $words))];
    }

    private function findMarketplaceFromCategories(string $query, $categories, $marketplaces): ?object
    {
        if (empty($query)) {
            return null;
        }

        $normQuery = $this->normalizeArabic($query);
        $words = array_filter(explode(' ', $normQuery));

        foreach ($categories as $category) {
            $normCatName = $this->normalizeArabic($category->name);
            $catSlug = strtolower($category->slug);

            $matched = false;
            if (str_contains($normQuery, $normCatName) || str_contains($normCatName, $normQuery)) {
                $matched = true;
            }

            if (! $matched) {
                foreach ($words as $word) {
                    if (mb_strlen($word) >= 3 && (str_contains($normCatName, $word) || str_contains($word, $normCatName) || str_contains($catSlug, $word))) {
                        $matched = true;
                        break;
                    }
                }
            }

            if ($matched) {
                return $marketplaces->firstWhere('id', $category->marketplace_id);
            }
        }

        return null;
    }

    private function inferMarketplaceFromAds(array $ads, $marketplaces): ?object
    {
        if (empty($ads)) {
            return null;
        }

        $marketplaceIds = array_column($ads, 'marketplace_id');
        $counts = array_count_values($marketplaceIds);
        arsort($counts);

        $mostFrequentId = array_key_first($counts);

        return $marketplaces->firstWhere('id', $mostFrequentId);
    }

    private function normalizeArabic(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[إأآا]/u', 'ا', $text);
        $text = preg_replace('/[ة]/u', 'ه', $text);
        $text = preg_replace('/[ى]/u', 'ي', $text);
        $text = preg_replace('/[ًٌٍَُِّْ]/u', '', $text);

        return trim($text);
    }

    /**
     * Extract structured search filters from natural Egyptian Arabic search phrases.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: array<string, mixed>, 1: ?int, 2: string}
     */
    private function parseNaturalArabicQuery(string $rawQuery, Collection $areas, array $filters): array
    {
        $remaining = $this->convertArabicNumerals($rawQuery);
        $inferredCityId = null;

        // 1. Extract bedrooms first so "من 3 غرف" is not misparsed as a minimum budget
        if (preg_match('/(?<!\S)(?:من\s+)?(\d+)\s*(?:غرف|غرفه|غرفة|اوض|أوض)(?=\s|$)/ui', $remaining, $m)) {
            if (! isset($filters['bedrooms']) || $filters['bedrooms'] === '' || $filters['bedrooms'] === null) {
                $filters['bedrooms'] = max(1, (int) $m[1]);
            }
            $remaining = trim(str_replace($m[0], ' ', $remaining));
        } elseif (preg_match('/(?<!\S)(?:من\s+)?(?:غرفتين|غرفتان|اوضتين)(?=\s|$)/ui', $remaining, $m)) {
            if (! isset($filters['bedrooms']) || $filters['bedrooms'] === '' || $filters['bedrooms'] === null) {
                $filters['bedrooms'] = 2;
            }
            $remaining = trim(str_replace($m[0], ' ', $remaining));
        } elseif (preg_match('/(?<!\S)(?:من\s+)?(?:غرفة واحدة|غرفه واحده)(?=\s|$)/ui', $remaining, $m)) {
            if (! isset($filters['bedrooms']) || $filters['bedrooms'] === '' || $filters['bedrooms'] === null) {
                $filters['bedrooms'] = 1;
            }
            $remaining = trim(str_replace($m[0], ' ', $remaining));
        }

        // 2. Extract max budget ("تحت 20000", "اقل من 15 الف", "بحد اقصى 12k")
        if (preg_match('/(?<!\S)(?:تحت|اقل من|أقل من|حد اقصى|حد أقصى|بحد اقصى|بحد أقصى|حتى|حتي|لا يزيد عن)\s+(\d+(?:\.\d+)?)(?:\s*(الاف|آلاف|الف|ألف|k))?(?=\s|$)/ui', $remaining, $m)) {
            if (! isset($filters['price_max']) || $filters['price_max'] === '' || $filters['price_max'] === null) {
                $filters['price_max'] = $this->normalizeExtractedPrice($m[1], $m[2] ?? '');
            }
            $remaining = trim(str_replace($m[0], ' ', $remaining));
        }

        // 3. Extract min budget ("فوق 10000", "اكثر من 15 الف", "يبدأ من 8000", avoiding non-price counts)
        if (preg_match('/(?<!\S)(?:فوق|اكثر من|أكثر من|يبدا من|يبدأ من|من)\s+(\d+(?:\.\d+)?)(?:\s*(الاف|آلاف|الف|ألف|k))?(?!\s*(?:غرف|غرفه|غرفة|اوض|أوض|متر|م²|حمام|حمامات|دور|طابق|شهور|شهر|اشهر|أشهر))(?=\s|$)/ui', $remaining, $m)) {
            if (! isset($filters['price_min']) || $filters['price_min'] === '' || $filters['price_min'] === null) {
                $filters['price_min'] = $this->normalizeExtractedPrice($m[1], $m[2] ?? '');
            }
            $remaining = trim(str_replace($m[0], ' ', $remaining));
        }

        // 4. Extract boolean attributes (check negated furnishing phrases before positive ones)
        $negativeFurnishedPhrases = ['غير مفروشة', 'غير مفروشه', 'غير مفروش', 'بدون فرش', 'فاضية', 'فاضيه', 'على المحارة', 'علي المحاره'];
        foreach ($negativeFurnishedPhrases as $phrase) {
            $pattern = '/(?:^|\s)'.preg_quote($phrase, '/').'(?=\s|$)/ui';
            if (preg_match($pattern, $remaining)) {
                if (! array_key_exists('is_furnished', $filters) || $filters['is_furnished'] === null || $filters['is_furnished'] === '') {
                    $filters['is_furnished'] = false;
                }
                $remaining = trim(preg_replace($pattern, ' ', $remaining) ?? $remaining);
            }
        }

        $flagPatterns = [
            'is_furnished' => ['مفروشة', 'مفروشه', 'مفروش', 'بالفرش'],
            'direct_owner_only' => ['مالك مباشر', 'من المالك', 'بدون وسيط', 'بدون سمسار'],
            'is_for_expats' => ['للمغتربين', 'مغتربين', 'مغترب'],
            'is_for_students' => ['للطلبه', 'للطلبة', 'للطلاب', 'طلبه', 'طلبة', 'طلاب'],
            'has_parking' => ['موقف سيارة', 'موقف سياره', 'جراج', 'باركنج'],
        ];

        foreach ($flagPatterns as $filterKey => $phrases) {
            foreach ($phrases as $phrase) {
                $pattern = '/(?:^|\s)'.preg_quote($phrase, '/').'(?=\s|$)/ui';
                if (preg_match($pattern, $remaining)) {
                    if (! array_key_exists($filterKey, $filters) || $filters[$filterKey] === null || $filters[$filterKey] === '') {
                        $filters[$filterKey] = true;
                    }
                    $remaining = trim(preg_replace($pattern, ' ', $remaining) ?? $remaining);
                }
            }
        }

        // 5. Extract area from known areas dictionary (word-boundary anchored, longest name first)
        if ($areas->isNotEmpty()) {
            $sortedAreas = $areas->sortByDesc(static fn ($area): int => mb_strlen((string) $area->name));
            $normRemaining = $this->normalizeArabic($remaining);

            foreach ($sortedAreas as $area) {
                $normArea = $this->normalizeArabic((string) $area->name);
                if (mb_strlen($normArea) < 3) {
                    continue;
                }

                $stemArea = preg_replace('/^ال/', '', $normArea) ?? $normArea;
                if (mb_strlen($stemArea) < 3) {
                    continue;
                }

                $normPattern = '/(?:^|\s)(?:في|بـ|ب)?(?:ال)?'.preg_quote($stemArea, '/').'(?=\s|$)/u';
                if (preg_match($normPattern, $normRemaining)) {
                    if (empty($filters['area_id'])) {
                        $filters['area_id'] = (int) $area->id;
                        $inferredCityId = (int) $area->city_id;
                    }
                    $areaRegex = $this->arabicFuzzyRegex($stemArea);
                    $remaining = trim(preg_replace('/(?:^|\s)(?:في|بـ|ب)?(?:ال)?'.$areaRegex.'(?=\s|$)/ui', ' ', $remaining) ?? $remaining);
                    break;
                }
            }
        }

        return [$filters, $inferredCityId, preg_replace('/\s+/u', ' ', trim($remaining)) ?? ''];
    }

    private function convertArabicNumerals(string $text): string
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ',' => '', '٬' => '',
        ]);
    }

    private function normalizeExtractedPrice(string $number, string $unit): float
    {
        $value = (float) str_replace(',', '', $number);
        $hasThousandUnit = trim($unit) !== '';

        if ($hasThousandUnit && $value < 1000) {
            return $value * 1000;
        }

        return $value;
    }

    private function stripArabicStopWords(string $query): string
    {
        if (trim($query) === '') {
            return '';
        }

        $stopWords = [
            'عايز', 'عايزه', 'عايزة', 'محتاج', 'محتاجه', 'محتاجة', 'اريد', 'أريد',
            'ابحث', 'أبحث', 'دور', 'بدور', 'عن', 'في', 'فى', 'من', 'الي', 'إلى', 'الى',
            'على', 'علي', 'تحت', 'فوق', 'اقل', 'أقل', 'اكثر', 'أكثر', 'حد', 'اقصي', 'اقصى', 'أقصى',
            'ادني', 'ادنى', 'أدنى', 'جنيه', 'ج.م', 'ج', 'الف', 'ألف', 'الاف', 'آلاف',
            'شهري', 'شهريا', 'شهرياً', 'للايجار', 'للإيجار', 'ايجار', 'إيجار', 'سكن', 'مع', 'و',
        ];

        $words = preg_split('/\s+/u', trim($query)) ?: [];
        $filtered = [];

        foreach ($words as $word) {
            $norm = $this->normalizeArabic($word);
            if ($norm === '' || in_array($norm, $stopWords, true)) {
                continue;
            }
            $filtered[] = $word;
        }

        return implode(' ', $filtered);
    }

    private function arabicFuzzyRegex(string $normalizedWord): string
    {
        $escaped = preg_quote($normalizedWord, '/');
        $escaped = str_replace('ا', '[إأآا]', $escaped);
        $escaped = str_replace('ه', '[ةه]', $escaped);

        return str_replace('ي', '[يى]', $escaped);
    }
}
