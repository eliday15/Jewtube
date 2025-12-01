<?php

/**
 * Webhook endpoint to receive cookies from KVM VPS
 * Deploy this as a route in your Laravel application
 */

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;

class CookiesSyncController extends Controller
{
    /**
     * Receive and update cookies from KVM VPS
     * POST /api/sync-cookies
     */
    public function syncCookies(Request $request)
    {
        // Validate the request has proper authentication
        $secret = $request->header('X-Sync-Secret');
        if ($secret !== env('COOKIES_SYNC_SECRET', 'your-secure-secret-here')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Get cookies content
        $cookiesContent = $request->input('cookies');
        if (empty($cookiesContent)) {
            return response()->json(['error' => 'No cookies provided'], 400);
        }

        // Decode if base64 encoded
        if ($request->input('encoded', false)) {
            $cookiesContent = base64_decode($cookiesContent);
        }

        // Save to the Commands directory
        $path = base_path('app/Console/Commands/cookies.txt');
        
        try {
            file_put_contents($path, $cookiesContent);
            chmod($path, 0600);
            
            return response()->json([
                'success' => true,
                'message' => 'Cookies updated successfully',
                'timestamp' => now()->toIso8601String()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to save cookies',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}