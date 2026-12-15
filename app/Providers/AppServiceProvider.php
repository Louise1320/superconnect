<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\LabRequest;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Policies\AuditLogPolicy;
use App\Policies\ConsultationPolicy;
use App\Policies\LabRequestPolicy;
use App\Policies\MedicinePolicy;
use App\Policies\PatientPolicy;
use App\Policies\PrescriptionPolicy;
use App\Policies\VisitPolicy;
use App\Services\AbacService;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureAuditEvents();
    }

    protected function configureAuthorization(): void
    {
        Gate::policy(Visit::class, VisitPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Consultation::class, ConsultationPolicy::class);
        Gate::policy(LabRequest::class, LabRequestPolicy::class);
        Gate::policy(Prescription::class, PrescriptionPolicy::class);
        Gate::policy(Medicine::class, MedicinePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        Gate::define('view-admin-analytics', function (User $user): Response {
            $decision = app(AbacService::class)->computeDecision($user, 'view_admin_analytics');

            return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
        });

        Gate::define('view-audit-logs', function (User $user): Response {
            $decision = app(AbacService::class)->evaluate($user, 'view_audit_logs');

            return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
        });

        Gate::define('manage-users', function (User $user): Response {
            $decision = app(AbacService::class)->evaluate($user, 'manage_users');

            return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
        });
    }

    protected function configureAuditEvents(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                app(AuditLogService::class)->log(
                    user: $event->user,
                    action: 'login',
                    record: $event->user,
                    decision: 'allow',
                    reason: 'User authenticated into SuperConnect.',
                    recordTypeOverride: 'auth',
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                app(AuditLogService::class)->log(
                    user: $event->user,
                    action: 'logout',
                    record: $event->user,
                    decision: 'allow',
                    reason: 'User signed out of SuperConnect.',
                    recordTypeOverride: 'auth',
                );
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
