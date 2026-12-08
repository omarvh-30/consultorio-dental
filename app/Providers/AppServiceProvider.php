<?php

namespace App\Providers;

use App\Support\SesionEnBaseDeDatos;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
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
        Session::extend('database', fn ($app) => new SesionEnBaseDeDatos(
            $app['db']->connection(config('session.connection')),
            config('session.table'),
            config('session.lifetime'),
            $app,
        ));

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
