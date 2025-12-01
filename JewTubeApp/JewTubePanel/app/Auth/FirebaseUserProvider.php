<?php

namespace App\Auth;

use App\Models\PlatformUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Kreait\Firebase\Exception\AuthException;

class FirebaseUserProvider implements UserProvider
{
    protected $firebaseAuth;
    protected $model;

    public function __construct(FirebaseAuth $firebaseAuth, $model)
    {
        $this->firebaseAuth = $firebaseAuth;
        $this->model = $model;
    }

    public function retrieveById($identifier)
    {
        try {
            $firebaseUser = $this->firebaseAuth->getUser($identifier);

            // Find user by Firebase UID first
            $user = PlatformUser::where('firebase_uid', $identifier)->first();

            // If not found, try to find by email (user might exist from migration)
            if (!$user && $firebaseUser->email) {
                $user = PlatformUser::where('email', $firebaseUser->email)->first();

                // Update Firebase UID if user exists but has null/different UID
                if ($user) {
                    $user->firebase_uid = $identifier;
                    $user->save();
                }
            }

            // Create new user if still not found
            if (!$user) {
                $user = PlatformUser::create([
                    'firebase_uid' => $identifier,
                    'email' => $firebaseUser->email,
                    'display_name' => $firebaseUser->displayName ?? $firebaseUser->email,
                    'photo_url' => $firebaseUser->photoUrl ?? null,
                    'email_verified_at' => $firebaseUser->emailVerified ? now() : null,
                ]);
            }

            return $user;
        } catch (AuthException $e) {
            return null;
        } catch (\Exception $e) {
            \Log::error('Error in FirebaseUserProvider::retrieveById: ' . $e->getMessage());
            return null;
        }
    }

    public function retrieveByToken($identifier, $token)
    {
        // Not applicable for Firebase
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token)
    {
        // Not applicable for Firebase
    }

    public function retrieveByCredentials(array $credentials)
    {
        if (isset($credentials['idToken'])) {
            try {
                $verifiedIdToken = $this->firebaseAuth->verifyIdToken($credentials['idToken']);
                $uid = $verifiedIdToken->claims()->get('sub');
                return $this->retrieveById($uid);
            } catch (AuthException $e) {
                return null;
            }
        }

        if (isset($credentials['email'])) {
            try {
                $firebaseUser = $this->firebaseAuth->getUserByEmail($credentials['email']);

                // Find user by Firebase UID first
                $user = PlatformUser::where('firebase_uid', $firebaseUser->uid)->first();

                // If not found, try to find by email (user might exist from migration)
                if (!$user) {
                    $user = PlatformUser::where('email', $firebaseUser->email)->first();

                    // Update Firebase UID if user exists but has null/different UID
                    if ($user) {
                        $user->firebase_uid = $firebaseUser->uid;
                        $user->save();
                    }
                }

                // Create new user if still not found
                if (!$user) {
                    $user = PlatformUser::create([
                        'firebase_uid' => $firebaseUser->uid,
                        'email' => $firebaseUser->email,
                        'display_name' => $firebaseUser->displayName ?? $firebaseUser->email,
                        'photo_url' => $firebaseUser->photoUrl ?? null,
                        'email_verified_at' => $firebaseUser->emailVerified ? now() : null,
                    ]);
                }

                return $user;
            } catch (AuthException $e) {
                return null;
            } catch (\Exception $e) {
                \Log::error('Error in FirebaseUserProvider::retrieveByCredentials: ' . $e->getMessage());
                return null;
            }
        }

        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        // Firebase handles credential validation
        return true;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false)
    {
        // Not applicable for Firebase
    }
}