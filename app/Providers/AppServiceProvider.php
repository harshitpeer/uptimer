<?php

namespace App\Providers;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\WorkspaceContentPolicy;
use App\Services\InstanceSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(InstanceSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Workspace::class, WorkspaceContentPolicy::class);
        Gate::policy(Monitor::class, WorkspaceContentPolicy::class);
        Gate::policy(Incident::class, WorkspaceContentPolicy::class);
        Gate::define('administer', fn (User $user): bool => $user->isAdmin());

        Auth::viaRequest('api-key', function (Request $request): ?User {
            $key = $request->bearerToken();

            return $key ? User::firstWhere('api_key_hash', User::hashApiKey($key)) : null;
        });

        if ($proxies = config('uptimer.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map(trim(...), explode(',', $proxies)));
        }

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower($request->string('email')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('sensitive', fn (Request $request): Limit => Limit::perMinute(6)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user('api')?->id ?? $request->ip()));
    }
}
