<?php

namespace App\Providers;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Policies\MaintenancePolicy;
use App\Support\Database\CaseInsensitivePostgresConnection;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Actions\LogActivityAction;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('pgsql', fn ($connection, string $database, string $prefix, array $config) => new CaseInsensitivePostgresConnection($connection, $database, $prefix, $config));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Password policy: min 8 characters, letters + numbers
        Password::defaults(function () {
            return Password::min(8)->letters()->numbers();
        });

        // Rate limit login attempts per IP (in addition to per-account lockout).
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        $this->addRequestContextToAuditLog();

        Gate::policy(MaintenanceSchedule::class, MaintenancePolicy::class);
        Gate::policy(MaintenanceRecord::class, MaintenancePolicy::class);
    }

    /**
     * Every audit entry made during a web request records where it came from (PRD FR-10.4).
     */
    private function addRequestContextToAuditLog(): void
    {
        LogActivityAction::beforeLogging(function (Model $activity): void {
            if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                return;
            }

            $request = request();

            $activity->properties = collect($activity->properties ?? [])->union([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
    }
}
