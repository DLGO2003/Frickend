<?php

namespace App\Providers;

use App\Models\CustomList;
use App\Models\UserMediaTracking;
use App\Policies\CustomListPolicy;
use App\Policies\UserMediaTrackingPolicy;
use App\Services\Catalog\Igdb\IgdbService;
use App\Services\Catalog\Igdb\TwitchTokenService;
use App\Services\Catalog\Tmdb\TmdbService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TwitchTokenService::class, static function (): TwitchTokenService {
            return new TwitchTokenService(
                clientId: (string) config('services.igdb.client_id', ''),
                clientSecret: (string) config('services.igdb.client_secret', ''),
            );
        });

        $this->app->singleton(TmdbService::class, static function (): TmdbService {
            $key = config('services.tmdb.key');
            $readToken = config('services.tmdb.read_token');

            return new TmdbService(
                apiKey: is_string($key) ? $key : null,
                readToken: is_string($readToken) ? $readToken : null,
                language: (string) config('services.tmdb.language', 'es-ES'),
                region: (string) config('services.tmdb.region', 'ES'),
            );
        });

        $this->app->singleton(IgdbService::class, static function ($app): IgdbService {
            return new IgdbService(
                tokens: $app->make(TwitchTokenService::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(UserMediaTracking::class, UserMediaTrackingPolicy::class);
        Gate::policy(CustomList::class, CustomListPolicy::class);
    }
}
