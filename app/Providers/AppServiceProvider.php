<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fuera de producción, cargar una relación dentro de un bucle (N+1) lanza un error:
        // obliga a usar with()/load(). En producción solo se ignora.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
