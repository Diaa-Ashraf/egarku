<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إيجاركو | منصة الإيجارات الذكية في مصر</title>
    @php
        $faviconUrl = collect([
            $bootstrap['site_settings']['site_favicon'] ?? null,
            $bootstrap['site_settings']['site_logo'] ?? null,
        ])->first(fn (mixed $value): bool => is_string($value) && trim($value) !== '') ?? '/images/logo.webp';
        $faviconUrl = trim($faviconUrl);
    @endphp
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#19326A">
    <script>
        (function () {
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            var resetScroll = function () {
                if (window.location.hash) {
                    return;
                }
                try {
                    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
                } catch (e) {
                    var prev = document.documentElement.style.scrollBehavior;
                    document.documentElement.style.scrollBehavior = 'auto';
                    window.scrollTo(0, 0);
                    document.documentElement.style.scrollBehavior = prev;
                }
            };
            resetScroll();
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    resetScroll();
                }
            });
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @if (! empty($bootstrap['home']))
        <link rel="preload" as="image" href="/images/hero-bg.webp" fetchpriority="high">
    @endif
    <script>window.__EJARKU_BOOTSTRAP__ = @json($bootstrap ?? null, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);</script>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="bg-[#F8F9FC] text-[#18181B] antialiased">
    <div id="app"></div>
</body>
</html>
