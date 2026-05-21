<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use App\Models\UserApplication;

class ExternalUserController extends Controller
{
    protected AdminService $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * Fetch user details from external modomines API using a token.
     */
    public function fetch(Request $request): JsonResponse
    {
        $appId = $request->input('application_id');
        if (!$appId) {
            return response()->json([
                'status' => false,
                'message' => 'Application ID is required to fetch users.'
            ], 400);
        }

        $app = \App\Models\Application::find($appId);
        if (!$app || !$app->domain) {
            return response()->json([
                'status' => false,
                'message' => 'Selected application does not exist or has no domain configured.'
            ], 400);
        }

        $token = $app->description;
        if (empty($token)) {
            return response()->json([
                'status' => false,
                'message' => 'External API token (description) is not configured for this application.'
            ], 400);
        }

        $baseUrl = str_starts_with($app->domain, 'http') ? $app->domain : 'https://' . $app->domain;
        $apiUrl = "{$baseUrl}/api/getuserdetails?params={$token}";

        try {
            $headers = [
                'Accept' => 'application/json',
                'User-Agent' => 'Mozilla/5.0'
            ];

            $cookie = config('services.modomines.cookie');
            if (!empty($cookie)) {
                $headers['Cookie'] = 'PHPSESSID=' . $cookie;
            }

            $response = Http::withoutVerifying()->withHeaders($headers)
                ->get($apiUrl);

            if ($response->failed()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to fetch user details from external source.',
                    'external_status' => $response->status(),
                    'external_body' => $response->body(),
                ], $response->status());
            }

            $data = $response->json();
                
            return response()->json([
                'status' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error querying external user API: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import a user fetched from external API and map them to an application.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'name' => 'required|string',
            'phone' => 'nullable|string',
            'application_id' => 'required|integer|exists:applications,id',
            'status' => 'required|string|in:active,inactive',
            'api_user_id' => 'nullable|integer', // optional external API user identifier
        ]);

        $email = $request->input('email');
        $name = $request->input('name');
        $phone = $request->input('phone');
        $appId = $request->input('application_id');
        $status = $request->input('status');

        // 1. Find existing user
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found. Cannot import without an existing user.'
            ], 404);
        }

        // 2. Store mapping in user_applications table
        $apiUserId = $request->input('api_user_id');
        \App\Models\UserApplication::updateOrCreate(
            ['email_address' => $email, 'application_id' => $appId],
            ['phone' => $phone, 'status' => $status, 'api_user_id' => $apiUserId]
        );

        return response()->json([
            'status' => true,
            'message' => 'User imported and application access granted successfully.'
        ]);
    }
}