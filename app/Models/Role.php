<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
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

    /**
     * Return all signature slots configured for this role across MES domains.
     */
    public function signingCapabilities(): array
    {
        $roleName = strtoupper(trim($this->name));
        $mappings = config('roles.signature_mapping', []);
        $capabilities = [];

        foreach ($mappings as $domain => $slots) {
            foreach ($slots as $slot => $allowedRoles) {
                $normalized = array_map(fn ($r) => strtoupper(trim($r)), $allowedRoles);
                if (in_array($roleName, $normalized, true)) {
                    $capabilities[] = "{$domain}: {$slot}";
                }
            }
        }

        return $capabilities;
    }
}
