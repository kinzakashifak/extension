<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateProxyNodeToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('extension.proxy_node_token', '');
        if ($expected === '') {
            return response()->json([
                'status' => false,
                'message' => 'Proxy node authentication is not configured.',
            ], 503);
        }

        $provided = $request->header('X-Proxy-Node-Token', '');
        if (!hash_equals($expected, $provided)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid proxy node token.',
            ], 401);
        }

        return $next($request);
    }
}
