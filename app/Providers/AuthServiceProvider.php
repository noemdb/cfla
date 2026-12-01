<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\app\Academy\Activity::class => \App\Policies\LmsActivityPolicy::class,
        \App\Models\app\Academy\DidacticPlan::class => \App\Policies\DidacticPlanPolicy::class,
        \App\Models\app\Academy\Lms\LmsMediaLibrary::class => \App\Policies\LmsMediaPolicy::class,
        \App\Models\app\Inicial\Eiplanningwk::class => \App\Policies\EiplanningwkPolicy::class,
        \App\Models\app\Inicial\Eiplanningwsummary::class => \App\Policies\EiplanningwsummaryPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Definir gates si es necesario
        // Gate::define('manage-polls', function ($user) {
        //     return true; // Por ahora permitir a todos
        // });

        Gate::define('viewPulse', function ($user) {
            return $user->isAdminOrDiagnostic();
        });

        // PLAN-ASISTENCIA-001: la única forma de acceder al módulo es
        // is_attendance = 1. Ser administrador NO concede acceso por sí solo;
        // debe marcarse explícitamente el flag desde Admin > Usuarios.
        Gate::define('manage-attendance', function (User $user): bool {
            return $user->isAttendance();
        });
    }
}
