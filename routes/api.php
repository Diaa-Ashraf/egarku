<?php

use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Api\AdImportController;
use App\Http\Controllers\Api\AdReportController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\Api\B2bHousingController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\ContractReviewController;
use App\Http\Controllers\Api\CreditScoreController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FeatureConfigController;
use App\Http\Controllers\Api\FeaturedAdsController;
use App\Http\Controllers\Api\HandoverReportController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MarketingOrderController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\MatchingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OldRentController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\Phase2\DepositEscrowController;
use App\Http\Controllers\Api\Phase2\GuaranteedRentController;
use App\Http\Controllers\Api\Phase2\LeaseTransferController;
use App\Http\Controllers\Api\Phase2\ManagedPropertyController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\RoomRentalController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SinglePlayerController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\VendorReviewController;
use App\Http\Controllers\Api\VerificationRequestController;
use App\Http\Controllers\AuthUserController;
use Illuminate\Support\Facades\Route;

// ── Public ───────────────────────────────────────────────────
Route::get('/config/features', [FeatureConfigController::class, 'index'])->middleware('public.cache:120,600');
Route::post('/waitlist', [FeatureConfigController::class, 'joinWaitlist']);
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthUserController::class, 'register']);
    Route::post('/login', [AuthUserController::class, 'login']);
    Route::post('/forgot-password', [AuthUserController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthUserController::class, 'resetPassword'])->middleware('throttle:5,1');

    // Google OAuth
    Route::get('/google/url', [GoogleAuthController::class, 'getAuthUrl']);
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);
});

// ── Protected ────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'not.banned'])->group(function () {

    Route::post('/subscribe', [PaymentController::class, 'subscribe']);
    Route::post('/services/purchase', [ServiceController::class, 'purchase']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/device-token', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1');
    Route::delete('/notifications/device-token', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:20,1');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->where('id', '[0-9]{1,18}');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->where('id', '[0-9]{1,18}');

    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthUserController::class, 'logout']);
        Route::get('/me', [AuthUserController::class, 'me']);
    });
    Route::post('/ads/ai-draft', [AdController::class, 'generateDraft'])->middleware('throttle:15,1');
    Route::get('/ads/import/template', [AdImportController::class, 'template']);
    Route::post('/ads/import/preview', [AdImportController::class, 'preview'])->middleware('throttle:20,1');
    Route::post('/ads/import/commit', [AdImportController::class, 'commit'])->middleware('throttle:10,1');
    Route::post('/ads', [AdController::class, 'store']);
    Route::get('/ads/saved-ids', [AdController::class, 'savedIds']);
    Route::get('/ads/saved-ads', [AdController::class, 'savedAds']);
    Route::post('/ads/{id}/save', [AdController::class, 'save'])->where('id', '[0-9]{1,18}');
    Route::post('/ads/{id}/report', [AdReportController::class, 'store'])->where('id', '[0-9]{1,18}');
    Route::get('/reports/my', [AdReportController::class, 'myReports']);
    Route::get('/reports/{id}', [AdReportController::class, 'show'])->where('id', '[0-9]{1,18}');
    Route::put('/ads/{id}', [AdController::class, 'update'])->where('id', '[0-9]{1,18}');
    Route::post('/ads/{id}/renew', [AdController::class, 'renew'])->where('id', '[0-9]{1,18}');
    Route::delete('/ads/{id}', [AdController::class, 'destroy'])->where('id', '[0-9]{1,18}');
    Route::put('/vendor/profile', [VendorController::class, 'update']);
    Route::post('/vendors/{id}/reviews', [VendorReviewController::class, 'store'])->where('id', '[0-9]{1,18}');
    Route::get('/vendor/verification-requests', [VerificationRequestController::class, 'index']);
    Route::post('/vendor/verification-requests', [VerificationRequestController::class, 'store']);
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    Route::put('/user/password', [UserController::class, 'updatePassword']);
    Route::post('/user/avatar', [UserController::class, 'updateAvatar']);
    Route::delete('/user/account', [UserController::class, 'deleteAccount']);
    Route::post('/chat/vendor', [ChatController::class, 'vendorAnalytics'])->middleware('permission:chat.vendor');
});
Route::middleware(['auth:sanctum', 'not.banned'])->prefix('dashboard')->group(function () {
    Route::get('/stats', [DashboardController::class, 'stats']);
    Route::get('/ads', [DashboardController::class, 'myAds']);
    Route::get('/subscription', [DashboardController::class, 'subscription']);
    Route::get('/transactions', [DashboardController::class, 'transactions']);
    Route::get('/interactions', [DashboardController::class, 'interactions']);
    Route::get('/crm/leads', [DashboardController::class, 'crmLeads']);
    Route::patch('/crm/leads/{id}', [DashboardController::class, 'updateCrmLead'])->where('id', '[0-9]{1,18}');
    Route::post('/crm/leads/{id}/reply', [DashboardController::class, 'replyCrmLead'])->where('id', '[0-9]{1,18}');
    Route::get('/analytics', [DashboardController::class, 'analytics']);
    Route::get('/reviews', [DashboardController::class, 'reviews']);
    Route::get('/weekly-digest', [DashboardController::class, 'weeklyDigest']);
    Route::post('/ads/{id}/confirm-availability', [DashboardController::class, 'confirmAvailability'])->where('id', '[0-9]{1,18}');
});

