<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // При размещении в подпапке ссылка должна сохранять базовый путь приложения.
        $base = rtrim(config('app.url'), '/');
        if (parse_url($base, PHP_URL_PATH) || $this->app->isProduction()) {
            URL::useOrigin($base);
            URL::forceScheme(parse_url($base, PHP_URL_SCHEME));
        }
    }
}
