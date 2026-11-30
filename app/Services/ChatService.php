<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UsageEventType;
use App\Interfaces\ChatRepositoryInterface;
use App\Interfaces\Services\ChatServiceInterface;
use App\Models\Setting;
use App\Repositories\ChatRepository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatService implements ChatServiceInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private MatchingService $matchingService,
    ) {}

    /**
     * Public AI search & real-time market analysis.
     *
     * @return array{reply: string, ads: Collection, market_summary: array<string, mixed>, fallback: bool}
     */
    public function smartSearch(string $message, ?int $marketplaceId, ?int $cityId): array
    {
        $aiEnabled = (bool) Setting::get('ai_enabled', true);

        app(UsageEventService::class)->record(UsageEventType::AiChatQuestion, [
            'marketplace_id' => $marketplaceId,
            'city_id' => $cityId,
            'meta' => ['question' => $message],
        ]);

        $keywords = $this->extractKeywords($message);
        $parsedPrompt = $this->matchingService->parseNaturalPrompt($message);
        $constraints = $parsedPrompt['parsed_criteria'] ?? [];
        $hasConstraints = ChatRepository::normalizeConstraints($constraints, $cityId)['has_constraints'];

        $searchOutcome = $this->chatRepository->searchAdsByConstraints($keywords, $constraints, $cityId, $marketplaceId, 12);
        $ads = $searchOutcome['ads'];
        $exactMatch = (bool) ($searchOutcome['exact_match'] ?? true);
        $marketSummary = $this->chatRepository->getMarketSummary($marketplaceId, $cityId);

        if (! $aiEnabled) {
            return [
                'reply' => $this->buildSmartSearchFallback($message, $ads, $marketSummary, $exactMatch, $hasConstraints),
                'ads' => $ads,
                'market_summary' => $marketSummary,
                'fallback' => true,
            ];
        }

        $contextAds = $exactMatch && $ads->isNotEmpty()
            ? $ads
            : $this->chatRepository->getAdsContext($marketplaceId, $cityId, 20);
        $adsContextText = $this->formatAdsContext($contextAds);
        $marketContextText = $this->formatMarketSummaryContext($marketSummary);
        $matchNote = (! $exactMatch && $hasConstraints)
            ? "\nتنبيه: لم تتطابق أي وحدة مع كل شروط البحث حرفياً، فاذكر ذلك بوضوح واعرض البدائل المتاحة فقط.\n"
            : '';

        $systemPrompt = "أنت مساعد ذكي ومستشار عقاري في منصة 'إيجاركو' (منصة إيجارات متخصصة في مصر للعقارات والسيارات والفنادق والخدمات).\n"
            ."مهمتك مساعدة المستخدم في العثور على أفضل الإيجارات أو تحليل وضع السوق والأسعار بدقة.\n"
            ."قواعد الرد الإلزامية:\n"
            ."1. تحدث باللغة العربية بأسلوب عملي وواضح ومختصر.\n"
            ."2. اعتمد فقط على إحصائيات السوق وبيانات الإعلانات المتاحة في السياق.\n"
            ."3. عند سؤال المستخدم عن تحليل السوق أو الأسعار، اعرض الأرقام والمتوسطات وأهم المدن والأقسام بوضوح.\n"
            ."4. عند البحث عن وحدة، اذكر السعر والمنطقة والميزة الأساسية، وإذا لم يوجد تطابق كامل أخبر المستخدم بوضوح أن النتائج بديلة.\n"
            .$matchNote."\n"
            ."ملخص السوق الحقيقي من قاعدة البيانات:\n".$marketContextText."\n"
            ."قائمة الإعلانات المتاحة حالياً في السياق:\n".$adsContextText;

        $reply = $this->callAiProvider($systemPrompt, $message);
        $isFallback = $reply === null;

        return [
            'reply' => $reply ?? $this->buildSmartSearchFallback($message, $ads, $marketSummary, $exactMatch, $hasConstraints),
            'ads' => $ads,
            'market_summary' => $marketSummary,
            'fallback' => $isFallback,
        ];
    }

    /**
     * Protected vendor analytics AI & DB-backed performance insights.
     *
     * @return array{reply: string, stats: array<string, mixed>, fallback: bool}
     */
    public function vendorAnalytics(string $message, int $userId): array
    {
        $stats = $this->chatRepository->getVendorStats($userId);
        $aiEnabled = (bool) Setting::get('ai_enabled', true);

        if (! $aiEnabled) {
            return [
                'reply' => $this->buildVendorAnalyticsFallback($stats),
                'stats' => $stats,
                'fallback' => true,
            ];
        }

        $statsContext = $this->formatVendorStatsContext($stats);

        $systemPrompt = "أنت مستشار تطوير أعمال وتسويق عقاري في منصة 'إيجاركو'.\n"
            ."مهمتك تحليل أداء إعلانات المعلن وتقديم نصائح عملية مبنية على أرقامه الحقيقية لزيادة المشاهدات والتواصل.\n"
            ."قواعد التحليل الإلزامية:\n"
            ."1. تحدث باللغة العربية بأسلوب عملي ومشجع.\n"
            ."2. حلل الأرقام بدقة (نسبة التواصل للمشاهدات، الإعلانات النشطة والمعلقة والمنتهية، قنوات التواصل).\n"
            ."3. قدم 3 خطوات عملية قابلة للتنفيذ فوراً.\n\n"
            ."بيانات أداء المعلن الحالية:\n".$statsContext;

        $reply = $this->callAiProvider($systemPrompt, $message);
        $isFallback = $reply === null;

        return [
            'reply' => $reply ?? $this->buildVendorAnalyticsFallback($stats),
            'stats' => $stats,
            'fallback' => $isFallback,
        ];
    }

    private function callAiProvider(string $systemPrompt, string $userMessage): ?string
    {
        $provider = strtolower(trim((string) (Setting::get('ai_provider') ?: config('services.ai.provider', 'glm'))));
        $rawTemp = Setting::get('ai_temperature');
        $temperature = is_numeric($rawTemp) ? min(1.0, max(0.0, (float) $rawTemp)) : 0.7;
        $maxTokens = max(100, (int) Setting::get('ai_max_tokens', 1000));

        return match ($provider) {
            'gemini' => $this->callGemini($systemPrompt, $userMessage, $temperature, $maxTokens),
            'openai' => $this->callOpenAiCompatible(
                providerLabel: 'OpenAI',
                baseUrl: 'https://api.openai.com/v1/chat/completions',
                apiKey: (string) (Setting::get('openai_api_key') ?: config('services.ai.openai_api_key', '')),
                model: (string) (Setting::get('openai_model') ?: config('services.ai.openai_model', 'gpt-4o-mini')),
                systemPrompt: $systemPrompt,
                userMessage: $userMessage,
                temperature: $temperature,
                maxTokens: $maxTokens
            ),
            default => $this->callOpenAiCompatible(
                providerLabel: 'GLM',
                baseUrl: (string) config('services.glm.base_url', 'https://open.bigmodel.cn/api/paas/v4/chat/completions'),
                apiKey: (string) (Setting::get('glm_api_key') ?: config('services.glm.api_key', '')),
                model: (string) (Setting::get('glm_model') ?: config('services.glm.model', 'glm-4-flash')),
                systemPrompt: $systemPrompt,
                userMessage: $userMessage,
                temperature: $temperature,
                maxTokens: $maxTokens
            ),
        };
    }

    private function callOpenAiCompatible(
        string $providerLabel,
        string $baseUrl,
        string $apiKey,
        string $model,
        string $systemPrompt,
        string $userMessage,
        float $temperature,
        int $maxTokens
    ): ?string {
        if (trim($apiKey) === '') {
            Log::warning("{$providerLabel} API Key is not configured.");

            return null;
        }

        $response = $this->postAiRequest(
            providerLabel: $providerLabel,
            url: $baseUrl,
            headers: ['Authorization' => 'Bearer '.trim($apiKey)],
            payload: [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ],
            model: $model
        );

        if (! $response) {
            return null;
        }

        $content = $response->json('choices.0.message.content');

        return is_string($content) && trim($content) !== '' ? trim($content) : null;
    }

    private function callGemini(
        string $systemPrompt,
        string $userMessage,
        float $temperature,
        int $maxTokens
    ): ?string {
        $apiKey = trim((string) (Setting::get('gemini_api_key') ?: config('services.ai.gemini_api_key', '')));
        $model = trim((string) (Setting::get('gemini_model') ?: config('services.ai.gemini_model', 'gemini-2.5-flash')));

        if ($apiKey === '') {
            Log::warning('Gemini API Key is not configured.');

            return null;
        }

        $response = $this->postAiRequest(
            providerLabel: 'Gemini',
            url: "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
            headers: ['x-goog-api-key' => $apiKey],
            payload: [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userMessage]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ],
            ],
            model: $model
        );

        if (! $response) {
            return null;
        }

        $content = $response->json('candidates.0.content.parts.0.text');

        return is_string($content) && trim($content) !== '' ? trim($content) : null;
    }

    /**
     * Send an HTTP POST request to an external AI provider with unified error logging.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     */
    private function postAiRequest(
        string $providerLabel,
        string $url,
        array $headers,
        array $payload,
        string $model
    ): ?Response {
        try {
            $response = Http::withHeaders([
                ...$headers,
                'Content-Type' => 'application/json',
            ])
                ->timeout(25)
                ->post($url, $payload);

            if ($response->successful()) {
                return $response;
            }

            Log::error("{$providerLabel} API Error: ".$response->body(), [
                'status' => $response->status(),
                'model' => $model,
            ]);
        } catch (\Throwable $e) {
            Log::error("{$providerLabel} API Connection Failed: ".$e->getMessage());
        }

        return null;
    }

    /**
     * Build a real data-backed Arabic response when the external AI provider is unavailable.
     *
     * @param  array<string, mixed>  $marketSummary
     */
    private function buildSmartSearchFallback(
        string $message,
        Collection $ads,
        array $marketSummary,
        bool $exactMatch = true,
        bool $hasConstraints = false
    ): string {
        $totalAds = (int) ($marketSummary['total_active_ads'] ?? 0);

        if ($totalAds === 0 && $ads->isEmpty()) {
            return 'لا توجد إعلانات نشطة مسجلة حالياً في هذا النطاق. يمكنك تصفح باقي الأسواق أو إضافة إعلانك الآن من زر أضف إعلانك.';
        }

        $avgPrice = number_format((float) ($marketSummary['avg_price'] ?? 0), 0);
        $minPrice = number_format((float) ($marketSummary['min_price'] ?? 0), 0);
        $maxPrice = number_format((float) ($marketSummary['max_price'] ?? 0), 0);

        $topCitiesText = collect($marketSummary['top_cities'] ?? [])
            ->take(3)
            ->map(static fn (array $city): string => "{$city['name']} ({$city['ads_count']})")
            ->implode('، ');

        $topCategoriesText = collect($marketSummary['top_categories'] ?? [])
            ->take(3)
            ->map(static fn (array $cat): string => "{$cat['name']} ({$cat['ads_count']})")
            ->implode('، ');

        if ($this->isMarketAnalysisIntent($message) && ! $hasConstraints) {
            $lines = [
                "تحليل السوق الحالي على إيجاركو ({$totalAds} إعلان نشط):",
                "- نطاق الأسعار: يبدأ من {$minPrice} ج.م ويصل إلى {$maxPrice} ج.م بمتوسط {$avgPrice} ج.م.",
            ];

            if ($topCitiesText !== '') {
                $lines[] = "- أكثر المدن توفراً: {$topCitiesText}.";
            }

            if ($topCategoriesText !== '') {
                $lines[] = "- أبرز الفئات النشطة: {$topCategoriesText}.";
            }

            if ($ads->isNotEmpty()) {
                $lines[] = 'عرضنا لك بالأسفل أبرز الوحدات المتاحة حالياً لتقييم العرض والطلب مباشرة.';
            }

            return implode("\n", $lines);
        }

        $count = $ads->count();
        $firstAd = $ads->first();

        if (! $exactMatch && $hasConstraints) {
            if ($count > 0 && $firstAd) {
                $samplePrice = number_format((float) ($firstAd->price ?? 0), 0);

                return "لم نجد وحدات مطابقة لكل شروطك بدقة حالياً (من إجمالي {$totalAds} وحدة نشطة بالسوق). إليك أقرب {$count} بدائل متاحة حالياً، ومنها \"{$firstAd->title}\" بسعر {$samplePrice} ج.م في {$firstAd->city_name} - {$firstAd->area_name}.";
            }

            return "لم نجد وحدات مطابقة لكل شروطك بدقة حالياً ضمن {$totalAds} وحدة نشطة. جرّب توسيع الميزانية أو تعديل المحافظة.";
        }

        if ($count > 0 && $firstAd) {
            $samplePrice = number_format((float) ($firstAd->price ?? 0), 0);

            return "وجدنا لك {$count} عروض متاحة حالياً (من إجمالي {$totalAds} وحدة نشطة بالسوق، بمتوسط سعر {$avgPrice} ج.م). أقرب خيار هو \"{$firstAd->title}\" بسعر {$samplePrice} ج.م في {$firstAd->city_name} - {$firstAd->area_name}.";
        }

        return "يوجد حالياً {$totalAds} وحدة نشطة في السوق بأسعار تبدأ من {$minPrice} ج.م. جرّب تعديل كلمات البحث أو تصفح صفحة البحث الشامل.";
    }

    /**
     * Build a real data-backed Arabic performance report for vendors when AI is unavailable.
     *
     * @param  array<string, mixed>  $stats
     */
    private function buildVendorAnalyticsFallback(array $stats): string
    {
        $totalAds = (int) ($stats['total_ads'] ?? 0);
        $activeAds = (int) ($stats['active_ads'] ?? 0);
        $pendingAds = (int) ($stats['pending_ads'] ?? 0);
        $expiredAds = (int) ($stats['expired_ads'] ?? 0);
        $totalViews = (int) ($stats['total_views'] ?? 0);
        $totalContacts = (int) ($stats['total_contacts'] ?? 0);

        if ($totalAds === 0) {
            return "لا توجد إعلانات مسجلة في حسابك حتى الآن.\nابدأ بنشر أول إعلان مع 3 صور واضحة وسعر تنافسي ليظهر في نتائج البحث فوراً.";
        }

        $conversionRate = $totalViews > 0 ? round(($totalContacts / $totalViews) * 100, 1) : 0.0;
        $lines = [
            'ملخص أداء إعلاناتك الفعلي:',
            "- الإعلانات: {$totalAds} إجمالي ({$activeAds} نشط، {$pendingAds} قيد المراجعة، {$expiredAds} منتهي).",
            "- التفاعل: {$totalViews} مشاهدة و{$totalContacts} طلب تواصل (نسبة التحويل {$conversionRate}%).",
        ];

        $topAd = $stats['top_performing_ads'][0] ?? null;
        if ($topAd) {
            $lines[] = "- أعلى إعلان أداءً: \"{$topAd->title}\" ({$topAd->views_count} مشاهدة، {$topAd->contacts_count} تواصل).";
        }

        $recommendations = [];
        if ($expiredAds > 0) {
            $recommendations[] = "جدد {$expiredAds} إعلان منتهي من لوحة المعلن لاستعادة الظهور.";
        }
        if ($totalViews > 20 && $conversionRate < 3.0) {
            $recommendations[] = 'نسبة التواصل أقل من 3%؛ حسّن العنوان والسعر وأضف تفاصيل المزايا والصور لتشجيع المستأجرين على الاتصال.';
        }
        if ($pendingAds > 0) {
            $recommendations[] = "لديك {$pendingAds} إعلان بانتظار المراجعة وتفعيل الظهور.";
        }
        if (empty($recommendations)) {
            $recommendations[] = 'أداؤك متوازن؛ حافظ على تأكيد توفر الوحدات أسبوعياً والرد السريع على الاستفسارات لرفع ترتيبك.';
        }

        $lines[] = 'التوصية: '.implode(' ', $recommendations);

        return implode("\n", $lines);
    }

    private function isMarketAnalysisIntent(string $message): bool
    {
        $normalized = $this->normalizeArabicText($message);
        $signals = ['تحليل', 'احلل', 'حلل', 'السوق', 'سوق', 'متوسط', 'اسعار', 'سعر', 'احصائيات', 'اعلانات', 'مناطق', 'ارخص', 'اغلي'];

        foreach ($signals as $signal) {
            if (str_contains($normalized, $signal)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function formatMarketSummaryContext(array $summary): string
    {
        $topCities = collect($summary['top_cities'] ?? [])
            ->map(static fn (array $c): string => "{$c['name']} ({$c['ads_count']})")
            ->implode('، ');

        $topCategories = collect($summary['top_categories'] ?? [])
            ->map(static fn (array $c): string => "{$c['name']} ({$c['ads_count']})")
            ->implode('، ');

        return "إجمالي الإعلانات النشطة: {$summary['total_active_ads']}\n"
            ."متوسط السعر: {$summary['avg_price']} ج.م | أقل سعر: {$summary['min_price']} ج.م | أعلى سعر: {$summary['max_price']} ج.م\n"
            .'أكثر المدن: '.($topCities !== '' ? $topCities : 'غير متوفر')."\n"
            .'أكثر الفئات: '.($topCategories !== '' ? $topCategories : 'غير متوفر')."\n";
    }

    private function formatAdsContext(Collection $ads): string
    {
        if ($ads->isEmpty()) {
            return "لا توجد إعلانات متاحة حالياً في قاعدة البيانات.\n";
        }

        $text = '';
        foreach ($ads as $index => $ad) {
            $num = $index + 1;
            $priceUnit = match ($ad->price_unit) {
                'daily' => 'يومياً',
                'weekly' => 'أسبوعياً',
                'monthly' => 'شهرياً',
                'yearly' => 'سنوياً',
                default => '',
            };

            $text .= "{$num}. [إعلان #{$ad->id}] العنوان: {$ad->title} | السعر: {$ad->price} {$priceUnit} | الموقع: {$ad->city_name} - {$ad->area_name} | القسم: {$ad->category_name} ({$ad->marketplace_name})\n";
        }

        return $text;
    }

    private function formatVendorStatsContext(array $stats): string
    {
        $breakdownText = '';
        if (! empty($stats['contacts_breakdown'])) {
            foreach ($stats['contacts_breakdown'] as $type => $count) {
                $breakdownText .= "- {$type}: {$count} تواصل\n";
            }
        } else {
            $breakdownText = "لا توجد تفاصيل تواصل بعد.\n";
        }

        $topAdsText = '';
        if (! empty($stats['top_performing_ads'])) {
            foreach ($stats['top_performing_ads'] as $ad) {
                $topAdsText .= "- إعلان (#{$ad->id}) '{$ad->title}': {$ad->views_count} مشاهدة، {$ad->contacts_count} طلب تواصل (الحالة: {$ad->status})\n";
            }
        } else {
            $topAdsText = "لا توجد إعلانات منشورة بعد.\n";
        }

        return "إجمالي الإعلانات: {$stats['total_ads']}\n"
            ."الإعلانات النشطة: {$stats['active_ads']}\n"
            ."الإعلانات المعلقة للمراجعة: {$stats['pending_ads']}\n"
            ."الإعلانات المنتهية: {$stats['expired_ads']}\n"
            ."إجمالي المشاهدات: {$stats['total_views']}\n"
            ."إجمالي طلبات التواصل: {$stats['total_contacts']}\n\n"
            ."قنوات التواصل الأكثر استخداماً:\n".$breakdownText."\n"
            ."أفضل الإعلانات أداءً:\n".$topAdsText;
    }

    private function extractKeywords(string $message): array
    {
        $stopWords = [
            'عايز', 'اريد', 'ابحث', 'عن', 'في', 'من', 'الي', 'مع', 'علي', 'هل', 'يوجد', 'لو',
            'سمحت', 'كام', 'بكام', 'ممكن', 'تحليل', 'احلل', 'حلل', 'ليا', 'لي', 'للمستخدم',
            'السوق', 'سوق', 'اعلانات', 'الاعلانات', 'اداء',
        ];

        $stripped = preg_replace('/[ًٌٍَُِّْ]/u', '', mb_strtolower($message, 'UTF-8')) ?? $message;
        $stripped = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]/u', ' ', $stripped) ?? $stripped;

        $tokens = [];
        foreach (array_filter(explode(' ', $stripped)) as $rawWord) {
            $normalizedWord = $this->normalizeArabicText($rawWord);
            if (mb_strlen($normalizedWord) < 2 || in_array($normalizedWord, $stopWords, true)) {
                continue;
            }

            // Include both original and normalized forms so SQL LIKE matches e.g. both "شقة" and "شقه"
            $tokens[] = $rawWord;
            if ($normalizedWord !== $rawWord) {
                $tokens[] = $normalizedWord;
            }
        }

        return array_values(array_unique($tokens));
    }

    private function normalizeArabicText(string $text): string
    {
        $normalized = preg_replace('/[إأآا]/u', 'ا', mb_strtolower($text, 'UTF-8')) ?? $text;
        $normalized = preg_replace('/[ة]/u', 'ه', $normalized) ?? $normalized;
        $normalized = preg_replace('/[ى]/u', 'ي', $normalized) ?? $normalized;

        return preg_replace('/[ًٌٍَُِّْ]/u', '', $normalized) ?? $normalized;
    }
}
