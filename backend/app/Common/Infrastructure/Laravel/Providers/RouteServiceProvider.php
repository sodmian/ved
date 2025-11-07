<?php

namespace App\Common\Infrastructure\Laravel\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/api.php'));

            Route::middleware('internal_api')
                ->prefix('api')
                ->group(function () {
                    Route::prefix('v1')->group(function () {
                        $modules = [
                            'Chat',
                            'Insurance',
                        ];

                        foreach ($modules as $module) {
                            require base_path("app/$module/Presentation/HTTP/routes.php");
                        }
                    });

                    $modules = [
                        'Auth',
                        'CarPickup',
                        'Container',
                        'Customs',
                        'User',
                        'Supply',
                        'Order',
                        'PivotTable',
                        'Route',
                    ];

                    foreach ($modules as $module) {
                        require base_path("app/$module/Presentation/HTTP/routes.php");
                    }
                });

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('internal_api', function (Request $request) {
            return Limit::perMinute(1000)->by($request->ip());
        });
    }
}
