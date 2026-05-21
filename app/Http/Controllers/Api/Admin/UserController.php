<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Requests\AssignRoleRequest;
use App\Http\Resources\UserResource;
use App\Services\AdminService;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected AdminService $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * List all users with their application mappings.
     */
    public function index(): JsonResponse
    {
        $users = $this->adminService->getAllUsers();
        return response()->json([
            'status' => true,
            'data' => UserResource::collection($users)
        ]);
    }

    /**
     * Create a new SSO User.
     */
    public function store(UserRequest $request): JsonResponse
    {
        $user = $this->adminService->createUser($request->validated());
        return response()->json([
            'status' => true,
            'message' => 'User created successfully.',
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Get user details.
     */
    public function show(int $id): JsonResponse
    {
        $user = $this->adminService->getAllUsers()->firstWhere('id', $id);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found.'], 404);
        }
        return response()->json([
            'status' => true,
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update user details.
     */
    public function update(UserRequest $request, int $id): JsonResponse
    {
        $user = $this->adminService->updateUser($id, $request->validated());
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found or update failed.'], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'User updated successfully.',
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Delete user from SSO registry.
     */
    public function destroy(int $id): JsonResponse
    {
        $success = $this->adminService->deleteUser($id);
        if (!$success) {
            return response()->json(['status' => false, 'message' => 'User not found or delete failed.'], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully.'
        ]);
    }

    /**
     * Map a user to an application with a role.
     */
    public function assignRole(AssignRoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $status = $data['status'] ?? 'active';

        $success = $this->adminService->assignApplicationRole(
            $data['user_id'],
            $data['application_id'],
            $data['role'],
            $status
        );

        if (!$success) {
            return response()->json(['status' => false, 'message' => 'Failed to assign application role.'], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'Application access and role assigned successfully.'
        ]);
    }

    /**
     * Revoke application access.
     */
    public function removeAccess(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'application_id' => 'required|integer|exists:applications,id',
        ]);

        $success = $this->adminService->removeApplicationAccess(
            $request->input('user_id'),
            $request->input('application_id')
        );

        if (!$success) {
            return response()->json(['status' => false, 'message' => 'User does not have access to this application.'], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Application access revoked successfully.'
        ]);
    }

    /**
     * Get list of available system roles.
     */
    public function roles(): JsonResponse
    {
        $roles = Role::all();
        return response()->json([
            'status' => true,
            'data' => $roles
        ]);
    }
}
