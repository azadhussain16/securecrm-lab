<?php

namespace App\Lab\Providers;

use App\Lab\Http\Middleware\RestrictLabToPrivateNetworks;
use App\Lab\Http\Middleware\WeakenSecurityHeaders;
use App\Lab\Lab;
use App\Lab\LabGuard;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * SECURITY LAB: wires the intentionally vulnerable behaviour into the
 * application. Does nothing at all unless LAB_MODE=vulnerable.
 */
class LabServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        LabGuard::assertSafeEnvironment();
    }

    public function boot(): void
    {
        if (! Lab::enabled()) {
            return;
        }

        $this->weakenConfiguration();
        $this->registerGlobalMiddleware();

        // Registered after routes/web.php and routes/api.php have loaded, so
        // lab routes with the same verb + URI replace the secure handlers.
        $this->app->booted(fn () => $this->loadLabRoutes());
    }

    protected function weakenConfiguration(): void
    {
        // SCL-AUTH-07: 30-day idle lifetime that survives browser close.
        if (Lab::active('session_insecure_cookies')) {
            config([
                'session.lifetime' => 43200,
                'session.expire_on_close' => false,
                // SCL-SESS-01: script-readable, cross-site, non-secure session cookie.
                'session.http_only' => false,
                'session.same_site' => null,
                'session.secure' => false,
            ]);
        }

        // SCL-API-07: hand /api/v0 CORS to LegacyApiCors instead of the
        // framework's HandleCors (which would overwrite the reflected origin).
        if (Lab::active('cors_permissive')) {
            config(['cors.paths' => ['api/v1/*', 'sanctum/csrf-cookie']]);
        }

        // SCL-CFG-03: debug pages with stack traces and environment details.
        if (Lab::active('verbose_errors')) {
            config(['app.debug' => true]);
        }
    }

    protected function registerGlobalMiddleware(): void
    {
        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = $this->app->make(Kernel::class);

        // Prepended = outermost, so it post-processes headers AFTER
        // App\Http\Middleware\SecurityHeaders has set them.
        $kernel->prependMiddleware(WeakenSecurityHeaders::class);

        // Safety control (always on in vulnerable mode): local/private clients only.
        $kernel->prependMiddleware(RestrictLabToPrivateNetworks::class);
    }

    protected function loadLabRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $files = glob(dirname(__DIR__).'/routes/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            if (str_starts_with(basename($file), 'api-')) {
                Route::prefix('api')->middleware('api')->group($file);
            } else {
                Route::middleware('web')->group($file);
            }
        }

        $routes = $this->app['router']->getRoutes();
        $routes->refreshNameLookups();
        $routes->refreshActionLookups();
    }
}
