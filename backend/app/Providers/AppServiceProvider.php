<?php

namespace App\Providers;

use App\Models\ServiceRequest;
use App\Observers\ServiceRequestObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ServiceRequest::observe(ServiceRequestObserver::class);
        // Rate limiter for passwordless/email-check endpoints to prevent abuse
        RateLimiter::for('check-email', function (Request $request) {
            // Allow 30 requests per minute per IP in production-like environments
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
