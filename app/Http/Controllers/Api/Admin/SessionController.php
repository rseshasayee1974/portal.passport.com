<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserSessionResource;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class SessionController extends Controller
{
    protected AdminService $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * Retrieve all active SSO sessions.
     */
    public function index(): JsonResponse
    {
        $sessions = $this->adminService->getActiveSessions();
        return response()->json([
            'status' => true,
            'data' => UserSessionResource::collection($sessions)
        ]);
    }

    /**
     * Terminate/revoke an SSO user session.
     */
    public function revoke(int $id): JsonResponse
    {
        $success = $this->adminService->revokeSessionById($id);
        if (!$success) {
            return response()->json(['status' => false, 'message' => 'Session not found.'], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Session revoked successfully.'
        ]);
    }
}
