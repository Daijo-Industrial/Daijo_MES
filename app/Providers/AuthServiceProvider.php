<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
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
        \App\Models\SpWorkOrder::class => \App\Policies\SpWorkOrderPolicy::class,
        \App\Models\FirstPieceInspection::class => \App\Policies\FirstPieceInspectionPolicy::class,
        \App\Models\IpqcInspection::class => \App\Policies\IpqcInspectionPolicy::class,
        \App\Models\SecondProcessReport::class => \App\Policies\SecondProcessReportPolicy::class,
        \App\Models\Inspection\InspectionReport::class => \App\Policies\InspectionReportPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::before(function ($user, $ability) {
            if ($user->hasRole('SUPER-ADMIN')) {
                return true;
            }

            if ($user->hasPermission($ability)) {
                return true;
            }
        });

        Gate::define('manage-users-roles', function ($user) {
            return $user->hasPermission('manage-users-roles') || $user->hasRoleAccess('SUPER-ADMIN');
        });

        Gate::define('manage-branches-departments', function ($user) {
            return $user->hasPermission('manage-branches-departments') || $user->hasRoleAccess('SUPER-ADMIN');
        });

        Gate::define('view-admin-links', function ($user) {
            return $user->hasPermission('view-admin-links');
        });

        Gate::define('view-workshop-links', function ($user) {
            return $user->hasPermission('view-workshop-links');
        });

        Gate::define('view-warehouse-links', function ($user) {
            return $user->hasPermission('view-warehouse-links');
        });

        Gate::define('view-operator-links', function ($user) {
            return $user->hasPermission('view-operator-links');
        });

        Gate::define('view-pe-links', function ($user) {
            return $user->hasPermission('view-pe-links');
        });

        Gate::define('view-store-links', function ($user) {
            return $user->hasPermission('view-store-links');
        });

        Gate::define('view-ppic-links', function ($user) {
            return $user->hasPermission('view-ppic-links');
        });

        Gate::define('view-maintenance-links', function ($user) {
            return $user->hasPermission('view-maintenance-links');
        });

        // Second Process Feature Gates (per-ability for Policy-backed modules)
        foreach ([
            'second-process-work-orders.view',
            'second-process-work-orders.create',
            'second-process-work-orders.update',
            'second-process-work-orders.release',
            'second-process-work-orders.revert',
            'second-process-work-orders.delete',
            'second-process-first-piece.view',
            'second-process-first-piece.create',
            'second-process-first-piece.update',
            'second-process-first-piece.delete',
            'second-process-first-piece.sign',
            'second-process-ipqc.view',
            'second-process-ipqc.create',
            'second-process-ipqc.update',
            'second-process-ipqc.delete',
            'second-process-reports.view',
            'second-process-reports.create',
            'second-process-reports.update',
            'second-process-reports.delete',
            'second-process-reports.sign',
            'second-process-reports.reject',
            'second-process-dashboard',
            'second-process-sessions',
            'second-process-approvals',
            'second-process-analytics',
            'second-process-defects',
        ] as $permission) {
            Gate::define($permission, fn ($user) => $user->hasPermission($permission));
        }

        Gate::define('second-process-defect-manager', fn ($user) => Gate::forUser($user)->allows('second-process-defects'));

        // Legacy compatibility gates for Second Process
        Gate::define('view-second-process-links', fn ($user) => Gate::forUser($user)->allows('second-process-work-orders.view'));
        Gate::define('view-second-process-ops', fn ($user) => Gate::forUser($user)->allows('second-process-dashboard') || Gate::forUser($user)->allows('second-process-sessions'));
        Gate::define('approve-sp-sessions', fn ($user) => Gate::forUser($user)->allows('second-process-approvals'));

        Gate::define('execute-qc-inspections', function ($user) {
            return $user->hasPermission('execute-qc-inspections');
        });

        Gate::define('ipqc-daily-report', function ($user) {
            return $user->hasPermission('ipqc-daily-report');
        });

        Gate::define('view-assembly-process-links', function ($user) {
            return $user->hasPermission('view-assembly-process-links');
        });

        Gate::define('assembly.plans.manage', fn ($user) => $user->hasPermission('assembly.plans.manage'));
        Gate::define('assembly.reports.view', fn ($user) => $user->hasPermission('assembly.reports.view'));
        Gate::define('assembly.reports.create', fn ($user) => $user->hasPermission('assembly.reports.create'));
        Gate::define('assembly.reports.submit', fn ($user) => $user->hasPermission('assembly.reports.submit'));
        Gate::define('assembly.reports.approve', fn ($user) => $user->hasPermission('assembly.reports.approve'));
        Gate::define('assembly.operators.manage', fn ($user) => $user->hasPermission('assembly.operators.manage'));

        Gate::define('view-business-links', function ($user) {
            return $user->hasPermission('view-business-links');
        });

        Gate::define('view-production-links', function ($user) {
            return $user->hasPermission('view-production-links');
        });

        Gate::define('view-quality-links', function ($user) {
            return $user->hasPermission('view-quality-links');
        });
    }
}
