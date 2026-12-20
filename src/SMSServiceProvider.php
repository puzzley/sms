<?php
namespace Puzzley\SMS;

use Illuminate\Support\ServiceProvider;
use Puzzley\SMS\ServiceFactory;

class SMSServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/config/sms.php', 'sms');

        $this->app->bind(
            'sms',
            function () {
                return new ServiceFactory();
            }
        );
    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/config/sms.php' => config_path('sms.php'),
        ], 'sms-config');
    }
}
