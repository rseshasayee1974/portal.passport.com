<?php

namespace App\Repositories\UserSession;

use App\Models\UserSession;
use App\Repositories\BaseRepository;

class UserSessionRepository extends BaseRepository implements UserSessionRepositoryInterface
{
    public function __construct(UserSession $model)
    {
        parent::__construct($model);
    }

    public function findByToken(string $token): ?UserSession
    {
        return UserSession::where('session_token', $token)->first();
    }

    public function revokeSession(string $token): bool
    {
        $session = $this->findByToken($token);
        if ($session) {
            return $session->update([
                'status' => 'revoked',
                'logout_at' => now()
            ]);
        }
        return false;
    }

    public function revokeAllUserSessions(int $userId): bool
    {
        return (bool) UserSession::where('user_id', $userId)
            ->where('status', 'active')
            ->update([
                'status' => 'revoked',
                'logout_at' => now()
            ]);
    }
}
