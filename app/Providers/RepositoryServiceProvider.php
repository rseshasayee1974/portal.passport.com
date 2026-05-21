<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\User\UserRepositoryInterface;
use App\Repositories\User\UserRepository;
use App\Repositories\Application\ApplicationRepositoryInterface;
use App\Repositories\Application\ApplicationRepository;
use App\Repositories\UserSession\UserSessionRepositoryInterface;
use App\Repositories\UserSession\UserSessionRepository;
use App\Repositories\AuditLog\AuditLogRepositoryInterface;
use App\Repositories\AuditLog\AuditLogRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(ApplicationRepositoryInterface::class, ApplicationRepository::class);
        $this->app->bind(UserSessionRepositoryInterface::class, UserSessionRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
