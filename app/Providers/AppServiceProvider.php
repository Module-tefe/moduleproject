<?php

namespace App\Providers;

use App\Services\SentryWorkspaceService;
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
        View::composer(['layouts.belajar', 'belajar.*'], function ($view) {
            if (array_key_exists('ssoUser', $view->getData())) {
                return;
            }

            try {
                $ssoUser = app(SentryWorkspaceService::class)->currentSessionSnapshot();
            } catch (\Throwable) {
                $ssoUser = null;
            }

            $view->with('ssoUser', $ssoUser);
        });
    }
}
