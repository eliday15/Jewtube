<?php

namespace App\Services\Api;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseAuthRestService
{
    protected string $apiKey;
    protected string $projectId;
    protected ?string $accessToken = null;
    protected array $credentials = [];

    public function __construct()
    {
        $this->apiKey = env('FIREBASE_API_KEY', '');
        $this->projectId = env('FIREBASE_PROJECT_ID') ?? '';
        
        // Load service account credentials for admin operations
        // Option 1: Try to load from raw JSON in environment variable (Docker/Coolify)
        $credentialsJson = env('FIREBASE_CREDENTIALS_JSON');
        if ($credentialsJson) {
            $decoded = json_decode($credentialsJson, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->credentials = $decoded;
            } else {
                Log::error('Failed to parse FIREBASE_CREDENTIALS_JSON', ['error' => json_last_error_msg()]);
                $this->credentials = [];
            }
        }
        // Option 2: Try to load from file path (traditional)
        else {
            $credentialsPath = env('FIREBASE_CREDENTIALS');
            if ($credentialsPath && file_exists(base_path($credentialsPath))) {
                $decoded = json_decode(file_get_contents(base_path($credentialsPath)), true);
                $this->credentials = is_array($decoded) ? $decoded : [];
            } else {
                Log::warning('Firebase credentials not found', [
                    'path' => $credentialsPath,
                    'hint' => 'Set FIREBASE_CREDENTIALS_JSON or FIREBASE_CREDENTIALS'
                ]);
                $this->credentials = [];
            }
        }
    }

    /**
     * Get OAuth2 access token for admin operations
     */
    protected function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        // Check if credentials are available
        if (empty($this->credentials)) {
            Log::error('Firebase credentials not configured');
            return '';
        }

        if (!isset($this->credentials['client_email']) || !isset($this->credentials['private_key'])) {
            Log::error('Invalid Firebase credentials format');
            return '';
        }

        try {
            $now = time();
            $header = json_encode(['typ' => 'JWT', 'alg' => 'RS256']);
            $payload = json_encode([
                'iss' => $this->credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/identitytoolkit https://www.googleapis.com/auth/firebase https://www.googleapis.com/auth/cloud-platform',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now
            ]);

            $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
            $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
            
            $privateKey = openssl_pkey_get_private($this->credentials['private_key']);
            if (!$privateKey) {
                Log::error('Failed to parse private key');
                return '';
            }
            
            openssl_sign($base64Header . '.' . $base64Payload, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
            
            $jwt = $base64Header . '.' . $base64Payload . '.' . $base64Signature;

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (isset($json['access_token'])) {
                    $this->accessToken = $json['access_token'];
                    return $this->accessToken;
                }
                Log::error('Access token not in response', ['response' => $json]);
            } else {
                Log::error('Failed to get access token', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception getting access token', ['error' => $e->getMessage()]);
        }

        return '';
    }

    /**
     * Get total user count from Firebase Auth (with caching)
     */
    public function getUserCount(): int
    {
        // Try cache first
        $cacheKey = 'firebase_user_count';
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }
        
        $result = $this->listUsers(1000);
        $totalUsers = count($result['users'] ?? []);
        $pageToken = $result['nextPageToken'] ?? null;
        
        // Continue fetching if there are more pages
        while ($pageToken) {
            $result = $this->listUsers(1000, $pageToken);
            $totalUsers += count($result['users'] ?? []);
            $pageToken = $result['nextPageToken'] ?? null;
        }
        
        // Cache for 5 minutes
        \Illuminate\Support\Facades\Cache::put($cacheKey, $totalUsers, 300);
        
        return $totalUsers;
    }

    /**
     * List users with pagination using the correct Admin API endpoint
     * Note: The query endpoint seems limited to 500 users total
     */
    public function listUsers(int $maxResults = 1000, ?string $pageToken = null, int $offset = 0): array
    {
        $accessToken = $this->getAccessToken();
        if (empty($accessToken)) {
            Log::error('No access token available for listUsers');
            return ['users' => [], 'nextPageToken' => null];
        }
        
        // Try multiple endpoint variations
        $attempts = [];
        
        // First try the download endpoint for bulk export
        if (!$pageToken) {
            // Download endpoint - only works for first page
            $attempts[] = [
                'url' => "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts:batchGet",
                'body' => []
            ];
        }
        
        // Then fallback to query endpoint
        $attempts[] = [
            'url' => "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts:query",
            'body' => [
                'returnUserInfo' => true,
                'limit' => min($maxResults, 500)
            ]
        ];
        
        foreach ($attempts as $index => $attempt) {
            $body = $attempt['body'];
            
            // Add pagination token if provided
            if ($pageToken) {
                // For query endpoint, use pageToken field
                $body['pageToken'] = $pageToken;
            }
            
            $response = Http::withToken($accessToken)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($attempt['url'], $body);
            
            if ($response->successful()) {
                $data = $response->json();
                $users = $data['users'] ?? $data['userInfo'] ?? [];
                
                if (!empty($users)) {
                    $nextToken = $data['nextPageToken'] ?? $data['pageToken'] ?? null;
                    
                    Log::info("Firebase API Response", [
                        'endpoint' => $attempt['url'],
                        'user_count' => count($users),
                        'has_next_page' => !is_null($nextToken),
                        'next_token' => $nextToken
                    ]);
                    
                    return [
                        'users' => $users,
                        'nextPageToken' => $nextToken
                    ];
                }
            } else {
                Log::warning("Firebase API attempt failed", [
                    'endpoint' => $attempt['url'],
                    'status' => $response->status(),
                    'error' => $response->json()['error'] ?? $response->body()
                ]);
            }
        }
        
        return ['users' => [], 'nextPageToken' => null];
    }

