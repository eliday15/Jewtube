<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use App\Models\PlatformUser;

/**
 * Optional Firebase authentication middleware
 *
 * Unlike AuthenticateFirebaseToken, this middleware:
 * - Allows requests without authentication
 * - If a valid token is provided, attaches the user to the request
 * - If no token or invalid token, continues without user (guest mode)
 *
 * Use this for endpoints that work for both guests and authenticated users
 * (e.g., video listing - guests can browse, authenticated users get personalized content)
 */
class OptionalFirebaseAuth
{
    protected $firebaseAuth;

    public function __construct(FirebaseAuth $firebaseAuth)
    {
        $this->firebaseAuth = $firebaseAuth;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the Authorization header
        $authHeader = $request->header('Authorization');

        // If no auth header, continue as guest
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return $next($request);
        }

        // Extract the token
        $idToken = substr($authHeader, 7); // Remove "Bearer " prefix

        // If token is empty, continue as guest
        if (empty($idToken)) {
            return $next($request);
        }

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

        } catch (\Exception $e) {
            // Log token verification failures but continue as guest
            \Log::debug('Optional Firebase auth failed (continuing as guest): ' . $e->getMessage());
        }

        return $next($request);
    }
}
