<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Jobs run in the request (QUEUE_CONNECTION=sync), so there is no worker to start.
        DevCommands::except('queue');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Nobody should use this app to try credentials against a carrier, or to flood it.
        RateLimiter::for('carriers', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id));

        // One request for each pause while typing. The address search is a free public service: we must not abuse it.
        RateLimiter::for('suggestions', fn (Request $request) => Limit::perMinute(90)->by($request->user()?->id));

        Password::defaults(fn (): Password => Password::min(12)->uncompromised());
    }
}
