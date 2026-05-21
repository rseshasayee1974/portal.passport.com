<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckApplicationAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $appCode): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Check if user is mapped to application code with active status
        $hasAccess = $user->applications()
            ->where('app_code', $appCode)
            ->where('user_applications.status', 'active')
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized access to this application.'
            ], 403);
        }

        return $next($request);
    }
}
