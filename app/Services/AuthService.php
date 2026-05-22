<?php

namespace App\Services;

use App\Repositories\User\UserRepositoryInterface;
use App\Repositories\UserSession\UserSessionRepositoryInterface;
use App\Repositories\AuditLog\AuditLogRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class AuthService
{
    protected UserRepositoryInterface $userRepo;
    protected UserSessionRepositoryInterface $sessionRepo;
    protected AuditLogRepositoryInterface $auditRepo;

    public function __construct(
        UserRepositoryInterface $userRepo,
        UserSessionRepositoryInterface $sessionRepo,
        AuditLogRepositoryInterface $auditRepo
    ) {
        $this->userRepo = $userRepo;
        $this->sessionRepo = $sessionRepo;
        $this->auditRepo = $auditRepo;
    }

    /**
     * Authenticate user, issue token, log session and audit info.
     */
    public function login(string $email, string $password, ?string $appCode = null, ?string $ipAddress = null, ?string $userAgent = null): ?array
    {
        $user = $this->userRepo->findByEmail($email);

        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }

        if ($user->status !== 'active') {
            throw new \Exception('User account is inactive.');
        }

        // Check app access if code supplied
        if ($appCode) {
            $hasAccess = $user->applications()
                ->where('app_code', $appCode)
                ->where('user_applications.status', 'active')
                ->exists();

            if (!$hasAccess) {
                throw new \Exception('User does not have access to this application.');
            }
        }

        // Generate Passport Token
        $tokenResult = $user->createToken('SSO Token');
        $token = $tokenResult->accessToken;

        // Save custom session
        $this->sessionRepo->create([
            'user_id' => $user->id,
            'session_token' => $token,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'login_at' => now(),
            'status' => 'active'
        ]);

        // Audit Log
        $appInfo = $appCode ? " via {$appCode}" : "";
        $this->auditRepo->log(
            $user->id,
            'Login',
            'Auth',
            "User logged in successfully{$appInfo}.",
            $ipAddress
        );

        // Update last login
        $user->update(['last_login_at' => now()]);

        // Fetch user apps mapping
        $apps = DB::table('user_applications')
            ->join('applications', 'applications.id', '=', 'user_applications.application_id')
            ->where('user_applications.email_address', $user->email)
            ->select(
                'applications.id as application_id',
                'applications.app_name',
                'applications.app_code',
                'applications.domain',
                'user_applications.role',
                'user_applications.status'
            )
            ->get();

        return [
            'token' => $token,
            'user' => $user,
            'applications' => $apps
        ];
    }

    /**
     * Log user out, revoke token and sessions.
     */
    public function logout(User $user, ?string $token = null, ?string $ipAddress = null): bool
    {
        if ($token) {
            $this->sessionRepo->revokeSession($token);
        } else {
            $this->sessionRepo->revokeAllUserSessions($user->id);
        }

        // Revoke current Passport access token
        $user->token()->revoke();

        $this->auditRepo->log(
            $user->id,
            'Logout',
            'Auth',
            'User logged out and token was revoked.',
            $ipAddress
        );

        return true;
    }
}
