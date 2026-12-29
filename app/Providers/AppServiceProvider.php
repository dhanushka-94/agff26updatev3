<?php

namespace App\Providers;

use App\Support\Access;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Blade::if('canperm', fn (string $permission) => Access::can($permission));
    }
}
