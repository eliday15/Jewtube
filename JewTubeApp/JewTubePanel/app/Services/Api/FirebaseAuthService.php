<?php

namespace App\Services\Api;

class FirebaseAuthService extends FirebaseAuthRestService
{
    // This class now extends FirebaseAuthRestService which uses REST API
    // No gRPC or Kreait/Firebase SDK required!
    
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get users with display name and email from Firebase Auth (with caching)
     */
    public function getUsers(): array
    {
        // Try to get from cache first
        $cacheKey = 'firebase_users_list';
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }
        
        // Fetch ALL users without any limit
        $allUsers = [];
        $pageToken = null;
        $iteration = 0;
        $maxIterations = 100; // Safety limit to prevent infinite loops
        
        do {
            $iteration++;
            $result = $this->listUsers(1000, $pageToken); // Fetch 1000 at a time
            $users = $result['users'] ?? [];
            
            // Log progress for debugging
            \Log::info("Firebase Auth fetch iteration {$iteration}: Got " . count($users) . " users, nextPageToken: " . ($result['nextPageToken'] ?? 'null'));
            
            // Break if no users returned
            if (empty($users)) {
                \Log::warning("No users returned in iteration {$iteration}, stopping pagination");
                break;
            }
            
            foreach ($users as $user) {
                // Add ALL users - don't filter by email
                // Convert to object-like format for compatibility
                $allUsers[] = (object)[
                    'uid' => $user['localId'] ?? $user['uid'] ?? '',
                    'email' => $user['email'] ?? '',
                    'displayName' => $user['displayName'] ?? $user['email'] ?? 'User', // Fallback to "User" if no name or email
                    'photoUrl' => $user['photoUrl'] ?? $user['photoURL'] ?? '',
                    'disabled' => $user['disabled'] ?? false,
                    'emailVerified' => $user['emailVerified'] ?? false,
                ];
            }
            
            $pageToken = $result['nextPageToken'] ?? null;
            
            // Safety check
            if ($iteration >= $maxIterations) {
                \Log::error("Reached maximum iterations ({$maxIterations}) while fetching users. Total fetched: " . count($allUsers));
                break;
            }
            
        } while ($pageToken); // Continue until no more pages
        
        \Log::info("Total users fetched: " . count($allUsers) . " in {$iteration} iterations");
        
        // Cache the results for 5 minutes
        \Illuminate\Support\Facades\Cache::put($cacheKey, $allUsers, 300);
        
        return $allUsers;
    }

    /**
     * Get user raw data from parent
     */
    public function getUser(string $uid): ?array
    {
        return parent::getUser($uid);
    }
    
    /**
     * Clear user cache
     */
    public function clearCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('firebase_users_list');
        \Illuminate\Support\Facades\Cache::forget('firebase_user_count');
    }
    
    /**
     * Get user as object (for compatibility with existing code)
     */
    public function getUserObject(string $uid): ?object
    {
        $user = $this->getUser($uid);
        if ($user) {
            // Create metadata object
            $metadata = (object)[
                'createdAt' => isset($user['createdAt']) ? new \DateTime('@' . ($user['createdAt'] / 1000)) : null,
                'lastLoginAt' => isset($user['lastLoginAt']) ? new \DateTime('@' . ($user['lastLoginAt'] / 1000)) : null,
            ];
            
            return (object)[
                'uid' => $user['localId'] ?? $uid,
                'email' => $user['email'] ?? '',
                'displayName' => $user['displayName'] ?? '',
                'photoUrl' => $user['photoUrl'] ?? '',
                'phoneNumber' => $user['phoneNumber'] ?? null,
                'disabled' => $user['disabled'] ?? false,
                'emailVerified' => $user['emailVerified'] ?? false,
                'metadata' => $metadata
            ];
        }
        return null;
    }
}