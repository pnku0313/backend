<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\CarbonInterval;
use Laravel\Passport\Passport;
use App\Services\PayPalService;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('paypal', function () {
			return new PayPalService();
		});
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
         Passport::tokensExpireIn(CarbonInterval::days(15));
			Passport::refreshTokensExpireIn(CarbonInterval::days(30));
			Passport::personalAccessTokensExpireIn(CarbonInterval::months(6));
    }
}
