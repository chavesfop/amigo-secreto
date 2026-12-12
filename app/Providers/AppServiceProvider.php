<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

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
        Gate::define('manage-secret-santa', fn (User $user): bool => $user->is_admin === true);

        RateLimiter::for('reveal-token', fn (Request $request): Limit => Limit::perMinutes(5, 5)
            ->by($request->ip())
            ->after(fn (Response $response): bool => $response->isRedirection() || $response->getStatusCode() === 422)
            ->response(fn (Request $request, array $headers): Response => response()->view('secret-santa.consult', [
                'hasDrawn' => true,
                'locked' => true,
            ], 429, $headers)));
    }
}
