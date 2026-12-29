<?php

namespace App\Providers;

use App\Support\Access;
use App\Support\ApiTokenStore;
use App\Support\LankaTime;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        $timezone = config('app.timezone', LankaTime::TIMEZONE) ?: LankaTime::TIMEZONE;
        date_default_timezone_set($timezone);
        config(['app.timezone' => $timezone]);

        Paginator::useBootstrapFive();
        Blade::if('canperm', fn (string $permission) => Access::can($permission));
        ApiTokenStore::ensureReady();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
