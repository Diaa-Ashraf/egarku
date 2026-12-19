<?php

namespace App\Providers\Filament;

use App\Helpers\StorageUrlHelper;
use App\Models\Setting;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('admin')
            ->login()
            ->brandName(fn () => $this->getSetting('site_name', 'إيجاركو'))
            ->colors(['primary' => Color::Sky])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('@livewire(\'admin-header-notifications\')')
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                static fn (): string => <<<'HTML'
<style>[data-empty-filters-badge="true"] .fi-icon-btn-badge-ctn{display:none!important;}</style>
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
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                resetScroll();
            }
        });
        document.addEventListener('livewire:navigated', resetScroll);
    })();
</script>
HTML
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        // تطبيق اللوجو والفافيكون لو موجودين
        $panel
            ->bootUsing(static function (): void {
                app()->setLocale('ar');
            })
            ->brandLogo(fn () => $this->getSettingUrl('site_logo') ?: asset('images/logo.webp'))
            ->darkModeBrandLogo(fn () => $this->getSettingUrl('site_logo_dark') ?: $this->getSettingUrl('site_logo') ?: asset('images/logo.webp'))
            ->brandLogoHeight('2.5rem')
            ->favicon(fn () => $this->getSettingUrl('site_favicon') ?: $this->getSettingUrl('site_logo') ?: asset('images/logo.webp'));

        return $panel;
    }

    /**
     * قراءة إعداد نصي من قاعدة البيانات مع قيمة افتراضية
     */
    private function getSetting(string $key, mixed $default = null): mixed
    {
        if (! request()->is('admin*')) {
            return $default;
        }

        try {
            return Setting::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    /**
     * تحويل مسار ملف محفوظ في الـ public storage إلى رابط URL مباشر
     */
    private function getSettingUrl(string $key): ?string
    {
        if (! request()->is('admin*')) {
            return null;
        }

        try {
            $path = Setting::get($key);
            if (is_string($path) && trim($path) !== '') {
                return StorageUrlHelper::url(trim($path));
            }
        } catch (\Throwable) {
            // Ignore when DB connection is not yet ready
        }

        return null;
    }
}
