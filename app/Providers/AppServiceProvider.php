<?php

namespace App\Providers;

use App\Interfaces\AdRepositoryInterface;
use App\Interfaces\LocationRepositoryInterface;
use App\Interfaces\MarketplaceRepositoryInterface;
use App\Interfaces\NotificationRepositoryInterface;
use App\Interfaces\Services\AdServiceInterface;
use App\Interfaces\Services\HomeServiceInterface;
use App\Interfaces\Services\MarketplaceServiceInterface;
use App\Repositories\AdRepository;
use App\Repositories\LocationRepository;
use App\Repositories\MarketplaceRepository;
use App\Services\AdService;
use App\Services\HomeService;
use App\Services\MarketplaceService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ربط الواجهة بالتنفيذ
        $this->app->bind(
            \App\Interfaces\HomeRepositoryInterface::class,
            \App\Repositories\HomeRepository::class
        );
        $this->app->bind(
            HomeServiceInterface::class,
            HomeService::class
        );
        $this->app->bind(MarketplaceRepositoryInterface::class, MarketplaceRepository::class);
        $this->app->bind(LocationRepositoryInterface::class, LocationRepository::class);
        $this->app->bind(MarketplaceServiceInterface::class, MarketplaceService::class);
        $this->app->bind(AdRepositoryInterface::class, AdRepository::class);
        $this->app->bind(AdServiceInterface::class, AdService::class);
        $this->app->bind(
            \App\Interfaces\DashboardRepositoryInterface::class,
            \App\Repositories\DashboardRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\DashboardServiceInterface::class,
            \App\Services\DashboardService::class
        );
        $this->app->bind(
            \App\Interfaces\UserRepositoryInterface::class,
            \App\Repositories\UserRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\UserServiceInterface::class,
            \App\Services\UserService::class
        );

        $this->app->bind(
            \App\Interfaces\VendorRepositoryInterface::class,
            \App\Repositories\VendorRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\VendorServiceInterface::class,
            \App\Services\VendorService::class
        );
        $this->app->bind(
            \App\Interfaces\PlanRepositoryInterface::class,
            \App\Repositories\PlanRepository::class
        );
        $this->app->bind(
            \App\Interfaces\PaymentRepositoryInterface::class,
            \App\Repositories\PaymentRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\PaymentServiceInterface::class,
            \App\Services\PaymentService::class
        );

        $this->app->bind(
            NotificationRepositoryInterface::class,
            \App\Repositories\NotificationRepository::class
        );

        $this->app->bind(
            \App\Interfaces\SearchRepositoryInterface::class,
            \App\Repositories\SearchRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\SearchServiceInterface::class,
            \App\Services\SearchService::class
        );

        $this->app->bind(
            \App\Interfaces\ChatRepositoryInterface::class,
            \App\Repositories\ChatRepository::class
        );
        $this->app->bind(
            \App\Interfaces\Services\ChatServiceInterface::class,
            \App\Services\ChatService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Database\Eloquent\Model::shouldBeStrict(! $this->app->isProduction());

        \Illuminate\Support\Facades\Route::patterns([
            'id' => '[0-9]{1,18}',
            'cityId' => '[0-9]{1,18}',
            'userId' => '[0-9]{1,18}',
            'accountId' => '[0-9]{1,18}',
            'invoiceId' => '[0-9]{1,18}',
            'paymentId' => '[0-9]{1,18}',
            'profile' => '[0-9]{1,18}',
            'inspection' => '[0-9]{1,18}',
        ]);

        \App\Models\Ad::observe(\App\Observers\AdObserver::class);
        \App\Models\Banner::observe(\App\Observers\BannerObserver::class);
        \App\Models\Notification::observe(\App\Observers\NotificationObserver::class);
        \App\Models\UserNotification::observe(\App\Observers\NotificationObserver::class);

        \Filament\Tables\Table::configureUsing(static function (\Filament\Tables\Table $table): void {
            $table->filtersTriggerAction(
                static fn (\Filament\Actions\Action $action): \Filament\Actions\Action => $action->extraAttributes(
                    static fn (): array => ($action->getTable()?->getActiveFiltersCount() ?? 0) === 0
                        ? ['data-empty-filters-badge' => 'true']
                        : [],
                    merge: true
                )
            );
        });
    }
}
