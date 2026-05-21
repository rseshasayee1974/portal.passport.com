<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParseQueryToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->headers->has('Authorization')) {
            $token = $request->query('params') ?? $request->query('token');
            if ($token) {
                $request->headers->set('Authorization', 'Bearer ' . $token);
                $request->server->set('HTTP_AUTHORIZATION', 'Bearer ' . $token);
            }
        }

        return $next($request);
    }
}
