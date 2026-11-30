<?php

namespace App\Providers;

use App\Contracts\TracePlatformClient;
use App\Services\Trace\FakeMashangfangxinClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TracePlatformClient::class, FakeMashangfangxinClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('patient-login', fn (Request $request) =>
            Limit::perMinute(5)->by('patient-login:'.$request->ip()));

        // 自定义Blade指令：@hasPermission('权限编码')
        Blade::directive('hasPermission', function ($expression) {
            return "<?php if (Auth::check() && Auth::user()->hasPermission({$expression})): ?>";
        });

        // 闭合指令：@endhasPermission
        Blade::directive('endhasPermission', function () {
            return '<?php endif; ?>';
        });

        // 角色判断指令：@hasRole('角色编码')
        Blade::directive('hasRole', function ($expression) {
            return "<?php if (Auth::check() && Auth::user()->hasRole({$expression})): ?>";
        });
        Blade::directive('endhasRole', function () {
            return '<?php endif; ?>';
        });
    }
}
