<?php

namespace App\Repositories\AuditLog;

use App\Models\AuditLog;
use App\Repositories\BaseRepository;

class AuditLogRepository extends BaseRepository implements AuditLogRepositoryInterface
{
    public function __construct(AuditLog $model)
    {
        parent::__construct($model);
    }

    public function log(?int $userId, string $action, string $moduleName, string $description, ?string $ipAddress): AuditLog
    {
        return $this->create([
            'user_id' => $userId,
            'action' => $action,
            'module_name' => $moduleName,
            'description' => $description,
            'ip_address' => $ipAddress
        ]);
    }
}
