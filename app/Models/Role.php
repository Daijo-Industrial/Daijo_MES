<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'permissions_configured',
    ];

    protected $casts = [
        'permissions_configured' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')->withTimestamps();
    }

    public function isProtected(): bool
    {
        return in_array(strtoupper(trim($this->name)), ['SUPER-ADMIN', 'ADMIN']);
    }

    public static function canonicalizePermissionName(string $permissionName): string
    {
        return match ($permissionName) {
            'view-second-process-work-orders', 'view-second-process-links', 'second-process-work-orders' => 'second-process-work-orders.view',
            'manage-sp-work-orders' => 'second-process-work-orders.update',
            'view-second-process-reports', 'second-process-reports' => 'second-process-reports.view',
            'manage-second-process-reports' => 'second-process-reports.update',
            'second-process-delete' => 'second-process-reports.delete',
            'view-second-process-approvals', 'approve-sp-sessions' => 'second-process-approvals',
            'view-second-process-first-piece', 'second-process-first-piece' => 'second-process-first-piece.view',
            'view-second-process-ipqc', 'second-process-ipqc' => 'second-process-ipqc.view',
            'view-second-process-dashboard', 'view-second-process-ops' => 'second-process-dashboard',
            'view-second-process-sessions' => 'second-process-sessions',
            'view-second-process-analytics' => 'second-process-analytics',
            'view-second-process-defects', 'manage-second-process-defects', 'second-process-defect-manager' => 'second-process-defects',
            default => $permissionName,
        };
    }

    public function hasPermission(string $permissionName): bool
    {
        if (strtoupper(trim($this->name)) === 'SUPER-ADMIN') {
            return true;
        }

        $canonical = self::canonicalizePermissionName($permissionName);

        if ($this->permissions_configured) {
            if (! $this->relationLoaded('permissions')) {
                $this->load('permissions');
            }

            return $this->permissions->contains('name', $canonical)
                || $this->permissions->contains('name', $permissionName);
        }

        return $this->defaultPermissionFallback($canonical);
    }

    public function syncPermissions(array $permissionIds): void
    {
        $this->permissions()->sync($permissionIds);
        $this->update(['permissions_configured' => true]);
    }

    public function givePermission(Permission|string $permission): void
    {
        $perm = is_string($permission)
            ? Permission::firstOrCreate(['name' => $permission], ['label' => $permission, 'group' => 'General'])
            : $permission;

        $this->permissions()->syncWithoutDetaching([$perm->id]);
        $this->update(['permissions_configured' => true]);
    }

    public function revokePermission(Permission|string $permission): void
    {
        $perm = is_string($permission)
            ? Permission::where('name', $permission)->first()
            : $permission;

        if ($perm) {
            $this->permissions()->detach($perm->id);
            $this->update(['permissions_configured' => true]);
        }
    }

    public function defaultPermissionFallback(string $permissionName): bool
    {
        $roleName = strtoupper(trim($this->name));
        if ($roleName === 'QC') {
            $roleName = 'QUALITY';
        }

        if ($roleName === 'SUPER-ADMIN') {
            return true;
        }

        // Canonical alias mapping for legacy permission names
        $canonicalPermission = self::canonicalizePermissionName($permissionName);

        $defaults = [
            'ADMIN' => [
                'view-admin-links',
                'manage-branches-departments',
                'view-workshop-links',
                'view-warehouse-links',
                'view-operator-links',
                'view-pe-links',
                'view-store-links',
                'view-ppic-links',
                'view-maintenance-links',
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
                'second-process-dashboard',
                'second-process-sessions',
                'second-process-approvals',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.delete',
                'second-process-reports.sign',
                'second-process-reports.reject',
                'second-process-analytics',
                'second-process-defects',
                'view-assembly-process-links',
                'view-business-links',
                'view-production-links',
                'view-quality-links',
                'execute-qc-inspections',
                'ipqc-daily-report',
            ],
            'WORKSHOP' => ['view-workshop-links'],
            'WAREHOUSE' => ['view-warehouse-links'],
            'OPERATOR' => ['view-operator-links'],
            'PE' => [
                'view-pe-links',
                'second-process-work-orders.view',
                'second-process-work-orders.create',
                'second-process-work-orders.update',
                'second-process-work-orders.release',
                'second-process-work-orders.revert',
                'second-process-work-orders.delete',
                'second-process-dashboard',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-analytics',
                'second-process-defects',
            ],
            'STORE' => ['view-store-links'],
            'PPIC' => [
                'view-ppic-links',
                'second-process-reports.view',
                'second-process-analytics',
            ],
            'MAINTENANCE' => ['view-maintenance-links'],
            'ASSEMBLY-PROCESS' => ['view-assembly-process-links'],
            'BUSINESS' => ['view-business-links'],
            'PRODUCTION' => [
                'view-production-links',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.sign',
                'second-process-dashboard',
                'second-process-sessions',
            ],
            'QUALITY' => [
                'view-quality-links',
                'execute-qc-inspections',
                'ipqc-daily-report',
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
                'second-process-reports.sign',
                'second-process-reports.reject',
                'second-process-dashboard',
                'second-process-defects',
            ],
            'CHECKER' => [
                'view-operator-links',
                'view-production-links',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.sign',
                'second-process-dashboard',
            ],
            'LEADER' => [
                'view-operator-links',
                'view-production-links',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.sign',
                'second-process-reports.reject',
                'second-process-dashboard',
                'second-process-work-orders.view',
                'second-process-work-orders.create',
                'second-process-work-orders.update',
                'second-process-work-orders.release',
                'second-process-work-orders.revert',
                'second-process-approvals',
                'second-process-sessions',
                'second-process-analytics',
                'second-process-defects',
            ],
            'SUPERVISOR' => [
                'view-operator-links',
                'view-production-links',
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.delete',
                'second-process-reports.sign',
                'second-process-reports.reject',
                'second-process-dashboard',
                'second-process-work-orders.view',
                'second-process-work-orders.create',
                'second-process-work-orders.update',
                'second-process-work-orders.release',
                'second-process-work-orders.revert',
                'second-process-work-orders.delete',
                'second-process-approvals',
                'second-process-sessions',
                'second-process-analytics',
                'second-process-defects',
            ],
        ];

        return isset($defaults[$roleName]) && (
            in_array($canonicalPermission, $defaults[$roleName], true) ||
            in_array($permissionName, $defaults[$roleName], true)
        );
    }
}