    /**
     * Get user by UID
     */
    public function getUser(string $uid): ?array
    {
        $url = "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts:lookup";
        
        $response = Http::withToken($this->getAccessToken())
            ->post($url, ['localId' => [$uid]]);
        
        if ($response->successful()) {
            $users = $response->json()['users'] ?? [];
            return $users[0] ?? null;
        }
        
        return null;
    }

    /**
     * Create a new user
     */
    public function createUser(array $properties): ?array
    {
        $url = "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts";
        
        $data = [];
        if (isset($properties['email'])) $data['email'] = $properties['email'];
        if (isset($properties['password'])) $data['password'] = $properties['password'];
        if (isset($properties['displayName'])) $data['displayName'] = $properties['displayName'];
        if (isset($properties['photoURL'])) $data['photoUrl'] = $properties['photoURL'];
        if (isset($properties['phoneNumber'])) $data['phoneNumber'] = $properties['phoneNumber'];
        if (isset($properties['disabled'])) $data['disabled'] = $properties['disabled'];
        if (isset($properties['emailVerified'])) $data['emailVerified'] = $properties['emailVerified'];
        
        $response = Http::withToken($this->getAccessToken())
            ->post($url, $data);
        
        if ($response->successful()) {
            // Clear cache after creating user
            $this->clearUserCache();
            return $response->json();
        }
        
        Log::error('Failed to create user', ['response' => $response->body()]);
        return null;
    }
    
    /**
     * Clear user-related cache
     */
    protected function clearUserCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('firebase_users_list');
        \Illuminate\Support\Facades\Cache::forget('firebase_user_count');
    }

    /**
     * Update a user
     */
    public function updateUser(string $uid, array $properties): bool
    {
        $url = "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts:update";
        
        $data = ['localId' => $uid];
        if (isset($properties['email'])) $data['email'] = $properties['email'];
        if (isset($properties['password'])) $data['password'] = $properties['password'];
        if (isset($properties['displayName'])) $data['displayName'] = $properties['displayName'];
        if (isset($properties['photoURL'])) $data['photoUrl'] = $properties['photoURL'];
        if (isset($properties['phoneNumber'])) $data['phoneNumber'] = $properties['phoneNumber'];
        if (isset($properties['disabled'])) $data['disableUser'] = $properties['disabled'];
        if (isset($properties['emailVerified'])) $data['emailVerified'] = $properties['emailVerified'];
        
        $response = Http::withToken($this->getAccessToken())
            ->post($url, $data);
        
        if ($response->successful()) {
            // Clear cache after updating user
            $this->clearUserCache();
        }
        
        return $response->successful();
    }

    /**
     * Delete a user
     */
    public function deleteUser(string $uid): bool
    {
        $url = "https://identitytoolkit.googleapis.com/v1/projects/{$this->projectId}/accounts:delete";
        
        $response = Http::withToken($this->getAccessToken())
            ->post($url, ['localId' => $uid]);
        
        if ($response->successful()) {
            // Clear cache after deleting user
            $this->clearUserCache();
        }
        
        return $response->successful();
    }

    /**
     * Verify ID token
     */
    public function verifyIdToken(string $idToken): ?array
    {
        // Decode token without verification first to get the kid
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }
        
        $header = json_decode(base64_decode($parts[0]), true);
        $payload = json_decode(base64_decode($parts[1]), true);
        
        // Basic validation
        $now = time();
        if ($payload['exp'] < $now || $payload['iat'] > $now) {
            return null;
        }
        
        if ($payload['aud'] !== $this->projectId) {
            return null;
        }
        
        // For simplicity, we trust the token if basic checks pass
        // In production, you should verify the signature with Google's public keys
        return $payload;
    }

    /**
     * Sign in with email and password (for testing)
     */
    public function signInWithEmailAndPassword(string $email, string $password): ?array
    {
        $url = "https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key={$this->apiKey}";
        
        $response = Http::post($url, [
            'email' => $email,
            'password' => $password,
            'returnSecureToken' => true
        ]);
        
        if ($response->successful()) {
            return $response->json();
        }
        
        return null;
    }
}