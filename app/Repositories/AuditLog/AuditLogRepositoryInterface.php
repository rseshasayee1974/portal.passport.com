<?php

namespace App\Repositories\AuditLog;

use App\Models\AuditLog;
use App\Repositories\BaseRepositoryInterface;

interface AuditLogRepositoryInterface extends BaseRepositoryInterface
{
    public function log(?int $userId, string $action, string $moduleName, string $description, ?string $ipAddress): AuditLog;
}
