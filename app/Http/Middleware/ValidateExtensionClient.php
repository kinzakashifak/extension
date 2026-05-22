<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateExtensionClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedId = config('extension.chrome_extension_id');
        if ($expectedId !== '') {
            $extensionId = $request->header('X-Extension-Id', '');
            if (!hash_equals($expectedId, $extensionId)) {
                return response()->json([
                    'status' => false,
                    'error' => 'invalid_extension_client',
                    'message' => 'Unauthorized extension client.',
                ], 403);
            }
        }

        $minVersion = config('extension.min_extension_version', '1.0.0');
        $clientVersion = $request->header('X-Extension-Version', '0.0.0');
        if (version_compare($clientVersion, $minVersion, '<')) {
            return response()->json([
                'status' => false,
                'error' => 'extension_outdated',
                'message' => 'Extension update required.',
            ], 426);
        }

        $request->merge([
            'extension_client' => true,
            'extension_version' => $clientVersion,
        ]);

        return $next($request);
    }
}
