<?php

namespace App\Services\Api;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Google\Cloud\Core\Timestamp;

class FirestoreRestService
{
    protected string $projectId;
    protected string $apiKey;
    protected string $baseUrl;
    protected static ?array $credentials = null;
    protected ?string $accessToken = null;

    public function __construct()
    {
        $this->projectId = env('FIREBASE_PROJECT_ID') ?? '';
        $this->apiKey = env('FIREBASE_API_KEY', '');
        $this->baseUrl = "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents";

        // Load service account credentials only once (singleton pattern)
        if (self::$credentials === null) {
            Log::debug('FirestoreRestService: Attempting to load Firebase credentials');

            // Option 1: Try to load from raw JSON in environment variable (Docker/Coolify)
            $credentialsJson = env('FIREBASE_CREDENTIALS_JSON');

            if ($credentialsJson) {
                Log::debug('FirestoreRestService: Found FIREBASE_CREDENTIALS_JSON env var', [
                    'length' => strlen($credentialsJson),
                    'starts_with' => substr($credentialsJson, 0, 50),
                ]);

                $decoded = json_decode($credentialsJson, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    self::$credentials = $decoded;
                    Log::info('Firebase credentials loaded from FIREBASE_CREDENTIALS_JSON', [
                        'project_id' => $decoded['project_id'] ?? 'unknown',
                        'has_private_key' => isset($decoded['private_key']),
                        'client_email' => $decoded['client_email'] ?? 'unknown',
                    ]);
                } else {
                    Log::error('Failed to parse FIREBASE_CREDENTIALS_JSON', [
                        'error' => json_last_error_msg(),
                        'json_error_code' => json_last_error(),
                        'starts_with' => substr($credentialsJson, 0, 100),
                    ]);
                    // Don't set to empty array - try file path fallback
                    $credentialsJson = null;
                }
            } else {
                Log::debug('FirestoreRestService: FIREBASE_CREDENTIALS_JSON not set, trying file path');
            }

            // Option 2: Try to load from file path (traditional) - also used as fallback
            if (!$credentialsJson) {
                $credentialsPath = env('FIREBASE_CREDENTIALS');
                $fullPath = base_path($credentialsPath);

                Log::debug('FirestoreRestService: Checking file path', [
                    'env_path' => $credentialsPath,
                    'full_path' => $fullPath,
                    'base_path' => base_path(),
                ]);

                if ($credentialsPath && file_exists($fullPath)) {
                    $fileContents = file_get_contents($fullPath);
                    $decoded = json_decode($fileContents, true);

                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        self::$credentials = $decoded;
                        Log::info('Firebase credentials loaded from file', [
                            'path' => $credentialsPath,
                            'project_id' => $decoded['project_id'] ?? 'unknown',
                        ]);
                    } else {
                        Log::error('Failed to parse Firebase credentials file', [
                            'path' => $credentialsPath,
                            'error' => json_last_error_msg()
                        ]);
                        self::$credentials = [];
                    }
                } else {
                    Log::error('Firebase credentials file not found', [
                        'path' => $credentialsPath,
                        'full_path' => $fullPath,
                        'exists' => file_exists($fullPath),
                        'hint' => 'Set FIREBASE_CREDENTIALS_JSON or FIREBASE_CREDENTIALS'
                    ]);
                    self::$credentials = [];
                }
            }
        }
    }

    /**
     * Get OAuth2 access token using service account
     */
    protected function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        // Check if credentials are available
        if (empty(self::$credentials)) {
            Log::error('Firebase credentials not configured for Firestore');
            return '';
        }

        if (!isset(self::$credentials['client_email']) || !isset(self::$credentials['private_key'])) {
            Log::error('Invalid Firebase credentials format for Firestore');
            return '';
        }

        try {
            // Create JWT for service account authentication
            $now = time();
            $header = json_encode(['typ' => 'JWT', 'alg' => 'RS256']);
            $payload = json_encode([
                'iss' => self::$credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/datastore',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now
            ]);

            $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
            $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

            $privateKey = openssl_pkey_get_private(self::$credentials['private_key']);
            if (!$privateKey) {
                Log::error('Failed to parse private key for Firestore');
                return '';
            }
            
            openssl_sign($base64Header . '.' . $base64Payload, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
            
            $jwt = $base64Header . '.' . $base64Payload . '.' . $base64Signature;

            // Exchange JWT for access token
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
                Log::error('Access token not in response for Firestore', ['response' => $json]);
            } else {
                Log::error('Failed to get access token for Firestore', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception getting access token for Firestore', ['error' => $e->getMessage()]);
        }

        return '';
    }

    /**
     * Convert PHP value to Firestore value format
     */
    protected function toFirestoreValue($value): array
    {
        if (is_null($value)) {
            return ['nullValue' => null];
        } elseif (is_bool($value)) {
            return ['booleanValue' => $value];
        } elseif (is_int($value)) {
            return ['integerValue' => (string)$value];
        } elseif (is_float($value)) {
            return ['doubleValue' => $value];
        } elseif (is_string($value)) {
            return ['stringValue' => $value];
        } elseif ($value instanceof \DateTime || $value instanceof Timestamp) {
            $timestamp = $value instanceof Timestamp ? $value->get() : $value;
            // Format with microseconds for Firestore compatibility (RFC 3339)
            // This ensures Flutter's Timestamp.toDate() works correctly
            return ['timestampValue' => $timestamp->format('Y-m-d\TH:i:s.u\Z')];
        } elseif (is_array($value)) {
            // Check if it's an empty array first
            if (empty($value)) {
                // Empty array should always be arrayValue, not mapValue
                return [
                    'arrayValue' => [
                        'values' => []
                    ]
                ];
            }

            // Check if sequential (numeric keys starting from 0)
            if (array_keys($value) === range(0, count($value) - 1)) {
                // Sequential array
                return [
                    'arrayValue' => [
                        'values' => array_map([$this, 'toFirestoreValue'], $value)
                    ]
                ];
            } else {
                // Associative array
                return [
                    'mapValue' => [
                        'fields' => array_map([$this, 'toFirestoreValue'], $value)
                    ]
                ];
            }
        }

        return ['stringValue' => (string)$value];
    }

    /**
     * Convert Firestore value format to PHP value
     */
    protected function fromFirestoreValue($firestoreValue)
    {
        if (isset($firestoreValue['nullValue'])) {
            return null;
        } elseif (isset($firestoreValue['booleanValue'])) {
            return $firestoreValue['booleanValue'];
        } elseif (isset($firestoreValue['integerValue'])) {
            return (int)$firestoreValue['integerValue'];
        } elseif (isset($firestoreValue['doubleValue'])) {
            return $firestoreValue['doubleValue'];
        } elseif (isset($firestoreValue['stringValue'])) {
            return $firestoreValue['stringValue'];
        } elseif (isset($firestoreValue['timestampValue'])) {
            // Keep as ISO string for cross-platform compatibility with Flutter
            return $firestoreValue['timestampValue'];
        } elseif (isset($firestoreValue['arrayValue'])) {
            return array_map([$this, 'fromFirestoreValue'], $firestoreValue['arrayValue']['values'] ?? []);
        } elseif (isset($firestoreValue['mapValue'])) {
            $result = [];
            foreach ($firestoreValue['mapValue']['fields'] ?? [] as $key => $value) {
                $result[$key] = $this->fromFirestoreValue($value);
            }
            return $result;
        }
        
        return null;
    }

    /**
     * Get all documents from a collection (handles pagination)
     */
    public function getDocuments(string $collection): array
    {
        $results = [];
        $pageToken = null;

        do {
            $params = ['pageSize' => 300]; // Fetch 300 docs at a time
            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }

            $response = Http::withToken($this->getAccessToken())
                ->get("{$this->baseUrl}/{$collection}", $params);

            if (!$response->successful()) {
                Log::error('Firestore REST API error', ['response' => $response->body()]);
                break;
            }

            $responseData = $response->json();
            $documents = $responseData['documents'] ?? [];

            foreach ($documents as $doc) {
                $data = [];
                foreach ($doc['fields'] ?? [] as $field => $value) {
                    $data[$field] = $this->fromFirestoreValue($value);
                }

                // Extract document ID from name
                $parts = explode('/', $doc['name']);
                $data['_firestore_id'] = end($parts);

                $results[] = $data;
            }

            // Check for next page
            $pageToken = $responseData['nextPageToken'] ?? null;

        } while ($pageToken);

        return $results;
    }

    /**
     * Get a single document
     */
    public function getDocument(string $collection, string $documentId): ?array
    {
        $response = Http::withToken($this->getAccessToken())
            ->get("{$this->baseUrl}/{$collection}/{$documentId}");

        if (!$response->successful()) {
            return null;
        }

        $doc = $response->json();
        $data = [];
        
        foreach ($doc['fields'] ?? [] as $field => $value) {
            $data[$field] = $this->fromFirestoreValue($value);
        }

        return $data;
    }

    /**
     * Create a new document with auto-generated ID
     */
    public function generateId(string $collection): string
    {
        // Generate a random document ID (similar to Firestore's auto-generated IDs)
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $id = '';
        for ($i = 0; $i < 20; $i++) {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $id;
    }

    /**
     * Set a document (create or update)
     */
    public function setDocument(string $collection, string $documentId, array $data): bool
    {
        $fields = [];
        foreach ($data as $key => $value) {
            if ($key !== '_firestore_id') {
                $fields[$key] = $this->toFirestoreValue($value);
            }
        }

        // Check if document exists first
        $existingDoc = $this->getDocument($collection, $documentId);

        if ($existingDoc && !empty($existingDoc)) {
            // Document exists - use PATCH to update
            $url = "{$this->baseUrl}/{$collection}/{$documentId}";
            $payload = ['fields' => $fields];

            $response = Http::withToken($this->getAccessToken())
                ->patch($url, $payload);
        } else {
            // Document doesn't exist - use POST to create with specific ID
            $url = "{$this->baseUrl}/{$collection}?documentId={$documentId}";
            $payload = ['fields' => $fields];

            $response = Http::withToken($this->getAccessToken())
                ->post($url, $payload);
        }

        \Log::info('Firestore setDocument request:', [
            'url' => $url,
            'documentId' => $documentId,
            'method' => $existingDoc ? 'PATCH' : 'POST',
            'status' => $response->status(),
            'successful' => $response->successful(),
            'errorBody' => !$response->successful() ? $response->body() : null
        ]);

        return $response->successful();
    }

    /**
     * Update specific fields in a document
     */
    public function updateDocument(string $collection, string $documentId, array $updates): bool
    {
        $fields = [];
        $updateMask = [];
        
        foreach ($updates as $update) {
            $path = $update['path'];
            $value = $update['value'];
            
            $fields[$path] = $this->toFirestoreValue($value);
            $updateMask[] = $path;
        }

        $url = "{$this->baseUrl}/{$collection}/{$documentId}";
        if (!empty($updateMask)) {
            // Firestore REST API expects updateMask.fieldPaths as repeated parameters
            $params = [];
            foreach ($updateMask as $field) {
                $params[] = 'updateMask.fieldPaths=' . urlencode($field);
            }
            $url .= '?' . implode('&', $params);
        }

        $response = Http::withToken($this->getAccessToken())
            ->patch($url, ['fields' => $fields]);

        if (!$response->successful()) {
            Log::error('Firestore updateDocument failed', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
                'fields_count' => count($fields)
            ]);
        }

        return $response->successful();
    }

    /**
     * Delete a document
     */
    public function deleteDocument(string $collection, string $documentId): bool
    {
        $response = Http::withToken($this->getAccessToken())
            ->delete("{$this->baseUrl}/{$collection}/{$documentId}");

        return $response->successful();
    }

    /**
     * Run a query
     */
    public function query(string $collection, array $conditions = []): array
    {
        $structuredQuery = [
            'from' => [['collectionId' => $collection]],
        ];

        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $condition) {
                $where[] = [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => $condition['field']],
                        'op' => $condition['op'] ?? 'EQUAL',
                        'value' => $this->toFirestoreValue($condition['value'])
                    ]
                ];
            }
            
            if (count($where) === 1) {
                $structuredQuery['where'] = $where[0];
            } else {
                $structuredQuery['where'] = [
                    'compositeFilter' => [
                        'op' => 'AND',
                        'filters' => $where
                    ]
                ];
            }
        }

        $response = Http::withToken($this->getAccessToken())
            ->post(
                "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents:runQuery",
                ['structuredQuery' => $structuredQuery]
            );

        if (!$response->successful()) {
            Log::error('Firestore query error', ['response' => $response->body()]);
            return [];
        }

        $results = [];
        foreach ($response->json() as $result) {
            if (isset($result['document'])) {
                $doc = $result['document'];
                $data = [];
                
                foreach ($doc['fields'] ?? [] as $field => $value) {
                    $data[$field] = $this->fromFirestoreValue($value);
                }
                
                // Extract document ID
                $parts = explode('/', $doc['name']);
                $data['_firestore_id'] = end($parts);
                
                $results[] = $data;
            }
        }

        return $results;
    }

    /**
     * Run a query with limit, offset, and orderBy support
     *
     * @param string $collection Collection name
     * @param array $options Query options [
     *   'conditions' => [...],  // Array of conditions
     *   'limit' => int,         // Maximum number of documents
     *   'offset' => int,        // Number of documents to skip
     *   'orderBy' => string,    // Field to order by
     *   'direction' => string   // 'ASCENDING' or 'DESCENDING' (default: 'DESCENDING')
     * ]
     * @return array
     */
    public function queryLimited(string $collection, array $options = []): array
    {
        $structuredQuery = [
            'from' => [['collectionId' => $collection]],
        ];

        // Add WHERE conditions
        $conditions = $options['conditions'] ?? [];
        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $condition) {
                $where[] = [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => $condition['field']],
                        'op' => $condition['op'] ?? 'EQUAL',
                        'value' => $this->toFirestoreValue($condition['value'])
                    ]
                ];
            }

            if (count($where) === 1) {
                $structuredQuery['where'] = $where[0];
            } else {
                $structuredQuery['where'] = [
                    'compositeFilter' => [
                        'op' => 'AND',
                        'filters' => $where
                    ]
                ];
            }
        }

        // Add ORDER BY
        if (isset($options['orderBy'])) {
            $structuredQuery['orderBy'] = [[
                'field' => ['fieldPath' => $options['orderBy']],
                'direction' => $options['direction'] ?? 'DESCENDING'
            ]];
        }

        // Add LIMIT
        if (isset($options['limit'])) {
            $structuredQuery['limit'] = $options['limit'];
        }

        // Add OFFSET
        if (isset($options['offset'])) {
            $structuredQuery['offset'] = $options['offset'];
        }

        $response = Http::withToken($this->getAccessToken())
            ->post(
                "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents:runQuery",
                ['structuredQuery' => $structuredQuery]
            );

        if (!$response->successful()) {
            Log::error('Firestore queryLimited error', [
                'response' => $response->body(),
                'options' => $options
            ]);
            return [];
        }

        $results = [];
        foreach ($response->json() as $result) {
            if (isset($result['document'])) {
                $doc = $result['document'];
                $data = [];

                foreach ($doc['fields'] ?? [] as $field => $value) {
                    $data[$field] = $this->fromFirestoreValue($value);
                }

                // Extract document ID
                $parts = explode('/', $doc['name']);
                $data['_firestore_id'] = end($parts);

                $results[] = $data;
            }
        }

        return $results;
    }
}