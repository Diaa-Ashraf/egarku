<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $siteName = config('app.name', 'إيجاركو');
        $locationText = trim(($ad->area?->city?->name ?? '') . ' - ' . ($ad->area?->name ?? ''), ' -');
        $priceFormatted = number_format((float) $ad->price) . ' ج.م';
        $priceUnitLabel = match ($ad->price_unit) {
            'daily' => 'يومياً',
            'weekly' => 'أسبوعياً',
            'yearly' => 'سنوياً',
            default => 'شهرياً',
        };
        $ogTitle = $ad->title . ' — ' . $priceFormatted . ' ' . $priceUnitLabel;
        $ogDesc = \Illuminate\Support\Str::limit(strip_tags((string) $ad->description), 160);
        $mainImage = $ad->images->firstWhere('is_main', true) ?? $ad->images->first();
        $ogImage = $mainImage?->url ? url($mainImage->url) : asset('favicon.ico');
        $waClean = $owner_contact['whatsapp'] ? preg_replace('/\D+/', '', $owner_contact['whatsapp']) : null;
        if ($waClean && str_starts_with($waClean, '01') && strlen($waClean) === 11) {
            $waClean = '2' . $waClean;
        }
        $waMessage = "مرحباً، أستفسر عن إعلان \"{$ad->title}\" عبر منصة إيجاركو:\n{$share_url}";
        $waHref = $waClean ? 'https://wa.me/' . $waClean . '?text=' . rawurlencode($waMessage) : null;
    @endphp
    <title>{{ $ogTitle }} | {{ $siteName }}</title>
    <meta name="description" content="{{ $ogDesc }}">

    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:url" content="{{ $share_url }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #19326A;
            --brand-primary-dark: #122550;
            --brand-primary-soft: #EEF2FA;
            --brand-accent: #E68A2E;
            --surface-page: #F8F9FC;
            --surface-card: #ffffff;
            --surface-muted: #F8F9FC;
            --border-subtle: #E5E7EB;
            --text-primary: #18181B;
            --text-secondary: #52525B;
            --status-available-bg: #dcfce7;
            --status-available-text: #166534;
            --status-reserved-bg: #fef3c7;
            --status-reserved-text: #92400e;
            --status-rented-bg: #fee2e2;
            --status-rented-text: #991b1b;
            --radius-lg: 16px;
            --radius-md: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Cairo', system-ui, -apple-system, sans-serif;
            background-color: var(--surface-page);
            color: var(--text-primary);
            line-height: 1.7;
            -webkit-font-smoothing: antialiased;
        }

        button {
            font-family: inherit;
            cursor: pointer;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 2px solid var(--brand-primary);
            outline-offset: 2px;
        }

        .container {
            width: 100%;
            max-width: 1080px;
            margin-inline: auto;
            padding-inline: 1rem;
            padding-block: 1.5rem 3rem;
        }

        .topbar {
            background-color: var(--surface-card);
            border-bottom: 1px solid var(--border-subtle);
            padding-block: 0.9rem;
        }

        .topbar-inner {
            max-width: 1080px;
            margin-inline: auto;
            padding-inline: 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem 1rem;
        }

        .brand {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--brand-primary);
            text-decoration: none;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.875rem;
            font-weight: 700;
        }

        .status-available {
            background-color: var(--status-available-bg);
            color: var(--status-available-text);
        }

        .status-reserved {
            background-color: var(--status-reserved-bg);
            color: var(--status-reserved-text);
        }

        .status-rented {
            background-color: var(--status-rented-bg);
            color: var(--status-rented-text);
        }

        .grid-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            margin-block-start: 1.25rem;
        }

        @media (min-width: 900px) {
            .grid-layout {
                grid-template-columns: 1.5fr 1fr;
                align-items: start;
            }
        }

        .card {
            min-width: 0;
            background-color: var(--surface-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 1.25rem;
            animation: cardEnter 280ms ease-out both;
        }

        @keyframes cardEnter {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .card {
                animation: none;
            }
            .btn,
            .gallery-thumb-btn {
                transition: none;
            }
        }

        .gallery-main {
            width: 100%;
            aspect-ratio: 16 / 10;
            object-fit: cover;
            border-radius: var(--radius-md);
            background-color: var(--surface-muted);
            display: block;
        }

        .gallery-thumbs {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(72px, 1fr));
            gap: 0.5rem;
            margin-block-start: 0.75rem;
        }

        .gallery-thumb-btn {
            display: block;
            width: 100%;
            min-height: 44px;
            padding: 0;
            background: transparent;
            border-radius: 8px;
            border: 2px solid var(--border-subtle);
            overflow: hidden;
            transition: border-color 150ms ease, transform 150ms ease;
        }

        .gallery-thumb-btn:hover,
        .gallery-thumb-btn.active {
            border-color: var(--brand-primary);
        }

        .gallery-thumb {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            display: block;
        }

        .unit-title {
            font-size: clamp(1.3rem, 2.4vw, 1.8rem);
            font-weight: 800;
            margin-block: 1rem 0.4rem;
            overflow-wrap: anywhere;
        }

        .unit-meta {
            color: var(--text-secondary);
            font-size: 0.95rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem 1.25rem;
        }

        .badges-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-block: 0.9rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            background-color: var(--brand-primary-soft);
            color: var(--brand-primary-dark);
        }

        .specs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-block: 1.25rem;
        }

        @media (min-width: 600px) {
            .specs-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .spec-box {
            background-color: var(--surface-muted);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 0.75rem;
        }

        .spec-label {
            font-size: 0.78rem;
            color: var(--text-secondary);
            display: block;
        }

        .spec-value {
            font-size: 0.95rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .unit-meta {
            font-variant-numeric: tabular-nums;
        }

        .price-banner {
            background-color: var(--surface-muted);
            border: 1px solid var(--border-subtle);
            border-inline-start: 4px solid var(--brand-accent);
            border-radius: var(--radius-md);
            padding: 1rem;
            margin-block-end: 1rem;
        }

        .unit-desc {
            color: var(--text-secondary);
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .price-amount {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--brand-primary-dark);
            font-variant-numeric: tabular-nums;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
            transition: transform 150ms ease, background-color 150ms ease;
            margin-block-start: 0.65rem;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background-color: var(--brand-primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: var(--brand-primary-dark);
        }

        .btn-outline {
            background-color: var(--surface-card);
            color: var(--text-primary);
            border: 1px solid var(--border-subtle);
        }

        .unavailable-notice {
            background-color: var(--status-reserved-bg);
            color: var(--status-reserved-text);
            border-radius: var(--radius-md);
            padding: 0.9rem 1rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .other-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            margin-block-start: 1rem;
        }

        @media (min-width: 640px) {
            .other-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 960px) {
            .other-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        .other-card {
            min-width: 0;
            overflow-wrap: anywhere;
            background-color: var(--surface-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .other-img {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            background-color: var(--surface-muted);
        }

        .other-body {
            padding: 0.75rem;
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ url('/') }}" class="brand">{{ $siteName }}</a>
            <span class="status-pill status-{{ $availability['status'] }}">
                {{ $availability['label'] }}
            </span>
        </div>
    </header>

    <main class="container">
        <div class="grid-layout">
            <section class="card">
                @if($mainImage)
                    <img id="main-gallery-img" src="{{ $mainImage->url }}" alt="{{ $ad->title }}" class="gallery-main" decoding="async" fetchpriority="high" onerror="this.style.display='none'">
                @endif

                @if($ad->images->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach($ad->images->take(6) as $img)
                            @php($isMainThumb = $mainImage && $img->id === $mainImage->id)
                            <button
                                type="button"
                                class="gallery-thumb-btn {{ $isMainThumb ? 'active' : '' }}"
                                aria-label="عرض صورة {{ $loop->iteration }}"
                                aria-pressed="{{ $isMainThumb ? 'true' : 'false' }}"
                                data-src="{{ $img->url }}"
                                onclick="switchGalleryImage(this)"
                            >
                                <img src="{{ $img->url }}" alt="{{ $ad->title }}" class="gallery-thumb" loading="lazy" decoding="async" onerror="this.closest('button').style.display='none'">
                            </button>
                        @endforeach
                    </div>
                @endif

                <h1 class="unit-title">{{ $ad->title }}</h1>

                <div class="unit-meta">
                    @if($locationText !== '')
                        <span>الموقع: {{ $locationText }}</span>
                    @endif
                    @if($ad->category)
                        <span>القسم: {{ $ad->category->name }}</span>
                    @endif
                    <span>المشاهدات: {{ number_format((int) $ad->views_count) }}</span>
                </div>

                <div class="badges-row">
                    @if($owner_contact['is_direct_owner_verified'])
                        <span class="badge">مالك وليس وسيط</span>
                    @endif
                    @if($owner_contact['is_verified'])
                        <span class="badge">حساب موثّق</span>
                    @endif
                    @if($ad->is_furnished)
                        <span class="badge">مفروشة</span>
                    @endif
                    @if($ad->has_parking)
                        <span class="badge">موقف سيارة</span>
                    @endif
                    @if($ad->pets_allowed)
                        <span class="badge">الحيوانات مسموحة</span>
                    @endif
                </div>

                <div class="specs-grid">
                    @if($ad->bedrooms_count !== null)
                        <div class="spec-box">
                            <span class="spec-label">عدد الغرف</span>
                            <span class="spec-value">{{ $ad->bedrooms_count }} غرف</span>
                        </div>
                    @endif
                    @if($ad->bathrooms_count !== null)
                        <div class="spec-box">
                            <span class="spec-label">عدد الحمامات</span>
                            <span class="spec-value">{{ $ad->bathrooms_count }}</span>
                        </div>
                    @endif
                    @if($ad->area_sqm !== null)
                        <div class="spec-box">
                            <span class="spec-label">المساحة</span>
                            <span class="spec-value">{{ $ad->area_sqm }} م2</span>
                        </div>
                    @endif
                    @if($ad->available_from)
                        <div class="spec-box">
                            <span class="spec-label">متاحة من</span>
                            <span class="spec-value">{{ $ad->available_from->format('Y/m/d') }}</span>
                        </div>
                    @endif
                    @if($ad->min_rental_months)
                        <div class="spec-box">
                            <span class="spec-label">أقل مدة إيجار</span>
                            <span class="spec-value">{{ $ad->min_rental_months }} شهور</span>
                        </div>
                    @endif
                </div>

                <div>
                    <h2 style="font-size: 1.05rem; font-weight: 700; margin-block-end: 0.4rem;">تفاصيل الوحدة</h2>
                    <p class="unit-desc">{{ $ad->description }}</p>
                </div>
            </section>

            <aside class="card">
                <div class="price-banner">
                    <span class="spec-label">السعر</span>
                    <div class="price-amount">{{ $priceFormatted }}</div>
                    <span class="spec-label">{{ $priceUnitLabel }}</span>
                </div>

                <div style="margin-block-end: 1rem;">
                    <span class="spec-label">المعلن</span>
                    <div style="font-weight: 700; font-size: 1.05rem;">{{ $owner_contact['display_name'] }}</div>
                </div>

                @if($availability['is_available'])
                    @if($waHref)
                        <a href="{{ $waHref }}" target="_blank" rel="noopener" class="btn btn-primary" onclick="trackShareContact('whatsapp')">
                            تواصل عبر واتساب
                        </a>
                    @endif
                    @if($owner_contact['phone'])
                        <a href="tel:{{ $owner_contact['phone'] }}" class="btn btn-outline" onclick="trackShareContact('phone')">
                            اتصال هاتفي: <span dir="ltr" style="font-variant-numeric: tabular-nums; margin-inline-start: 0.35rem;">{{ $owner_contact['phone'] }}</span>
                        </a>
                    @endif
                @else
                    <div class="unavailable-notice">
                        هذه الوحدة {{ $availability['label'] }} حالياً ولا تستقبل طلبات حجز جديدة. يمكنك تصفح الوحدات الأخرى المتاحة للمالك بالأسفل.
                    </div>
                @endif

                <button type="button" id="copy-share-link-btn" class="btn btn-outline" onclick="copyShareUrl()">
                    نسخ رابط الوحدة
                </button>
                @php($shareSource = $source ?? 'direct')
                <a href="{{ url('/ads/' . $ad->id) . ($shareSource !== 'direct' ? '?src=' . urlencode($shareSource) : '') }}" class="btn btn-outline">
                    عرض الإعلان الكامل على إيجاركو
                </a>
            </aside>
        </div>

        @if($other_owner_ads->isNotEmpty())
            <section style="margin-block-start: 2rem;">
                <h2 style="font-size: 1.2rem; font-weight: 800;">وحدات أخرى متاحة للمالك</h2>
                <div class="other-grid">
                    @foreach($other_owner_ads as $other)
                        <a href="{{ $other['share_url'] }}" class="other-card">
                            @if($other['main_image'])
                                <img src="{{ $other['main_image'] }}" alt="{{ $other['title'] }}" class="other-img" loading="lazy" onerror="this.style.display='none'">
                            @endif
                            <div class="other-body">
                                <div style="font-weight: 700; font-size: 0.95rem;">{{ $other['title'] }}</div>
                                <div style="color: var(--text-secondary); font-size: 0.82rem;">{{ $other['city_name'] }} - {{ $other['area_name'] }}</div>
                                <div style="color: var(--brand-primary-dark); font-weight: 800; margin-block-start: 0.25rem; font-variant-numeric: tabular-nums;">
                                    {{ number_format($other['price']) }} ج.م
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <script>
        function trackShareContact(type) {
            try {
                var endpoint = @json(url('/api/ads/' . $ad->id . '/contact'));
                var payload = JSON.stringify({
                    type: type,
                    source: @json($source ?? 'direct'),
                });
                if (typeof fetch === 'function') {
                    fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: payload,
                        keepalive: true,
                    }).catch(function () {});
                }
            } catch (e) {
                // Ignore tracking failures so contact navigation is never blocked
            }
        }

        function switchGalleryImage(btn) {
            var mainImg = document.getElementById('main-gallery-img');
            if (!mainImg || !btn) return;
            var nextSrc = btn.getAttribute('data-src');
            if (nextSrc) {
                mainImg.src = nextSrc;
            }
            document.querySelectorAll('.gallery-thumb-btn').forEach(function (el) {
                el.classList.remove('active');
                el.setAttribute('aria-pressed', 'false');
            });
            btn.classList.add('active');
            btn.setAttribute('aria-pressed', 'true');
        }

        var copyResetTimer = null;
        function copyShareUrl() {
            var btn = document.getElementById('copy-share-link-btn');
            var url = @json($share_url);
            if (!navigator.clipboard || !navigator.clipboard.writeText) {
                if (btn) btn.textContent = 'النسخ غير مدعوم هنا';
                return;
            }
            navigator.clipboard.writeText(url).then(function () {
                if (!btn) return;
                btn.textContent = 'تم نسخ الرابط';
                clearTimeout(copyResetTimer);
                copyResetTimer = setTimeout(function () {
                    btn.textContent = 'نسخ رابط الوحدة';
                }, 2000);
            }).catch(function () {
                if (btn) btn.textContent = 'تعذر النسخ التلقائي';
            });
        }
    </script>
</body>
</html>
