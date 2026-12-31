<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, LogsActivity, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'zone_id',
        'branch_id',
        'api_token',
        'role_id',
        'permission_group_id',
        'is_active',
        'is_superuser',
        'allow_auto_login',
        'last_activity_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'sidebar_feature_modes' => 'array',
        'store_moulding_full_access' => 'boolean',
        'extra_sidebar_routes' => 'array',
        'blocked_sidebar_routes' => 'array',
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'is_superuser' => 'boolean',
        'allow_auto_login' => 'boolean',
        'last_activity_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['username', 'name', 'email', 'role_id', 'permission_group_id', 'branch_id', 'zone_id', 'is_active', 'is_superuser', 'allow_auto_login'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user');
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permissionGroup()
    {
        return $this->belongsTo(PermissionGroup::class);
    }

    public function sidebarFeatureIsReadOnly(string $feature): bool
    {
        return ! $this->isSuperuser() && ($this->sidebar_feature_modes[$feature] ?? null) === 'view';
    }

    public function blocksSidebarRoute(string $route): bool
    {
        return ! $this->isSuperuser() && in_array($route, $this->blocked_sidebar_routes ?? [], true);
    }

    public function isSuperuser(): bool
    {
        return (bool) $this->is_superuser;
    }

    public function canAutoLogin(): bool
    {
        return (bool) $this->is_active && (bool) $this->allow_auto_login && ! $this->isSuperuser();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function dailyItemCode()
    {
        return $this->hasMany(DailyItemCode::class);
    }

    public function jobs()
    {
        return $this->hasOne(MachineJob::class, 'user_id');
    }

    public function machineJob()
    {
        return $this->hasOne(MachineJob::class, 'user_id');
    }

    public function specification()
    {
        return $this->belongsTo(Specification::class);
    }

    public function hasRole($role)
    {
        return $this->role && strcasecmp($this->role->name, $role) === 0;
    }

    public function hasRoleAccess($requiredRole)
    {
        if ($this->isSuperuser()) {
            return true;
        }

        if (! $this->role) {
            return false;
        }

        // Get the role hierarchy from config
        $roleHierarchy = config('roles.hierarchy');

        // Get the current user's role
        $userRole = $this->role->name;

        if (! isset($roleHierarchy[$userRole])) {
            return false;
        }

        // Check if the user's role is allowed to access the required role
        return in_array($requiredRole, $roleHierarchy[$userRole]);
    }

    public function hasPermission(string $permissionName): bool
    {
        if ($this->isSuperuser()) {
            return true;
        }

        if (! $this->permissionGroup) {
            return false;
        }

        return $this->permissionGroup->hasPermission($permissionName);
    }

    /**
     * Determine if user is authorized to sign for a specific signature role/slot in a given domain.
     */
    public function canSign(string $domain, string $role): bool
    {
        if ($this->isSuperuser()) {
            return true;
        }

        if (! $this->role) {
            return false;
        }

        $userRole = strtoupper(trim($this->role->name));
        $allowed = config("roles.signature_mapping.{$domain}.{$role}", []);

        $normalized = array_map(fn ($r) => strtoupper(trim($r)), $allowed);

        if (in_array($userRole, $normalized)) {
            return true;
        }

        // Check role hierarchy from config/roles.php
        $roleHierarchy = config('roles.hierarchy');
        if (isset($roleHierarchy[$userRole])) {
            foreach ($roleHierarchy[$userRole] as $inheritedRole) {
                if (in_array(strtoupper(trim($inheritedRole)), $normalized)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function zone()
    {
        return $this->belongsTo(MasterZone::class, 'zone_id');
    }

    public function zoneLogs()
    {
        return $this->hasMany(ZoneLog::class, 'zone_id', 'zone_id');
    }
}
