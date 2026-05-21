<?php

namespace App\Services;

use App\Repositories\User\UserRepositoryInterface;
use App\Repositories\Application\ApplicationRepositoryInterface;
use App\Repositories\UserSession\UserSessionRepositoryInterface;
use App\Repositories\AuditLog\AuditLogRepositoryInterface;
use App\Models\User;
use App\Models\UserSession;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;

class AdminService
{
    protected UserRepositoryInterface $userRepo;
    protected ApplicationRepositoryInterface $appRepo;
    protected UserSessionRepositoryInterface $sessionRepo;
    protected AuditLogRepositoryInterface $auditRepo;

    public function __construct(
        UserRepositoryInterface $userRepo,
        ApplicationRepositoryInterface $appRepo,
        UserSessionRepositoryInterface $sessionRepo,
        AuditLogRepositoryInterface $auditRepo
    ) {
        $this->userRepo = $userRepo;
        $this->appRepo = $appRepo;
        $this->sessionRepo = $sessionRepo;
        $this->auditRepo = $auditRepo;
    }

    // Applications CRUD
    public function getAllApplications()
    {
        return $this->appRepo->all();
    }

    public function createApplication(array $data)
    {
        return $this->appRepo->create($data);
    }

    public function updateApplication(int $id, array $data)
    {
        $this->appRepo->update($id, $data);
        return $this->appRepo->find($id);
    }

    public function deleteApplication(int $id)
    {
        return $this->appRepo->delete($id);
    }

    // Users CRUD
    public function getAllUsers()
    {
        return User::with('applications')->get();
    }

    public function createUser(array $data)
    {
        $data['password'] = Hash::make($data['password']);
        return $this->userRepo->create($data);
    }

    public function updateUser(int $id, array $data)
    {
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $this->userRepo->update($id, $data);
        return $this->userRepo->find($id);
    }

    public function deleteUser(int $id)
    {
        return $this->userRepo->delete($id);
    }

    // User Application Mappings
    public function assignApplicationRole(int $userId, int $applicationId, string $role, string $status = 'active')
    {
        return $this->userRepo->assignApplicationRole($userId, $applicationId, $role, $status);
    }

    public function removeApplicationAccess(int $userId, int $applicationId)
    {
        return $this->userRepo->removeApplicationAccess($userId, $applicationId);
    }

    // Audit Logs
    public function getAuditLogs()
    {
        return AuditLog::with('user')->orderBy('created_at', 'desc')->get();
    }

    // User Sessions
    public function getActiveSessions()
    {
        return UserSession::with('user')->orderBy('login_at', 'desc')->get();
    }

    public function revokeSessionById(int $sessionId)
    {
        $session = UserSession::find($sessionId);
        if ($session) {
            $session->update([
                'status' => 'revoked',
                'logout_at' => now()
            ]);
            return true;
        }
        return false;
    }
}