Route::middleware(['auth:sanctum', 'not.banned', 'feature:smart_matching'])->group(function () {
    Route::apiResource('/matching/profiles', MatchingController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->where(['profile' => '[0-9]{1,18}']);
    Route::get('/matching/profiles/{id}/matches', [MatchingController::class, 'matches'])->where('id', '[0-9]{1,18}');
    Route::post('/matching/parse-prompt', [MatchingController::class, 'parsePrompt']);
    Route::get('/matching/invitations', [MatchingController::class, 'invitations']);
    Route::patch('/matching/invitations/{id}/respond', [MatchingController::class, 'respondInvitation'])->where('id', '[0-9]{1,18}');
    Route::get('/dashboard/ads/{id}/matching-tenants', [MatchingController::class, 'matchingTenants'])->where('id', '[0-9]{1,18}');
    Route::post('/dashboard/ads/{id}/invite-tenant', [MatchingController::class, 'inviteTenant'])->where('id', '[0-9]{1,18}');
});

Route::middleware(['auth:sanctum', 'not.banned', 'feature:single_player_mode'])->group(function () {
    Route::patch('/dashboard/ads/{id}/availability', [SinglePlayerController::class, 'updateAvailability'])->where('id', '[0-9]{1,18}');
    Route::get('/dashboard/ads/{id}/share-kit', [SinglePlayerController::class, 'shareKit'])->where('id', '[0-9]{1,18}');
});

Route::middleware('feature:vacant_marketing')->group(function () {
    Route::get('/marketing-orders/catalog', [MarketingOrderController::class, 'catalog']);

    Route::middleware(['auth:sanctum', 'not.banned'])->group(function () {
        Route::post('/marketing-orders', [MarketingOrderController::class, 'store']);
        Route::get('/dashboard/marketing-orders', [MarketingOrderController::class, 'index']);
        Route::get('/dashboard/marketing-orders/{id}', [MarketingOrderController::class, 'show'])->where('id', '[0-9]{1,18}');
    });
});

Route::get('/u/{shareSlug}', [SinglePlayerController::class, 'show']);
Route::get('/old-rent/estimate', [OldRentController::class, 'estimate'])->middleware('public.cache:60,180');
Route::get('/inspections/share/{token}', [HandoverReportController::class, 'showByToken']);
Route::post('/inspections/share/{token}/confirm', [HandoverReportController::class, 'confirmByToken'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'not.banned'])->group(function () {
    Route::apiResource('inspections', HandoverReportController::class)
        ->only(['index', 'store', 'show'])
        ->where(['inspection' => '[0-9]{1,18}']);
});

Route::middleware('feature:room_rental')->group(function () {
    Route::get('/rooms', [RoomRentalController::class, 'index']);
    Route::get('/rooms/{id}', [RoomRentalController::class, 'show'])->where('id', '[0-9]{1,18}');

    Route::middleware(['auth:sanctum', 'not.banned'])->group(function () {
        Route::post('/rooms', [RoomRentalController::class, 'store']);
        Route::post('/rooms/{id}/apply', [RoomRentalController::class, 'apply'])->where('id', '[0-9]{1,18}');
        Route::get('/rooms/applications/my', [RoomRentalController::class, 'myApplications']);
        Route::get('/dashboard/rooms/applications', [RoomRentalController::class, 'hostApplications']);
        Route::post('/dashboard/rooms/applications/{id}/accept', [RoomRentalController::class, 'accept'])->where('id', '[0-9]{1,18}');
        Route::post('/dashboard/rooms/applications/{id}/reject', [RoomRentalController::class, 'reject'])->where('id', '[0-9]{1,18}');
        Route::post('/rooms/payments/{paymentId}/pay', [RoomRentalController::class, 'pay'])->where('paymentId', '[0-9]{1,18}');
    });
});

Route::middleware(['auth:sanctum', 'not.banned'])->group(function () {
    Route::get('/contracts', [ContractController::class, 'index']);
    Route::get('/contracts/{id}', [ContractController::class, 'show'])->where('id', '[0-9]{1,18}');
    Route::post('/contracts/{id}/sign', [ContractController::class, 'sign'])->where('id', '[0-9]{1,18}');
    Route::post('/contracts/{id}/complete', [ContractController::class, 'complete'])->where('id', '[0-9]{1,18}');
    Route::post('/contract-payments/{paymentId}/mark-paid', [ContractController::class, 'markPaymentPaid'])->where('paymentId', '[0-9]{1,18}');

    Route::post('/contracts/{id}/reviews', [ContractReviewController::class, 'store'])->where('id', '[0-9]{1,18}');
    Route::get('/contracts/{id}/reviews', [ContractReviewController::class, 'contractReviews'])->where('id', '[0-9]{1,18}');
});

Route::get('/users/{userId}/reviews', [ContractReviewController::class, 'userReviews'])->where('userId', '[0-9]{1,18}');

Route::middleware(['auth:sanctum', 'not.banned', 'feature:credit_score'])->group(function () {
    Route::get('/credit-score/me', [CreditScoreController::class, 'me']);
    Route::get('/tenants/{userId}/trust-profile', [CreditScoreController::class, 'trustProfile'])->where('userId', '[0-9]{1,18}');
});

Route::middleware(['auth:sanctum', 'not.banned', 'feature:b2b_housing'])->prefix('b2b')->group(function () {
    Route::get('/accounts', [B2bHousingController::class, 'myAccounts']);
    Route::post('/accounts', [B2bHousingController::class, 'registerCompany']);
    Route::post('/requests', [B2bHousingController::class, 'storeRequest']);
    Route::get('/accounts/{accountId}/requests', [B2bHousingController::class, 'requests'])->where('accountId', '[0-9]{1,18}');
    Route::get('/accounts/{accountId}/invoices', [B2bHousingController::class, 'invoices'])->where('accountId', '[0-9]{1,18}');
    Route::get('/invoices/{invoiceId}', [B2bHousingController::class, 'showInvoice'])->where('invoiceId', '[0-9]{1,18}');
    Route::post('/invoices/{invoiceId}/pay', [B2bHousingController::class, 'payInvoice'])->where('invoiceId', '[0-9]{1,18}');
});

Route::prefix('phase2')->middleware(['auth:sanctum', 'not.banned'])->group(function () {
    Route::middleware('feature:guaranteed_rent')->prefix('guaranteed-rent')->group(function () {
        Route::get('/enquiries', [GuaranteedRentController::class, 'index']);
        Route::post('/enquiries', [GuaranteedRentController::class, 'store']);
        Route::post('/enquiries/{id}/accept', [GuaranteedRentController::class, 'accept'])->where('id', '[0-9]{1,18}');
    });

    Route::middleware('feature:lease_transfer')->prefix('lease-transfers')->group(function () {
        Route::get('/', [LeaseTransferController::class, 'index']);
        Route::post('/', [LeaseTransferController::class, 'store']);
        Route::post('/{id}/request', [LeaseTransferController::class, 'requestTransfer'])->where('id', '[0-9]{1,18}');
        Route::post('/{id}/complete', [LeaseTransferController::class, 'complete'])->where('id', '[0-9]{1,18}');
    });

    Route::middleware('feature:deposit_escrow')->prefix('deposit-escrow')->group(function () {
        Route::post('/', [DepositEscrowController::class, 'store']);
        Route::post('/{id}/fund', [DepositEscrowController::class, 'fund'])->where('id', '[0-9]{1,18}');
        Route::post('/{id}/inspection', [DepositEscrowController::class, 'inspection'])->where('id', '[0-9]{1,18}');
    });

    Route::middleware('feature:managed_furnished')->prefix('managed-properties')->group(function () {
        Route::get('/', [ManagedPropertyController::class, 'index']);
        Route::post('/', [ManagedPropertyController::class, 'store']);
        Route::get('/{id}', [ManagedPropertyController::class, 'show'])->where('id', '[0-9]{1,18}');
    });
});
Route::middleware('public.cache:60,300')->group(function () {
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/marketplaces', [MarketplaceController::class, 'index']);
    Route::get('/marketplace/{slug}', [MarketplaceController::class, 'show']);
    Route::get('/marketplace/{slug}/ads', [MarketplaceController::class, 'ads']);
    Route::get('/cities', [LocationController::class, 'cities']);
    Route::get('/cities/{cityId}/areas', [LocationController::class, 'areas'])->where('cityId', '[0-9]{1,18}');
    Route::get('/plans', [PaymentController::class, 'plans']);
    Route::get('/services/pricing', [ServiceController::class, 'pricing']);
    Route::get('/featured-ads', [FeaturedAdsController::class, 'index']);
});
Route::get('/ads/{id}', [AdController::class, 'show'])->where('id', '[0-9]{1,18}');
Route::post('/ads/{id}/contact', [AdController::class, 'contact'])->where('id', '[0-9]{1,18}')->middleware('throttle:20,1');
Route::get('/vendors/{id}', [VendorController::class, 'show'])->where('id', '[0-9]{1,18}');
Route::post('/payment/paymob/callback', [PaymentController::class, 'paymobCallback']);
Route::post('/payment/fawry/callback', [PaymentController::class, 'fawryCallback']);
Route::get('/search', [SearchController::class, 'index']);
Route::post('/chat', [ChatController::class, 'search']);
