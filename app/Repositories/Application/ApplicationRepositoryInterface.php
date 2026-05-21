<?php

namespace App\Repositories\Application;

use App\Models\Application;
use App\Repositories\BaseRepositoryInterface;

interface ApplicationRepositoryInterface extends BaseRepositoryInterface
{
    public function findByCode(string $appCode): ?Application;
}
