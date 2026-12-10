<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for(
            'login',
            function (Request $request): array {

                $input = $request->input('email');

                $email = is_string($input)
                    ? strtolower(trim($input))
                    : '';

                $ip = $request->ip();

                return [
                    Limit::perMinute(30)
                        ->by('login-ip:'.$ip),

                    Limit::perMinute(5)
                        ->by(
                            'login-account:'.
                            hash('sha256', $email.'|'.$ip)
                        ),
                ];
            }
        );

        RateLimiter::for(
            'register',
            function (Request $request): Limit {
                return Limit::perMinute(5)
                    ->by('register-ip:'.$request->ip());
            }
        );
    }
}