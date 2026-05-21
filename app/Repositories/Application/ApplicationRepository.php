<?php

namespace App\Repositories\Application;

use App\Models\Application;
use App\Repositories\BaseRepository;

class ApplicationRepository extends BaseRepository implements ApplicationRepositoryInterface
{
    public function __construct(Application $model)
    {
        parent::__construct($model);
    }

    public function findByCode(string $appCode): ?Application
    {
        return Application::where('app_code', $appCode)->first();
    }
}
