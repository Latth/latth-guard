<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountReportController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DealerApplicationController;
use App\Http\Controllers\GuardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LicenseKeyController;
use App\Http\Controllers\MailboxController;
use App\Http\Controllers\MicrosoftMailboxController;
use App\Http\Controllers\StoreEventController;
use App\Http\Controllers\StoreLoginController;
use App\Http\Controllers\StoreReviewController;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdminDealerController;
use App\Http\Controllers\ThemeController;
use App\Services\LanguageService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

Route::get('/', [CustomerController::class, 'index'])->name('home');
Route::get('/account-details', [CustomerController::class, 'show'])->name('customer.account-details');
Route::get('/game-select', [CustomerController::class, 'showGameSelect'])->name('customer.game-select');
Route::get('/customer/report', [CustomerController::class, 'report'])->name('customer.report');
// Müşteri hesap rotaları (/{slug} wildcard'dan önce)
Route::middleware(['customer.guest'])->group(function () {
    Route::get('/account/login', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
    Route::post('/account/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1,customer.login.post')->name('customer.login.post');
    Route::get('/account/register', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
    Route::post('/account/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1,customer.register.post')->name('customer.register.post');
});

Route::middleware(['customer.auth'])->group(function () {
    Route::get('/account/games', [CustomerAuthController::class, 'myGames'])->name('customer.my-games');
    Route::post('/account/games/{key}/open', [CustomerAuthController::class, 'enterKey'])->name('customer.enter-key');
    Route::post('/account/rewards/{store}/claim', [CustomerAuthController::class, 'claimReward'])->name('customer.claim-reward');
    Route::post('/account/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');
});

// Bayi başvuru rotaları (/{slug} wildcard'dan önce)
Route::get('/dealer-application', [DealerApplicationController::class, 'showForm'])->name('dealer.apply');
Route::post('/dealer-application', [DealerApplicationController::class, 'submit'])->middleware('throttle:10,1,dealer.apply.submit')->name('dealer.apply.submit');

Route::get('/api-docs', ApiDocsController::class)->name('api.docs');

// Oturum ve çerez gerekmez; her sayfada istenen resim önbellekten gelsin
Route::get('/logo/{store}', [StoreSettingsController::class, 'logo'])->whereNumber('store')->withoutMiddleware('web')->name('store.logo');

Route::get('/{slug}', [CustomerController::class, 'showLanding'])->name('customer.store-landing');
Route::get('/{slug}/games', [CustomerController::class, 'showGames'])->name('customer.games');

Route::post('/account-details', [CustomerController::class, 'checkCode'])->middleware('throttle:20,1,customer.check-code')->name('customer.check-code');
Route::post('/bind-game', [CustomerController::class, 'bindGame'])->middleware('throttle:30,1,customer.bind-game')->name('customer.bind-game');
Route::post('/report-store', [CustomerController::class, 'storeReport'])->middleware('throttle:10,1,customer.report.store')->name('customer.report.store');
Route::post('/customer/get-code', [GuardController::class, 'getCode'])->middleware('throttle:30,1,customer.get-code')->name('customer.get-code');
Route::get('/api/steam-search', [GuardController::class, 'steamSearch'])->middleware('throttle:60,1,api.steam-search')->name('api.steam-search');
Route::get('/api/steam-login', [GuardController::class, 'steamLogin'])->middleware('throttle:60,1,api.steam-login')->name('api.steam-login');

Route::fallback(fn () => response()->view('errors.404', [], 404))->name('fallback.404');

Route::middleware(['guest.auth'])->group(function () {
    Route::get('/store/login', [StoreLoginController::class, 'index'])->name('store.login');
    Route::get('/store/login/{token}', [StoreLoginController::class, 'loginLink'])->middleware('throttle:10,1,store.login-link')->name('store.login-link');
    Route::post('/store/login/{token}', [StoreLoginController::class, 'useLoginLink'])->middleware('throttle:10,1,store.use-login-link')->name('store.use-login-link');
    Route::post('/store/send-code', [StoreLoginController::class, 'sendCode'])->middleware('throttle:10,1,store.send-code')->name('store.send-code');
    Route::get('/store/verify', [StoreLoginController::class, 'verifyCode'])->name('store.verify');
    Route::post('/store/verify-otp', [StoreLoginController::class, 'verifyOtp'])->middleware('throttle:10,1,store.verify-otp')->name('store.verify-otp');
});

// Kayıt alan rotalarda sahiplik can:manage ile denetlenir; başkasının kaydı 404 döner
Route::middleware(['admin.auth'])->group(function () {
    Route::get('/store/dashboard', DashboardController::class)->name('store.dashboard');
    Route::post('/store/logout', [StoreLoginController::class, 'logout'])->name('store.logout');

    Route::get('/store/accounts', [AccountController::class, 'index'])->name('store.accounts');
    Route::get('/store/add-account', [AccountController::class, 'create'])->name('store.add-account');
    Route::post('/store/accounts/store-account', [AccountController::class, 'store'])->name('store.store-account');
    Route::get('/store/accounts/download-json', [AccountController::class, 'export'])->name('store.download-accounts-json');
    Route::get('/store/accounts/{account}/edit', [AccountController::class, 'edit'])->can('manage', 'account')->name('store.accounts.edit');
    Route::put('/store/accounts/update/{account}', [AccountController::class, 'update'])->can('manage', 'account')->name('store.update-account');
    Route::delete('/store/accounts/delete/{account}', [AccountController::class, 'destroy'])->can('manage', 'account')->name('store.delete-account');

    Route::get('/store/mailboxes', [MailboxController::class, 'index'])->name('store.mailboxes');
    Route::post('/store/mailboxes', [MailboxController::class, 'store'])->name('store.mailboxes.store');
    Route::get('/store/mailboxes/{mailbox}/edit', [MailboxController::class, 'edit'])->can('manage', 'mailbox')->name('store.mailboxes.edit');
    Route::put('/store/mailboxes/{mailbox}', [MailboxController::class, 'update'])->can('manage', 'mailbox')->name('store.mailboxes.update');
    Route::delete('/store/mailboxes/{mailbox}', [MailboxController::class, 'destroy'])->can('manage', 'mailbox')->name('store.mailboxes.delete');
    Route::post('/store/mailboxes/{mailbox}/microsoft', [MicrosoftMailboxController::class, 'start'])->can('manage', 'mailbox')->middleware('throttle:10,1,store.microsoft')->name('store.microsoft.start');
    Route::post('/store/mailboxes/{mailbox}/microsoft/check', [MicrosoftMailboxController::class, 'check'])->can('manage', 'mailbox')->middleware('throttle:60,1,store.microsoft-check')->name('store.microsoft.check');

    Route::get('/store/accounts/reports', [AccountReportController::class, 'index'])->name('store.accounts.reports');
    Route::post('/store/update-report-status/{report}/{status}', [AccountReportController::class, 'updateStatus'])
        ->can('manage', 'report')->name('store.update-report-status');

    Route::get('/store/codes', [LicenseKeyController::class, 'index'])->name('store.codes');
    Route::get('/store/generate-codes', [LicenseKeyController::class, 'create'])->name('store.create-codes');
    Route::post('/store/codes/generate', [LicenseKeyController::class, 'store'])->name('store.store-keys');
    Route::get('/store/codes/{key}/edit', [LicenseKeyController::class, 'edit'])->can('manage', 'key')->name('store.codes.edit');
    Route::post('/store/refresh-code/{key}', [LicenseKeyController::class, 'resetTimers'])->can('manage', 'key')->name('store.refresh-code');
    Route::post('/store/keys/{key}/toggle', [LicenseKeyController::class, 'toggle'])->can('manage', 'key')->name('store.toggle-key');
    Route::put('/store/keys/update-game/{key}', [LicenseKeyController::class, 'assignGame'])->can('manage', 'key')->name('store.update-key-game');
    Route::put('/store/keys/update-limits/{key}', [LicenseKeyController::class, 'updateLimits'])->can('manage', 'key')->name('store.update-key-limits');
    Route::delete('/store/keys/{key}', [LicenseKeyController::class, 'destroy'])->can('manage', 'key')->name('store.delete-key');

    Route::get('/store/events', [StoreEventController::class, 'index'])->name('store.events');
    Route::post('/store/events', [StoreEventController::class, 'store'])->name('store.events.store');
    Route::put('/store/events/{event}/toggle', [StoreEventController::class, 'toggle'])->can('manage', 'event')->name('store.events.toggle');
    Route::delete('/store/events/{event}', [StoreEventController::class, 'destroy'])->can('manage', 'event')->name('store.events.destroy');
    Route::put('/store/events/predefined/{predefined}/toggle', [StoreEventController::class, 'togglePredefined'])->name('store.events.predefined.toggle');

    Route::get('/store/reviews', [StoreReviewController::class, 'index'])->name('store.reviews');
    Route::post('/store/reviews', [StoreReviewController::class, 'store'])->name('store.reviews.store');
    Route::post('/store/reviews/{review}/toggle', [StoreReviewController::class, 'toggle'])->can('manage', 'review')->name('store.reviews.toggle');
    Route::delete('/store/reviews/{review}', [StoreReviewController::class, 'destroy'])->can('manage', 'review')->name('store.reviews.delete');

    Route::get('/store/settings', [StoreSettingsController::class, 'edit'])->name('store.settings');
    Route::put('/store/settings', [StoreSettingsController::class, 'update'])->name('store.settings.update');

    // Tema, yalnızca bu oturumda görünür
    Route::post('/store/theme-preview/{theme}', [ThemeController::class, 'preview'])->name('store.theme-preview');
    Route::delete('/store/theme-preview', [ThemeController::class, 'endPreview'])->name('store.theme-preview.end');

    Route::get('/store/api-keys', [ApiKeyController::class, 'index'])->name('store.api-keys');
    Route::post('/store/api-keys', [ApiKeyController::class, 'store'])->name('store.api-keys.store');
    Route::put('/store/api-keys/{apiKey}/toggle', [ApiKeyController::class, 'toggle'])->can('manage', 'apiKey')->name('store.api-keys.toggle');
    Route::delete('/store/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->can('manage', 'apiKey')->name('store.api-keys.delete');
});

Route::middleware(['admin.auth', 'superadmin.auth'])->prefix('superadmin')->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('superadmin.dashboard');
    Route::get('/stores', [SuperAdminController::class, 'stores'])->name('superadmin.stores');
    Route::get('/stores/{store}/customers', [SuperAdminController::class, 'storeCustomers'])->name('superadmin.stores.customers');
    Route::post('/stores/{store}/toggle', [SuperAdminController::class, 'toggleStore'])->name('superadmin.stores.toggle');
    Route::post('/stores/{store}/customers/{customer}/reward', [SuperAdminController::class, 'addRewardKey'])->name('superadmin.stores.customers.reward');
    Route::put('/stores/{store}/domain', [SuperAdminController::class, 'updateStoreDomain'])->name('superadmin.stores.update-domain');
    Route::delete('/stores/{store}', [SuperAdminController::class, 'deleteStore'])->name('superadmin.stores.delete');
    Route::get('/notifications', [SuperAdminController::class, 'notifications'])->name('superadmin.notifications');
    Route::post('/notifications', [SuperAdminController::class, 'storeNotification'])->name('superadmin.notifications.store');
    Route::put('/notifications/{notification}', [SuperAdminController::class, 'updateNotification'])->name('superadmin.notifications.update');
    Route::put('/notifications/{notification}/toggle', [SuperAdminController::class, 'toggleNotification'])->name('superadmin.notifications.toggle');
    Route::delete('/notifications/{notification}', [SuperAdminController::class, 'deleteNotification'])->name('superadmin.notifications.delete');
    Route::get('/platforms', [SuperAdminController::class, 'platforms'])->name('superadmin.platforms');
    Route::post('/platforms', [SuperAdminController::class, 'storePlatform'])->name('superadmin.platforms.store');
    Route::put('/platforms/{platform}/toggle', [SuperAdminController::class, 'togglePlatform'])->name('superadmin.platforms.toggle');
    Route::delete('/platforms/{platform}', [SuperAdminController::class, 'deletePlatform'])->name('superadmin.platforms.delete');

    Route::get('/languages', [LanguageController::class, 'index'])->name('superadmin.languages');
    Route::post('/languages', [LanguageController::class, 'store'])->name('superadmin.languages.store');
    Route::get('/languages/{locale}', [LanguageController::class, 'edit'])->name('superadmin.languages.edit');
    Route::put('/languages/{locale}', [LanguageController::class, 'update'])->name('superadmin.languages.update');
    Route::delete('/languages/{locale}', [LanguageController::class, 'destroy'])->name('superadmin.languages.delete');
    Route::put('/languages/{locale}/name', [LanguageController::class, 'rename'])->name('superadmin.languages.rename');
    Route::put('/languages/{locale}/toggle', [LanguageController::class, 'toggle'])->name('superadmin.languages.toggle');
    Route::put('/languages/{locale}/default', [LanguageController::class, 'makeDefault'])->name('superadmin.languages.default');
    Route::get('/languages/{locale}/file', [LanguageController::class, 'download'])->name('superadmin.languages.download');
    Route::post('/languages/{locale}/file', [LanguageController::class, 'upload'])->name('superadmin.languages.upload');

    Route::get('/themes', [ThemeController::class, 'index'])->name('superadmin.themes');
    Route::put('/themes/stores', [ThemeController::class, 'toggleStores'])->name('superadmin.themes.stores');
    Route::put('/themes/{theme}', [ThemeController::class, 'use'])->name('superadmin.themes.use');
    Route::put('/themes/{theme}/options', [ThemeController::class, 'updateOptions'])->name('superadmin.themes.options');

    // Bayi yönetimi: yalnızca kendi bayisi, başvurusu ve hesabı
    Route::post('/ref-code/generate', [SuperAdminDealerController::class, 'generateRefCode'])->name('superadmin.dealer.generate-ref');
    Route::get('/dealers', [SuperAdminDealerController::class, 'index'])->name('superadmin.dealers');

    Route::middleware('can:review,application')->group(function () {
        Route::post('/dealers/applications/{application}/approve', [SuperAdminDealerController::class, 'approveApplication'])->name('superadmin.dealers.approve');
        Route::post('/dealers/applications/{application}/reject', [SuperAdminDealerController::class, 'rejectApplication'])->name('superadmin.dealers.reject');
    });

    Route::middleware('can:manageDealer,dealer')->group(function () {
        Route::get('/dealers/{dealer}', [SuperAdminDealerController::class, 'dealerDetail'])->name('superadmin.dealers.detail');
        Route::put('/dealers/{dealer}/tier', [SuperAdminDealerController::class, 'updateDealerTier'])->name('superadmin.dealers.tier');
        Route::put('/dealers/{dealer}/limit', [SuperAdminDealerController::class, 'updateDealerLimit'])->name('superadmin.dealers.limit');
        Route::post('/dealers/{dealer}/bulk-access', [SuperAdminDealerController::class, 'bulkAccess'])->name('superadmin.dealers.bulk-access');
        Route::post('/dealers/{dealer}/accounts/{account}/toggle', [SuperAdminDealerController::class, 'toggleAccountAccess'])->can('manage', 'account')->name('superadmin.dealers.account-toggle');
        Route::put('/dealers/{dealer}/accounts/{account}/limit', [SuperAdminDealerController::class, 'updateAccountLimit'])->can('manage', 'account')->name('superadmin.dealers.account-limit');
        Route::put('/dealers/{dealer}/accounts/{account}/tier', [SuperAdminDealerController::class, 'updateAccountTier'])->can('manage', 'account')->name('superadmin.dealers.account-tier');
    });
});

Route::get('/lang/{locale}', function (LanguageService $languages, string $locale) {
    if ($languages->active()->has($locale)) {
        Session::put('locale', $locale);
    }

    return back();
})->name('switch.lang');
