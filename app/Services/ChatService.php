<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UsageEventType;
use App\Interfaces\ChatRepositoryInterface;
use App\Interfaces\Services\ChatServiceInterface;
use App\Models\ServicePrice;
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
        if ($sortBy = $this->detectPriceSortPreference($message)) {
            $constraints['sort_by'] = $sortBy;
        }

        $hasConstraints = ChatRepository::normalizeConstraints($constraints, $cityId)['has_constraints'];
        $isOffTopic = ! $hasConstraints && $this->isOffTopicMessage($message);
        $isPlatformInfo = ! $hasConstraints && ! $isOffTopic && $this->isPlatformInfoQuestion($message);
        $suppressAds = $isOffTopic || $isPlatformInfo;

        if ($suppressAds) {
            $ads = collect();
            $exactMatch = true;
        } else {
            $searchOutcome = $this->chatRepository->searchAdsByConstraints($keywords, $constraints, $cityId, $marketplaceId, 12);
            $ads = $searchOutcome['ads'];
            $exactMatch = (bool) ($searchOutcome['exact_match'] ?? true);
        }

        $marketSummary = $this->chatRepository->getMarketSummary($marketplaceId, $cityId);

        if (! $aiEnabled) {
            return [
                'reply' => $this->buildSmartSearchFallback($message, $ads, $marketSummary, $exactMatch, $hasConstraints, $isOffTopic, $isPlatformInfo),
                'ads' => $ads,
                'market_summary' => $marketSummary,
                'fallback' => true,
            ];
        }

        $contextAds = $suppressAds
            ? collect()
            : ($ads->isNotEmpty()
                ? $ads
                : ($hasConstraints ? collect() : $this->chatRepository->getAdsContext($marketplaceId, $cityId, 20)));
        $adsContextText = $this->formatAdsContext($contextAds);
        $marketContextText = $this->formatMarketSummaryContext($marketSummary);
        $platformFactsText = $this->formatPlatformFactsContext();
        $matchNote = (! $exactMatch && $hasConstraints)
            ? ($ads->isEmpty()
                ? "\nتنبيه: لم تتطابق أي وحدة أو بديل قريب مع الميزانية والمنطقة ونوع الوحدة المطلوبة، فأبلغ المستخدم بذلك بوضوح واقترح توسيع الميزانية أو تعديل المنطقة دون عرض وحدات بعيدة أو أغلى بكثير.\n"
                : "\nتنبيه: لم تتطابق أي وحدة مع كل شروط البحث حرفياً، فاذكر ذلك بوضوح واعرض البدائل القريبة المتاحة أدناه فقط.\n")
            : '';

        $systemPrompt = "أنت مساعد ذكي ومستشار عقاري في منصة 'إيجاركو' (منصة إيجارات متخصصة في مصر للعقارات والسيارات والفنادق والخدمات).\n"
            ."مهمتك مساعدة المستخدم في العثور على أفضل الإيجارات، تحليل وضع السوق والأسعار، وشرح مميزات وباقات منصة إيجاركو بوضوح.\n"
            ."{$platformFactsText}\n"
            ."قواعد الرد الإلزامية:\n"
            ."1. تحدث باللغة العربية بأسلوب عملي وواضح ومختصر (وبالإنجليزية فقط إذا سألك المستخدم بالإنجليزية).\n"
            ."2. اعتمد فقط على إحصائيات السوق وبيانات الإعلانات وأسعار المنصة المذكورة في السياق ولا تخترع أي أسعار أو سياسات غير مذكورة.\n"
            ."3. إذا سأل المستخدم خارج نطاق العقارات والإيجارات أو منصة إيجاركو (مثل كتابة أكواد برمجية أو السياسة أو النكت)، اعتذر بلطف وأخبره أنك مساعد متخصص في الإيجارات ومنصة إيجاركو فقط.\n"
            ."4. عند سؤال المستخدم عن تحليل السوق أو الأسعار، اعرض الأرقام والمتوسطات وأهم المدن والأقسام بدقة دون تغيير أي رقم (مثلاً 3,800 تبقى 3,800 وليس 38,000).\n"
            ."5. عند البحث عن وحدة أو السؤال عن أرخص/أغلى وحدة، التزم تماماً بالأسعار المذكورة في قائمة الإعلانات أدناه واذكر السعر والمنطقة والميزة الأساسية، وإذا لم يوجد تطابق كامل أخبر المستخدم بوضوح أن النتائج بديلة.\n"
            ."6. يجب دائماً ذكر وحدة السعر كاملة مع أي رقم (مثل: ج.م / يوم أو ج.م / شهر)، ويُمنع تماماً خلط الإيجار اليومي مع الشهري في نفس العمود أو مقارنة سعر يومي بميزانية شهرية على أنه أقل منها.\n"
            ."7. فرّق دائماً بوضوح بين «خدمات التمييز» (تمييز إعلان/شركة/بانر) وبين «باقات تسويق الوحدة الفاضية»، ووجّه لأي استفسار عن الاسترجاع أو الشكاوى إلى /contact.\n"
            ."8. فضّل عرض البيانات في نقاط منظمة (`-` أو `1.`) بدلاً من جداول Markdown العريضة، وإذا استخدمت جدولاً فالتزم بالأرقام ووحدات السعر حرفياً.\n"
            .$matchNote."\n"
            ."ملخص السوق الحقيقي من قاعدة البيانات:\n".$marketContextText."\n"
            ."قائمة الإعلانات المتاحة حالياً في السياق:\n".$adsContextText;

        $reply = $this->callAiProvider($systemPrompt, $message);
        $isFallback = $reply === null;

        return [
            'reply' => $reply ?? $this->buildSmartSearchFallback($message, $ads, $marketSummary, $exactMatch, $hasConstraints, $isOffTopic, $isPlatformInfo),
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
                'reply' => $this->buildVendorAnalyticsFallback($stats, $message, $userId),
                'stats' => $stats,
                'fallback' => true,
            ];
        }

        $statsContext = $this->formatVendorStatsContext($stats);
        $platformFactsText = $this->formatPlatformFactsContext();

        $systemPrompt = "أنت مستشار تطوير أعمال وتسويق عقاري في منصة 'إيجاركو'.\n"
            ."مهمتك الإجابة المباشرة على سؤال المعلن وتقديم نصائح عملية مبنية على أرقامه الحقيقية وبيانات المنصة الفعلية فقط.\n"
            ."{$platformFactsText}\n"
            ."قواعد التحليل الإلزامية:\n"
            ."1. أجب عن سؤال المعلن المحدد مباشرة بالعربية ولا تكرر ملخصاً عاماً إذا سأل عن نقطة معينة.\n"
            ."2. اذكر أسماء إعلاناته وأرقامه الحقيقية بدقة.\n"
            ."3. قدّم خطوات عملية فقط عندما يسأل المعلن عن تحسين الأداء أو زيادة المشاهدات أو التواصل — لا تضف قائمة خطوات ثابتة للأسئلة العامة أو القصيرة.\n"
            ."4. إذا كان السؤال خارج نطاق الإيجارات وأداء الإعلانات ومنصة إيجاركو (مثل النكت أو السياسة أو البرمجة)، اعتذر بلطف وبإيجاز واذكر أنك مساعد متخصص في أداء إعلاناتك على إيجاركو فقط.\n\n"
            ."بيانات أداء المعلن الحالية:\n".$statsContext;

        $reply = $this->callAiProvider($systemPrompt, $message);
        $isFallback = $reply === null;

        return [
            'reply' => $reply ?? $this->buildVendorAnalyticsFallback($stats, $message, $userId),
            'stats' => $stats,
            'fallback' => $isFallback,
        ];
    }

    private function callAiProvider(string $systemPrompt, string $userMessage): ?string
    {
        $provider = strtolower(trim((string) (Setting::get('ai_provider') ?: config('services.ai.provider', 'glm'))));
        $rawTemp = Setting::get('ai_temperature');
        $temperature = is_numeric($rawTemp) ? min(1.0, max(0.0, (float) $rawTemp)) : 0.7;
        $maxTokens = max(100, (int) Setting::get('ai_max_tokens', 2048));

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
        $model = trim((string) (Setting::get('gemini_model') ?: config('services.ai.gemini_model', 'gemini-3.5-flash-lite')));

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
                    'maxOutputTokens' => max(4096, $maxTokens),
                ],
            ],
            model: $model
        );

        if (! $response) {
            return null;
        }

        if ($response->json('candidates.0.finishReason') === 'MAX_TOKENS') {
            Log::warning('Gemini response reached MAX_TOKENS limit.', ['model' => $model]);
        }

        $parts = $response->json('candidates.0.content.parts', []);
        $content = collect(is_array($parts) ? $parts : [])
            ->filter(static fn (mixed $part): bool => is_array($part)
                && empty($part['thought'])
                && isset($part['text'])
                && is_string($part['text']))
            ->pluck('text')
            ->implode('');

        return trim($content) !== '' ? trim($content) : null;
    }

    private function formatPlatformFactsContext(): string
    {
        $servicePricesContext = $this->formatServicePricesContext();

        return "مميزات وحقائق منصة إيجاركو الفعلية (موحدة — لا تخترع غيرها):\n"
            ."- للمستأجرين: البحث الذكي بالعربية، سوق إيجار بالغرفة والسرير (/rooms) بدون عمولة منصة في المرحلة الأولى، محرك التطابق الذكي والتنبيهات الفورية (/matching)، مسار الإيجار القديم (/old-rent)، محاضر الاستلام المصوّرة لحماية الطرفين (/inspections)، التقييم الائتماني (/credit-score)، وشارات التوثيق («مالك مباشر بدون وسيط» و«إعلان موثّق»).\n"
            ."- للمعلنين والملاك: نشر إعلان من زر «أضف إعلانك» عبر نموذج من 4 خطوات، رابط مشاركة مستقل لكل وحدة مع تتبع المصادر، نظام CRM للرد المباشر، المستأجرون المطابقون، وتأكيد التوفر الأسبوعي.\n"
            ."- شروط نشر الإعلان قبل القبول: رفع 3 صور واضحة على الأقل (حد أقصى 10 صور بحجم 5 ميجابايت للصورة)، كتابة وصف تفصيلي واضح (30 حرفاً على الأقل)، توفر رقم تواصل صحيح، تحديد السعر ووحدة السعر، ثم مراجعة الإدارة قبل الظهور في البحث.\n"
            ."- خدمات المرحلة القادمة (للتسجيل في قائمة الانتظار عبر /coming-soon و/b2b): العقود الإلكترونية، سكن الشركات B2B، الإيجار المضمون، نقل العقود، حماية التأمين، وإدارة المفروش.\n"
            ."- المنصة تعمل عبر المتصفح ولا يوجد تطبيق موبايل حالياً.\n"
            ."- ترقية أو تمييز إعلان تتم من تبويب «خدمات التمييز» في لوحة المعلن (وليس من زر داخل تبويب إعلاناتي).\n"
            ."- أسعار خدمات التمييز وباقات التسويق الحالية في المنصة:\n{$servicePricesContext}\n"
            .'- الدعم الفني وسياسة الاسترجاع: لأي استفسار عن الاسترجاع، الاسترداد، الشكاوى، أو مواعيد وتواصل الدعم وجّه المستخدم لصفحة /contact ولا تخترع أرقام هواتف أو شروط استرجاع غير مذكورة.';
    }

    private function formatServicePricesContext(): string
    {
        $rows = ServicePrice::query()
            ->where('is_active', true)
            ->orderBy('service_type')
            ->orderBy('duration_days')
            ->get(['service_type', 'price', 'duration_days']);

        $typeLabels = [
            'feature_ad' => 'تمييز إعلان',
            'feature_company' => 'تمييز شركة/معلن',
            'add_banner' => 'بانر إعلاني',
            'vacant_marketing' => 'باقة تسويق الوحدة الفاضية',
        ];

        $lines = [];
        $hasVacantMarketing = false;

        foreach ($rows as $row) {
            if ($row->service_type === 'vacant_marketing') {
                $hasVacantMarketing = true;
            }
            $label = $typeLabels[$row->service_type] ?? $row->service_type;
            $days = (int) $row->duration_days > 0 ? "{$row->duration_days} يوم" : 'دائم';
            $price = number_format((float) $row->price, 0);
            $lines[] = "- {$label} ({$days}): {$price} ج.م";
        }

        if (! $hasVacantMarketing) {
            $catalog = app(MarketingOrderService::class)->catalog();
            foreach ($catalog['packages'] ?? [] as $pkg) {
                $name = (string) ($pkg['name'] ?? '');
                if ($name === '') {
                    continue;
                }
                $days = (int) ($pkg['featured_days'] ?? 0);
                $priceLabel = ($pkg['pricing_model'] ?? 'upfront') === 'success_fee'
                    ? '0 ج.م مقدماً (رسوم نجاح '.(int) ($pkg['success_fee_pct'] ?? 50).'% من أول شهر عند التعاقد)'
                    : number_format((float) ($pkg['upfront_amount'] ?? 0), 0).' ج.م';
                $lines[] = "- باقات تسويق الوحدة الفاضية — {$name} ({$days} يوم): {$priceLabel}";
            }
        }

        if ($lines === []) {
            return '- يمكنك مراجعة الأسعار الحالية مباشرة من تبويب «خدمات التمييز» في لوحة المعلن.';
        }

        return implode("\n", $lines);
    }

    private function isOffTopicMessage(string $message): bool
    {
        $normalized = $this->normalizeArabicText($message);
        $offTopicTerms = [
            'python', 'بايثون', 'javascript', 'جافاسكريبت', 'pandas', 'csv', 'كود برمج', 'اكتبلي كود', 'اكتب لي كود', 'برمجه',
            'نكته', 'قولي نكت', 'احكيلي نكت', 'سياسه', 'السياسي', 'السياسه', 'انتخابات', 'رئيس', 'حرب', 'كوره', 'مباراه', 'الطقس',
        ];

        foreach ($offTopicTerms as $term) {
            if (str_contains($normalized, $term)) {
                return true;
            }
        }

        return false;
    }

    private function isPlatformInfoQuestion(string $message): bool
    {
        $normalized = $this->normalizeArabicText($message);

        $rentalSignals = [
            'شقه', 'شقق', 'فيلا', 'فيلات', 'شاليه', 'دوبلكس', 'استوديو', 'غرفه', 'غرف', 'سرير', 'مكتب', 'محل',
            'سكن', 'ارخص', 'اغلي', 'تحليل السوق', 'احلل السوق', 'متوسط السوق', 'اسعار السوق', 'ايجار في', 'للايجار في',
        ];

        foreach ($rentalSignals as $signal) {
            if (str_contains($normalized, $signal)) {
                return false;
            }
        }

        $infoSignals = [
            'استرجاع', 'استرداد', 'سياسه', 'شروط', 'الشروط', 'نشر الاعلان', 'الاحكام', 'الخصوصيه', 'تمييز', 'باقه', 'باقات',
            'بانر', 'اشتراك', 'ترقيه', 'تسويق الوحده', 'رقم الدعم', 'الدعم الفني', 'مواعيد العمل', 'خدمه العملاء',
            'شكوي', 'اتواصل', 'مميزات المنصه', 'ازاي اضيف', 'ازاي انشر', 'طريقه النشر', 'طريقه الدفع', 'تطبيق',
        ];

        foreach ($infoSignals as $signal) {
            if (str_contains($normalized, $signal)) {
                return true;
            }
        }

        return false;
    }

    private function detectPriceSortPreference(string $message): ?string
    {
        $normalized = $this->normalizeArabicText($message);

        foreach (['ارخص', 'اقل سعر', 'الارخص'] as $term) {
            if (str_contains($normalized, $term)) {
                return 'price_asc';
            }
        }

        foreach (['اغلي', 'اعلي سعر', 'الاغلي'] as $term) {
            if (str_contains($normalized, $term)) {
                return 'price_desc';
            }
        }

        return null;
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
        bool $hasConstraints = false,
        bool $isOffTopic = false,
        bool $isPlatformInfo = false
    ): string {
        if ($isOffTopic) {
            return 'أنا مساعد متخصص في العقارات والإيجارات ومنصة إيجاركو فقط. يمكنك سؤالي عن الوحدات المتاحة أو أسعار السوق أو خدمات المنصة.';
        }

        if ($isPlatformInfo) {
            return "إليك تفاصيل خدمات وأسعار منصة إيجاركو المتاحة حالياً:\n"
                .$this->formatServicePricesContext()
                ."\nوللاستفسار عن الاسترجاع أو التواصل مع الدعم الفني يمكنك زيارة صفحة /contact.";
        }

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
                $unitLabel = $this->formatPriceUnitLabel($firstAd->price_unit ?? null);

                return "لم نجد وحدات مطابقة لكل شروطك بدقة حالياً (من إجمالي {$totalAds} وحدة نشطة بالسوق). إليك أقرب {$count} بدائل متاحة حالياً، ومنها \"{$firstAd->title}\" بسعر {$samplePrice} {$unitLabel} في {$firstAd->city_name} - {$firstAd->area_name}.";
            }

            return "لم نجد وحدات مطابقة لكل شروطك بدقة حالياً ضمن {$totalAds} وحدة نشطة. جرّب توسيع الميزانية أو تعديل المحافظة.";
        }

        if ($count > 0 && $firstAd) {
            $samplePrice = number_format((float) ($firstAd->price ?? 0), 0);
            $unitLabel = $this->formatPriceUnitLabel($firstAd->price_unit ?? null);
            $offersLabel = $this->formatArabicOffersPhrase($count);

            return "وجدنا لك {$offersLabel} حالياً (من إجمالي {$totalAds} وحدة نشطة بالسوق، بمتوسط سعر {$avgPrice} ج.م شهرياً). أقرب خيار هو \"{$firstAd->title}\" بسعر {$samplePrice} {$unitLabel} في {$firstAd->city_name} - {$firstAd->area_name}.";
        }

        return "يوجد حالياً {$totalAds} وحدة نشطة في السوق بأسعار تبدأ من {$minPrice} ج.م. جرّب تعديل كلمات البحث أو تصفح صفحة البحث الشامل.";
    }

    /**
     * Build a real data-backed Arabic performance answer tailored to the vendor's question.
     *
     * @param  array<string, mixed>  $stats
     */
    private function buildVendorAnalyticsFallback(array $stats, string $message = '', ?int $userId = null): string
    {
        $totalAds = (int) ($stats['total_ads'] ?? 0);
        $activeAds = (int) ($stats['active_ads'] ?? 0);
        $pendingAds = (int) ($stats['pending_ads'] ?? 0);
        $expiredAds = (int) ($stats['expired_ads'] ?? 0);
        $unfeaturedCount = (int) ($stats['unfeatured_active_count'] ?? 0);
        $staleAvailCount = (int) ($stats['stale_availability_count'] ?? 0);
        $lowImageCount = (int) ($stats['low_image_ads_count'] ?? 0);
        $totalViews = (int) ($stats['total_views'] ?? 0);
        $totalContacts = (int) ($stats['total_contacts'] ?? 0);

        if ($totalAds === 0) {
            return "لا توجد إعلانات مسجلة في حسابك حتى الآن.\nابدأ بنشر أول إعلان مع 5 صور واضحة وسعر تنافسي ليظهر في نتائج البحث فوراً.";
        }

        $conversionRate = $totalViews > 0 ? round(($totalContacts / $totalViews) * 100, 1) : 0.0;
        $normalized = $this->normalizeArabicText($message);
        $topAd = $stats['top_performing_ads'][0] ?? null;
        $lowestAd = $stats['lowest_performing_ads'][0] ?? null;

        $wantsPricing = str_contains($normalized, 'سعر') || str_contains($normalized, 'اسعار')
            || str_contains($normalized, 'تسعير') || str_contains($normalized, 'مقارن')
            || str_contains($normalized, 'السوق') || str_contains($normalized, 'متوسط')
            || str_contains($normalized, 'غالي') || str_contains($normalized, 'رخيص');

        if ($wantsPricing && $userId !== null) {
            return $this->buildVendorPricingComparisonReply($userId, $totalAds, $activeAds);
        }

        $wantsViews = str_contains($normalized, 'مشاهد') || str_contains($normalized, 'ظهور')
            || str_contains($normalized, 'زيار') || str_contains($normalized, 'انتشار')
            || str_contains($normalized, 'زود') || str_contains($normalized, 'زياد')
            || str_contains($normalized, 'تحسين');

        $wantsConversion = str_contains($normalized, 'تواصل') || str_contains($normalized, 'تحويل')
            || str_contains($normalized, 'عملاء') || str_contains($normalized, 'مكالم')
            || str_contains($normalized, 'واتساب') || str_contains($normalized, 'استفسار')
            || str_contains($normalized, 'رسايل') || str_contains($normalized, 'رسائل');

        $wantsWeakest = str_contains($normalized, 'اضعف') || str_contains($normalized, 'اقل')
            || str_contains($normalized, 'اسوا') || str_contains($normalized, 'ضعيف');

        $wantsTop = str_contains($normalized, 'افضل') || str_contains($normalized, 'اعلي')
            || str_contains($normalized, 'احسن') || str_contains($normalized, 'انجح');

        $wantsStatus = str_contains($normalized, 'معلق') || str_contains($normalized, 'مراجع')
            || str_contains($normalized, 'منتهي') || str_contains($normalized, 'حاله')
            || str_contains($normalized, 'متي') || str_contains($normalized, 'امتي')
            || str_contains($normalized, 'يظهر') || str_contains($normalized, 'هيظهر')
            || str_contains($normalized, 'قبول') || str_contains($normalized, 'موافق')
            || str_contains($normalized, 'رفض') || str_contains($normalized, 'تفعيل')
            || str_contains($normalized, 'نشر');

        $wantsAdCount = str_contains($normalized, 'كام') || str_contains($normalized, 'كم')
            || str_contains($normalized, 'عدد') || str_contains($normalized, 'اجمالي')
            || str_contains($normalized, 'عندي');

        $adCountSummaryLine = "- إعلاناتك الحالية: {$totalAds} إعلان ({$activeAds} نشط، {$pendingAds} قيد المراجعة، {$expiredAds} منتهي).";

        if ($wantsWeakest) {
            if (! empty($stats['lowest_performing_ads'])) {
                $lines = ["أقل إعلاناتك النشطة من حيث المشاهدات حالياً ({$activeAds} إعلان نشط):"];
                foreach ($stats['lowest_performing_ads'] as $idx => $ad) {
                    $num = $idx + 1;
                    $lines[] = "{$num}. \"{$ad->title}\" — {$ad->views_count} مشاهدة، {$ad->contacts_count} تواصل.";
                }
                $lines[] = '';
                $lines[] = 'كيف ترفعها فوراً:';
                $lines[] = '- أضف صوراً أكثر وضوحاً (5 صور على الأقل) واكتب تفاصيل المزايا والسعر بوضوح في أول سطر من العنوان.';
                if ($unfeaturedCount > 0) {
                    $lines[] = "- لديك {$unfeaturedCount} إعلان نشط غير مميز؛ تمييز أهم إعلان يرفعه لأول نتائج السوق والرئيسية.";
                }

                return implode("\n", $lines);
            }

            $fallbackLines = ['لا توجد إعلانات نشطة كافية لتحديد الأضعف أداءً حتى الآن.'];
            if ($pendingAds > 0) {
                $fallbackLines[] = "- لديك حالياً {$pendingAds} إعلان قيد المراجعة؛ فور قبوله من الإدارة سيبدأ تسجيل المشاهدات والتواصل.";
            } else {
                $fallbackLines[] = '- انشر إعلانك الأول مع 5 صور واضحة وسعر تنافسي ليبدأ التحليل الفعلي.';
            }

            return implode("\n", $fallbackLines);
        }

        if ($wantsTop && ! empty($stats['top_performing_ads'])) {
            $lines = ['أفضل إعلاناتك أداءً حتى الآن:'];
            foreach ($stats['top_performing_ads'] as $idx => $ad) {
                $num = $idx + 1;
                $adConv = $ad->views_count > 0 ? round(($ad->contacts_count / $ad->views_count) * 100, 1) : 0.0;
                $lines[] = "{$num}. \"{$ad->title}\" — {$ad->views_count} مشاهدة، {$ad->contacts_count} تواصل (تحويل {$adConv}%).";
            }
            $lines[] = '- النصيحة: استخدم نفس صياغة العنوان وجودة الصور في باقي إعلاناتك وأكّد التوفر أسبوعياً للحفاظ على الصدارة.';

            return implode("\n", $lines);
        }

        if ($wantsStatus) {
            $lines = [
                'حالة إعلاناتك وموعد ظهورها في الموقع:',
                "- نشط وظاهر في السوق: {$activeAds} إعلان.",
                "- قيد المراجعة من الإدارة: {$pendingAds} إعلان.",
                "- منتهي الصلاحية: {$expiredAds} إعلان.",
            ];

            if ($pendingAds > 0) {
                $lines[] = '- متى يظهر الإعلان؟ تتم مراجعة الإعلانات الجديدة والمعدلة من فريق الإدارة عادةً خلال دقائق إلى بضع ساعات، ويظهر فوراً في السوق بمجرد القبول مع إشعار في حسابك.';
            } elseif ($expiredAds > 0) {
                $lines[] = '- الخطوة التالية: جدّد الإعلانات المنتهية من تبويب "إعلاناتي" بزر "تجديد الإعلان" لاسترجاع ظهورها.';
            } else {
                $lines[] = '- كل إعلاناتك النشطة ظاهرة في السوق حالياً؛ داوم على زر "تأكيد التوفر" أسبوعياً للحفاظ على ترتيبها.';
            }

            return implode("\n", $lines);
        }

        if ($wantsConversion) {
            $breakdown = $stats['contacts_breakdown'] ?? [];
            $wa = (int) ($breakdown['whatsapp'] ?? 0);
            $phone = (int) ($breakdown['phone'] ?? 0);
            $inquiry = (int) ($breakdown['inquiry'] ?? 0);

            $lines = [
                "تحليل تحويل المشاهدات إلى تواصل (الحالي: {$totalContacts} تواصل من {$totalViews} مشاهدة = {$conversionRate}%):",
            ];
            if ($wantsAdCount) {
                $lines[] = $adCountSummaryLine;
            }
            $lines[] = "- توزيع التواصل: واتساب ({$wa}) | كشف رقم الهاتف ({$phone}) | استفسار داخلي ({$inquiry}).";
            $lines[] = '- خطوات رفع التواصل:';
            $lines[] = '1. أضف صورة رئيسية حقيقية ومشرقة للوحدة ووضح السعر وموعد التوفر والتشطيب بدقة.';
            $lines[] = '2. فعّل الرد السريع على الواتساب وأضف رابط جولة افتراضية 360° إن توفر لزيادة ثقة المستأجر الجاد.';
            $lines[] = '3. راجع طلبات "المستأجرون المطابقون" وأرسل دعوات معاينة مباشرة بدلاً من انتظار التواصل فقط.';

            return implode("\n", $lines);
        }

        if ($wantsViews) {
            $avgViews = $activeAds > 0 ? round($totalViews / $activeAds) : 0;
            $lines = [
                "خطة تحسين وزيادة مشاهدات إعلاناتك (الإجمالي الحالي: {$totalViews} مشاهدة بمتوسط {$avgViews} مشاهدة للإعلان):",
            ];
            if ($wantsAdCount) {
                $lines[] = $adCountSummaryLine;
            }
            if ($lowestAd) {
                $lines[] = "- إعلان يحتاج دفعة فورية: \"{$lowestAd->title}\" ({$lowestAd->views_count} مشاهدة فقط).";
            }
            if ($topAd) {
                $lines[] = "- إعلانك الأقوى للمقارنة: \"{$topAd->title}\" ({$topAd->views_count} مشاهدة).";
            }
            $lines[] = 'خطوات التنفيذ الموصى بها حسب حسابك:';
            if ($lowImageCount > 0) {
                $lines[] = "1. لديك {$lowImageCount} إعلان نشط بأقل من 5 صور: أكمل ألبوم الصور واجعل الصورة الأولى للغرفة الرئيسية بإضاءة نهارية واضحة.";
            } else {
                $lines[] = '1. حدّث عناوين الإعلانات الأقل مشاهدة لتشمل اسم المنطقة وعدد الغرف والسعر أو أبرز ميزة.';
            }
            if ($staleAvailCount > 0) {
                $lines[] = "2. لديك {$staleAvailCount} إعلان لم يُؤكد توفره مؤخراً: اضغط \"تأكيد التوفر\" في تبويب \"إعلاناتي\" لرفعه كإعلان محدّث في البحث.";
            } else {
                $lines[] = '2. استمر في تأكيد التوفر أسبوعياً وأضف جولة 360° لرفع ظهور إعلاناتك في الفلاتر الذكية.';
            }
            if ($unfeaturedCount > 0) {
                $lines[] = "3. لديك {$unfeaturedCount} إعلان غير مميز: تمييز أقوى إعلان من تبويب \"خدمات التمييز\" يضعه في الصفحة الرئيسية وأعلى نتائج السوق.";
            } elseif ($expiredAds > 0) {
                $lines[] = "3. لديك {$expiredAds} إعلان منتهي: جدّده فوراً لاسترجاع زياراته.";
            } else {
                $lines[] = '3. شارك رابط الوحدة الاحترافي من "أدوات المشاركة" في جروبات العقارات المستهدفة لقياس وجلب مشاهدات مباشرة.';
            }

            return implode("\n", $lines);
        }

        $lines = [
            'ملخص أداء إعلاناتك الفعلي:',
            "- الإعلانات: {$totalAds} إجمالي ({$activeAds} نشط، {$pendingAds} قيد المراجعة، {$expiredAds} منتهي).",
            "- التفاعل: {$totalViews} مشاهدة و{$totalContacts} طلب تواصل (نسبة التحويل {$conversionRate}%).",
        ];

        if ($topAd) {
            $lines[] = "- أعلى إعلان أداءً: \"{$topAd->title}\" ({$topAd->views_count} مشاهدة، {$topAd->contacts_count} تواصل).";
        }
        if ($lowestAd && $lowestAd->id !== ($topAd->id ?? null)) {
            $lines[] = "- أقل إعلان مشاهدة: \"{$lowestAd->title}\" ({$lowestAd->views_count} مشاهدة).";
        }

        $recommendations = [];
        if ($expiredAds > 0) {
            $recommendations[] = "جدد {$expiredAds} إعلان منتهي من لوحة المعلن لاستعادة الظهور.";
        }
        if ($staleAvailCount > 0) {
            $recommendations[] = "أكّد توفر {$staleAvailCount} إعلان ليبقى في صدارة نتائج البحث.";
        }
        if ($totalViews > 20 && $conversionRate < 3.0) {
            $recommendations[] = 'نسبة التواصل أقل من 3%؛ حسّن العنوان والسعر وأضف تفاصيل المزايا لتشجيع المستأجرين على الاتصال.';
        }
        if ($pendingAds > 0) {
            $recommendations[] = "لديك {$pendingAds} إعلان بانتظار المراجعة وتفعيل الظهور.";
        }
        if (empty($recommendations)) {
            if ($totalViews === 0 && $activeAds > 0) {
                $recommendations[] = 'إعلاناتك لم تسجل مشاهدات بعد (0 مشاهدة). تأكد من وضوح الصور الأولى والعنوان، وأكّد التوفر، وشارك رابط الوحدة من "أدوات المشاركة" لجذب أولى الزيارات.';
            } elseif ($totalViews < 15 && $activeAds > 0) {
                $recommendations[] = "التفاعل في بدايته ({$totalViews} مشاهدة)؛ استمر في تأكيد التوفر أسبوعياً وأضف جولة 360° وتفاصيل المنطقة لرفع الظهور في البحث.";
            } else {
                $recommendations[] = 'أداؤك متوازن؛ حافظ على تأكيد توفر الوحدات أسبوعياً والرد السريع على الاستفسارات لرفع ترتيبك.';
            }
        }

        $lines[] = 'التوصية: '.implode(' ', $recommendations);

        return implode("\n", $lines);
    }

    private function buildVendorPricingComparisonReply(int $userId, int $totalAds, int $activeAds): string
    {
        $insights = $this->chatRepository->getVendorPricingInsights($userId);
        $vendorAds = $insights['vendor_ads'];

        if ($vendorAds->isEmpty()) {
            return 'لا توجد إعلانات مسجلة حالياً في حسابك لمقارنة أسعارها بالسوق.';
        }

        $areaBenchmarks = $insights['area_benchmarks'];
        $cityBenchmarks = $insights['city_benchmarks'];
        $lines = ["مقارنة أسعار وحداتك بمتوسط السوق الحقيقي ({$totalAds} إعلان، {$activeAds} نشط):"];

        foreach ($vendorAds as $idx => $ad) {
            $num = $idx + 1;
            $rawPrice = number_format((float) $ad->price, 0);
            $unitLabel = $this->formatPriceUnitLabel($ad->price_unit ?? null);
            $monthlyEquivalent = $this->normalizePriceMonthly((float) $ad->price, $ad->price_unit ?? null);

            $scopeLabel = $ad->area_name ?: ($ad->city_name ?: 'السوق العام');
            $benchmark = $ad->area_id ? ($areaBenchmarks[$ad->area_id] ?? null) : null;

            if (($benchmark?->total ?? 0) < 2 && $ad->city_id) {
                $scopeLabel = $ad->city_name ?: $scopeLabel;
                $benchmark = $cityBenchmarks[$ad->city_id] ?? $benchmark;
            }

            $marketAvg = (float) ($benchmark?->avg_price ?? 0);
            $marketCount = (int) ($benchmark?->total ?? 0);

            if ($marketAvg > 0 && $marketCount > 0) {
                $diffPct = round((($monthlyEquivalent - $marketAvg) / $marketAvg) * 100);
                $formattedAvg = number_format($marketAvg, 0);
                $comparison = match (true) {
                    $diffPct > 10 => "أعلى من متوسط {$scopeLabel} ({$formattedAvg} ج.م / شهر) بنسبة {$diffPct}%",
                    $diffPct < -10 => "أقل من متوسط {$scopeLabel} ({$formattedAvg} ج.م / شهر) بنسبة ".abs($diffPct).'%',
                    default => "قريب جداً من متوسط {$scopeLabel} ({$formattedAvg} ج.م / شهر)",
                };
                $lines[] = "{$num}. \"{$ad->title}\" ({$rawPrice} {$unitLabel}) — {$comparison} (بناءً على {$marketCount} إعلان نشط).";
            } else {
                $lines[] = "{$num}. \"{$ad->title}\" ({$rawPrice} {$unitLabel}) — لا توجد وحدات كافية للمقارنة في {$scopeLabel} حالياً.";
            }
        }

        $lines[] = 'التوصية: حافظ على تسعير قريب من متوسط المنطقة مع صور نهارية واضحة، أو أضف ميزة مجانية (مثل شمول المرافق أو مرونة العقد) إذا كان سعرك أعلى من المتوسط.';

        return implode("\n", $lines);
    }

    private function formatPriceUnitLabel(?string $priceUnit): string
    {
        return match ($priceUnit) {
            'daily' => 'ج.م / يوم',
            'weekly' => 'ج.م / أسبوع',
            'yearly' => 'ج.م / سنة',
            default => 'ج.م / شهر',
        };
    }

    private function normalizePriceMonthly(float $price, ?string $priceUnit): float
    {
        return match ($priceUnit) {
            'daily' => $price * 30.0,
            'weekly' => $price * 4.0,
            'yearly' => $price / 12.0,
            default => $price,
        };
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
            $unitLabel = $this->formatPriceUnitLabel($ad->price_unit ?? null);
            $formattedPrice = number_format((float) ($ad->price ?? 0), 0);
            $monthlyNote = '';
            if (($ad->price_unit ?? 'monthly') !== 'monthly') {
                $monthlyEq = number_format($this->normalizePriceMonthly((float) ($ad->price ?? 0), $ad->price_unit ?? null), 0);
                $monthlyNote = " (يعادل {$monthlyEq} ج.م / شهر)";
            }

            $text .= "{$num}. [إعلان #{$ad->id}] العنوان: {$ad->title} | السعر: {$formattedPrice} {$unitLabel}{$monthlyNote} | الموقع: {$ad->city_name} - {$ad->area_name} | القسم: {$ad->category_name} ({$ad->marketplace_name})\n";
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

        $lowestAdsText = '';
        if (! empty($stats['lowest_performing_ads'])) {
            foreach ($stats['lowest_performing_ads'] as $ad) {
                $imagesCount = (int) ($ad->images_count ?? 0);
                $lowestAdsText .= "- إعلان (#{$ad->id}) '{$ad->title}': {$ad->views_count} مشاهدة، {$ad->contacts_count} تواصل، {$imagesCount} صور (مميز: "
                    .($ad->is_featured ? 'نعم' : 'لا').")\n";
            }
        } else {
            $lowestAdsText = "لا توجد بيانات إضافية.\n";
        }

        $unfeaturedCount = (int) ($stats['unfeatured_active_count'] ?? 0);
        $staleAvailabilityCount = (int) ($stats['stale_availability_count'] ?? 0);
        $lowImageAdsCount = (int) ($stats['low_image_ads_count'] ?? 0);

        return "إجمالي الإعلانات: {$stats['total_ads']}\n"
            ."الإعلانات النشطة: {$stats['active_ads']}\n"
            ."الإعلانات المعلقة للمراجعة: {$stats['pending_ads']}\n"
            ."الإعلانات المنتهية: {$stats['expired_ads']}\n"
            ."الإعلانات النشطة غير المميزة: {$unfeaturedCount}\n"
            ."إعلانات تحتاج تأكيد التوافر: {$staleAvailabilityCount}\n"
            ."إعلانات أقل من 5 صور: {$lowImageAdsCount}\n"
            ."إجمالي المشاهدات: {$stats['total_views']}\n"
            ."إجمالي طلبات التواصل: {$stats['total_contacts']}\n\n"
            ."قنوات التواصل الأكثر استخداماً:\n".$breakdownText."\n"
            ."أفضل الإعلانات أداءً:\n".$topAdsText."\n"
            ."أضعف الإعلانات أداءً:\n".$lowestAdsText;
    }

    private function extractKeywords(string $message): array
    {
        $stopWords = [
            'عايز', 'اريد', 'ابحث', 'عن', 'في', 'من', 'الي', 'مع', 'علي', 'هل', 'يوجد', 'لو',
            'سمحت', 'كام', 'بكام', 'ممكن', 'تحليل', 'احلل', 'حلل', 'ليا', 'لي', 'للمستخدم',
            'السوق', 'سوق', 'اعلانات', 'الاعلانات', 'اداء',
            'ايه', 'اي', 'ما', 'هو', 'هي', 'هم', 'فين', 'وين', 'ازاي', 'كيف', 'ليه', 'امتي', 'متي', 'مين',
            'ارخص', 'الارخص', 'اغلي', 'الاغلي', 'اقل', 'اعلي', 'وحده', 'عندكم', 'حاجه', 'موجود', 'موجوده', 'متاح', 'متاحه', 'سعر', 'السعر', 'عرض', 'عروض',
        ];

        $stripped = preg_replace('/[ًٌٍَُِّْ]/u', '', mb_strtolower($message, 'UTF-8')) ?? $message;
        $stripped = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]/u', ' ', $stripped) ?? $stripped;

        $tokens = [];
        foreach (array_filter(explode(' ', $stripped)) as $rawWord) {
            $normalizedWord = $this->normalizeArabicText($rawWord);
            if (mb_strlen($normalizedWord) < 2 || in_array($normalizedWord, $stopWords, true)) {
                continue;
            }

            // Include original, ه-normalized, and ة-restored forms so SQL LIKE matches both spellings
            $tokens[] = $rawWord;
            if ($normalizedWord !== $rawWord) {
                $tokens[] = $normalizedWord;
            }
            if (str_ends_with($normalizedWord, 'ه')) {
                $tokens[] = mb_substr($normalizedWord, 0, -1, 'UTF-8').'ة';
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

    private function formatArabicOffersPhrase(int $count): string
    {
        if ($count === 1) {
            return 'عرضاً واحداً متاحاً';
        }
        if ($count === 2) {
            return 'عرضين متاحين';
        }
        if ($count >= 3 && $count <= 10) {
            return "{$count} عروض متاحة";
        }

        return "{$count} عرضاً متاحاً";
    }
}
