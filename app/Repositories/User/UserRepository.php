<?php

namespace App\Repositories\User;

use App\Models\User;
use App\Models\UserApplication;
use App\Repositories\BaseRepository;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function assignApplicationRole(int $userId, int $applicationId, string $role, string $status = 'active'): bool
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        $existing = UserApplication::where('email_address', $user->email)
            ->where('application_id', $applicationId)
            ->first();

        if ($existing) {
            return $existing->update([
                'role' => $role,
                'status' => $status,
                'phone' => $user->phone,
            ]);
        }

        UserApplication::create([
            'email_address' => $user->email,
            'phone' => $user->phone,
            'application_id' => $applicationId,
            'role' => $role,
            'status' => $status
        ]);

        return true;
    }

    public function removeApplicationAccess(int $userId, int $applicationId): bool
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }
        return (bool) UserApplication::where('email_address', $user->email)
            ->where('application_id', $applicationId)
            ->delete();
    }
}
