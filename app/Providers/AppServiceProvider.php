<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\AccountReport;
use App\Models\ApiKey;
use App\Models\LicenseKey;
use App\Models\Mailbox;
use App\Models\StoreEvent;
use App\Models\StoreReview;
use App\Policies\StoreRecordPolicy;
use App\Services\LanguageService;
use App\Services\ThemeService;
use App\Utils\LanguageLoader;
use App\Utils\SqliteConnection;
use Illuminate\Database\Connection;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hata günlüğündeki çağrı listesine şifre gibi değerler yazılmasın; php.ini'si olmayan sunucuda varsayılan kapalı değil
        ini_set('zend.exception_ignore_args', '1');

        Connection::resolverFor('sqlite', fn (...$arguments) => new SqliteConnection(...$arguments));

        // Panelde düzenlenen metinler lang/ klasöründekilerin yerine geçer
        $this->app->scoped(LanguageService::class);
        $this->app->scoped(ThemeService::class);
        $this->app->extend('translation.loader', fn (FileLoader $loader, $app) => new LanguageLoader($app['files'], $loader->paths()));
    }

    public function boot(): void
    {
        TrustProxies::at(config('guard.trusted_proxies'));

        Paginator::defaultView('includes.pagination');

        // Menüdeki rapor sayacı
        View::composer(['layouts.panel', 'pages.store.dashboard'], fn ($view) => $view->with('openReports', auth()->user()->reports()->where('status', 1)->count()));

        // Mağaza kayıtlarının hepsi aynı sahiplik kuralını kullanır
        foreach ([Account::class, AccountReport::class, ApiKey::class, LicenseKey::class, Mailbox::class, StoreEvent::class, StoreReview::class] as $model) {
            Gate::policy($model, StoreRecordPolicy::class);
        }
    }
}
