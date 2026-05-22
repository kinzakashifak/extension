<?php

namespace App\Http\Middleware;

use App\Models\Option;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateMonitoringToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        
        if (empty($token)) {
            return response()->json([
                'message' => 'Unauthorized - Bearer token required',
                'error' => 'missing_token'
            ], 401);
        }

        if (!$this->validateToken($token)) {
            return response()->json([
                'message' => 'Unauthorized - Invalid token',
                'error' => 'invalid_token'
            ], 401);
        }

        return $next($request);
    }

    protected function validateToken(string $token): bool
    {
        $savedToken = Option::where('key', 'monitor_api_token')->first()?->value;
        
        return !empty($savedToken) && hash_equals($savedToken, $token);
    }
}
