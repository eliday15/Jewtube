<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use App\Models\PlatformUser;

/**
 * Middleware to authenticate API requests using Firebase ID tokens
 * Used by Flutter mobile app for stateless API authentication
 */
class AuthenticateFirebaseToken
{
    protected $firebaseAuth;

    public function __construct(FirebaseAuth $firebaseAuth)
    {
        $this->firebaseAuth = $firebaseAuth;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the Authorization header
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid Authorization header',
                'error' => 'UNAUTHORIZED'
            ], 401);
        }

        // Extract the token
        $idToken = substr($authHeader, 7); // Remove "Bearer " prefix

        try {
            // Verify the Firebase ID token
            $verifiedIdToken = $this->firebaseAuth->verifyIdToken($idToken);
            $uid = $verifiedIdToken->claims()->get('sub');

            // Get the Firebase user details
            $firebaseUser = $this->firebaseAuth->getUser($uid);

            // Find or create user in MySQL database
            $user = PlatformUser::where('firebase_uid', $uid)->first();

            // If not found by UID, try by email
            if (!$user && $firebaseUser->email) {
                $user = PlatformUser::where('email', $firebaseUser->email)->first();

                // Update Firebase UID if user exists
                if ($user) {
                    $user->firebase_uid = $uid;
                    $user->save();
                }
            }

            // Create new user if doesn't exist
            if (!$user) {
                $user = PlatformUser::create([
                    'firebase_uid' => $uid,
                    'email' => $firebaseUser->email,
                    'display_name' => $firebaseUser->displayName ?? $firebaseUser->email,
                    'photo_url' => $firebaseUser->photoUrl ?? null,
                    'email_verified_at' => $firebaseUser->emailVerified ? now() : null,
                ]);
            }

            // Attach user to request for use in controllers
            $request->attributes->set('user', $user);
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

            return $next($request);

        } catch (\Kreait\Firebase\Exception\Auth\FailedToVerifyToken $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired Firebase token',
                'error' => 'INVALID_TOKEN'
            ], 401);
        } catch (\Exception $e) {
            \Log::error('Firebase token verification error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Authentication error',
                'error' => 'AUTH_ERROR'
            ], 500);
        }
    }
}
