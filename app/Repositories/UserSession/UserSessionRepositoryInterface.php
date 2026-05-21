<?php

namespace App\Repositories\UserSession;

use App\Models\UserSession;
use App\Repositories\BaseRepositoryInterface;

interface UserSessionRepositoryInterface extends BaseRepositoryInterface
{
    public function findByToken(string $token): ?UserSession;
    public function revokeSession(string $token): bool;
    public function revokeAllUserSessions(int $userId): bool;
}
