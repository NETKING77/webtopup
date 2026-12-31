<?php

namespace App\Providers;

use Illuminate\Cache\Events\CacheFlushed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Support\Facades\Event;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Event::listen([KeyForgotten::class, CacheFlushed::class], function (object $event): void {
            if (! $this->app->bound('request')) {
                return;
            }

            if ($event instanceof CacheFlushed) {
                request()->attributes->remove('_global_settings');
                request()->attributes->remove('_cache_versions');

                return;
            }

            if ($event instanceof KeyForgotten && $event->key === 'global:settings') {
                request()->attributes->remove('_global_settings');
            }
        });
    }
}
