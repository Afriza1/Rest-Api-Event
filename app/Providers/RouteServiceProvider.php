<?php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RouteServiceProvider extends RouteServiceProvider {
    public function boot(): void
{
    RateLimiter::for('auth-login', function (Request $request) {
        return Limit::perMinute(5)->by($request->ip());
    });

    parent::boot();
}};
