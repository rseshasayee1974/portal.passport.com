<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    protected AdminService $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * Retrieve list of audit logs.
     */
    public function index(): JsonResponse
    {
        $logs = $this->adminService->getAuditLogs();
        return response()->json([
            'status' => true,
            'data' => AuditLogResource::collection($logs)
        ]);
    }
}
