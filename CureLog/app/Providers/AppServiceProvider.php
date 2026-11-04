<?php

namespace App\Providers;

use App\Services\CareContext;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.app', 'medications.*'], function ($view) {
            $view->with('carePatient', app(CareContext::class)->activePatient(request()));
        });
    }
}
