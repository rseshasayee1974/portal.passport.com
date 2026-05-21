<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'phone', 'status', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Applications mapped to this user.
     */
    public function applications()
    {
        return $this->belongsToMany(Application::class, 'user_applications', 'email_address', 'application_id', 'email', 'id')
                    ->withPivot('role', 'status')
                    ->withTimestamps();
    }

    /**
     * User sessions for SSO tracking.
     */
    public function sessions()
    {
        return $this->hasMany(UserSession::class);
    }

    /**
     * Audit logs created by this user.
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Check if user has specific role in a given application.
     */
    public function hasRoleInApplication(string $role, string $appCode): bool
    {
        return $this->applications()
            ->where('app_code', $appCode)
            ->where('user_applications.status', 'active')
            ->where('user_applications.role', $role)
            ->exists();
    }

    /**
     * Check if user has specific permission in a given application.
     */
    public function hasPermissionInApplication(string $permission, string $appCode): bool
    {
        $appAccess = $this->applications()
            ->where('app_code', $appCode)
            ->where('user_applications.status', 'active')
            ->first();

        if (!$appAccess) {
            return false;
        }

        $userRole = $appAccess->pivot->role;

        // superadmin or admin has all permissions
        if ($userRole === 'superadmin' || $userRole === 'admin') {
            return true;
        }

        $roleModel = Role::where('role_name', $userRole)->first();
        if (!$roleModel) {
            return false;
        }

        return $roleModel->permissions()->where('permission_name', $permission)->exists();
    }
}
