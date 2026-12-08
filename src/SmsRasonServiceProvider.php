<?php

namespace Foziluff\SmsRason;

use Foziluff\SmsRason\Services\SmsRasonService;
use Illuminate\Support\ServiceProvider;

class SmsRasonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/smsrason.php', 'smsrason');

        $this->app->singleton(SmsRasonService::class, fn ($app) => new SmsRasonService($app['config']->get('smsrason', [])));
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'smsrason');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/smsrason.php' => $this->app->configPath('smsrason.php')], 'smsrason-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/smsrason')], 'smsrason-lang');
        }
    }
}
