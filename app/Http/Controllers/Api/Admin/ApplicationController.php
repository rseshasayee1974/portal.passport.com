<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class ApplicationController extends Controller
{
    protected AdminService $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * List all applications.
     */
    public function index(): JsonResponse
    {
        $apps = $this->adminService->getAllApplications();
        return response()->json([
            'status' => true,
            'data' => ApplicationResource::collection($apps)
        ]);
    }

    /**
     * Register a new application.
     */
    public function store(ApplicationRequest $request): JsonResponse
    {
        $app = $this->adminService->createApplication($request->validated());
        return response()->json([
            'status' => true,
            'message' => 'Application registered successfully.',
            'data' => new ApplicationResource($app)
        ], 201);
    }

    /**
     * Show application details.
     */
    public function show(int $id): JsonResponse
    {
        $app = $this->adminService->getAllApplications()->firstWhere('id', $id);
        if (!$app) {
            return response()->json(['status' => false, 'message' => 'Application not found.'], 404);
        }
        return response()->json([
            'status' => true,
            'data' => new ApplicationResource($app)
        ]);
    }

    /**
     * Update application configurations.
     */
    public function update(ApplicationRequest $request, int $id): JsonResponse
    {
        $app = $this->adminService->updateApplication($id, $request->validated());
        if (!$app) {
            return response()->json(['status' => false, 'message' => 'Application not found or update failed.'], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Application updated successfully.',
            'data' => new ApplicationResource($app)
        ]);
    }

    /**
     * Delete an application.
     */
    public function destroy(int $id): JsonResponse
    {
        $success = $this->adminService->deleteApplication($id);
        if (!$success) {
            return response()->json(['status' => false, 'message' => 'Application not found or delete failed.'], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Application deleted successfully.'
        ]);
    }
}
