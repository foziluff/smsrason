<?php

namespace Foziluff\SmsRason;

use Foziluff\SmsRason\Services\SmsRasonService;
use Illuminate\Support\ServiceProvider;

class SmsRasonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/smsrason.php', 'smsrason');

        $this->app->singleton(SmsRasonService::class, fn ($app) => new SmsRasonService($app['config']->get('smsrason.key')));
    }

    public function boot(): void {}
}
