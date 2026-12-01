<?php

namespace App\Providers;

use App\Models\Media;
use App\Observers\MediaObserver;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('pt_BR');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Media::observe(MediaObserver::class);
    }
}
