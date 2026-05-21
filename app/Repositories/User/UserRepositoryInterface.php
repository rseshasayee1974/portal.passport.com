<?php

namespace App\Repositories\User;

use App\Models\User;
use App\Repositories\BaseRepositoryInterface;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    public function findByEmail(string $email): ?User;
    public function assignApplicationRole(int $userId, int $applicationId, string $role, string $status): bool;
    public function removeApplicationAccess(int $userId, int $applicationId): bool;
}
