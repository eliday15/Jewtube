# API Error Handling & 502 Error Analysis

## Executive Summary

This document provides a comprehensive analysis of how the JewTube codebase handles API errors, particularly 502 Bad Gateway errors. The current implementation has basic error handling in place, but lacks specific handling for 502 errors and could benefit from retry logic, better logging, and user-facing error messages.

---

## 1. Current Error Handling Implementation

### 1.1 Flutter Dio HTTP Client (lib/core/services/api_service.dart)

**Configuration:**
```dart
Dio _dio = Dio(BaseOptions(
  baseUrl: 'https://mercadoprotest1.bluemango.com.mx/api/v1',
  connectTimeout: const Duration(seconds: 30),
  receiveTimeout: const Duration(seconds: 30),
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
));
```

**Current Features:**
- 30-second timeout for both connection and receive operations
- Two interceptors configured:
  1. **Auth Interceptor** - Handles Firebase token injection and 401 token refresh
  2. **Logging Interceptor** - Logs requests/responses in debug mode only

**Error Handling Gaps:**
- No retry logic for transient errors (502, 503, 504)
- No backoff strategy for retries
- 502 errors treated same as any other error
- No specific logging for server errors (5xx)
- Network errors fall through to repositories

### 1.2 Auth Interceptor Error Handling

**Current Implementation:**
```dart
onError: (error, handler) async {
  debugPrint('❌ ERROR[${error.response?.statusCode}] => ${error.requestOptions.uri}');

  // Only handles 401 errors
  if (error.response?.statusCode == 401) {
    final user = _firebaseAuth.currentUser;
    if (user != null) {
      try {
        debugPrint('🔄 Refreshing Firebase token...');
        final newToken = await user.getIdToken(true);
        error.requestOptions.headers['Authorization'] = 'Bearer $newToken';
        final response = await _dio.fetch(error.requestOptions);
        return handler.resolve(response);
      } catch (e) {
        debugPrint('❌ Token refresh failed: $e');
      }
    }
  }
  return handler.next(error);
}
```

**Issues:**
- Only handles 401 Unauthorized
- No handling for 502 Bad Gateway
- No handling for 503 Service Unavailable
- No exponential backoff for retries
- No maximum retry count

### 1.3 ApiException Class

**Definition (Flutter):**
```dart
class ApiException implements Exception {
  final String message;
  final String errorCode;
  final int statusCode;
  final Map<String, dynamic>? errors;

  ApiException({
    required this.message,
    required this.errorCode,
    required this.statusCode,
    this.errors,
  });

  bool get isAuthError => statusCode == 401 || errorCode == 'UNAUTHORIZED';
  bool get isNotFound => statusCode == 404 || errorCode == 'NOT_FOUND';
  bool get isValidationError => statusCode == 422 || errorCode == 'VALIDATION_ERROR';
  bool get isServerError => statusCode >= 500;
}
```

**Positive Aspects:**
- Has `isServerError` getter for 5xx detection
- Includes error codes and messages
- Supports detailed error information

**Missing Getters:**
- No `isBadGateway` (502 specific)
- No `isServiceUnavailable` (503 specific)
- No `isGatewayTimeout` (504 specific)
- No `isRetryable` getter

### 1.4 Repository Error Handling

**Example: ApiVideoRepository**
```dart
@override
Future<PaginatedApiResponse<Video>> getHomeVideos({
  int page = 1,
  int perPage = 20,
}) async {
  try {
    final response = await _apiService.dio.get(
      '/videos',
      queryParameters: {
        'page': page,
        'per_page': perPage,
      },
    );

    return _apiService.handlePaginatedResponse(
      response,
      (json) => Video.fromApi(json),
    );
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}

ApiException _handleDioException(DioException e) {
  if (e.response != null && e.response!.data is Map<String, dynamic>) {
    final data = e.response!.data as Map<String, dynamic>;
    return ApiException(
      message: data['message'] ?? 'An error occurred',
      errorCode: data['error'] ?? 'ERROR',
      statusCode: e.response!.statusCode ?? 500,
      errors: data['errors'],
    );
  }

  // Network or other errors
  return ApiException(
    message: e.message ?? 'Network error',
    errorCode: 'NETWORK_ERROR',
    statusCode: 0,
  );
}
```

**Issues:**
- No retry logic at repository level
- No distinction between retryable and non-retryable errors
- Network errors assigned statusCode: 0 (hard to debug)
- No logging of failed requests

### 1.5 ViewModel Error Handling

**Example: HomeViewModel**
```dart
Future<void> loadMoreVideos({required BuildContext context}) async {
  if (isFetchingMoreData || !_hasMoreData) return;

  isFetchingMoreData = true;
  notifyListeners();

  try {
    final PaginatedApiResponse<Video> response;

    if (selectedCategory != null && selectedCategory!.isNotEmpty) {
      response = await _videoRepository.getVideosByCategory(
        selectedCategory!,
        page: _currentPage + 1,
        perPage: 20,
      );
    } else {
      response = await _videoRepository.getHomeVideos(
        page: _currentPage + 1,
        perPage: 20,
      );
    }

    // Process response...
  } on ApiException catch (e) {
    _lastError = e.message;
    debugPrint('API Error loading more videos: ${e.message}');
  } catch (e) {
    _lastError = 'Failed to load more videos';
    debugPrint('Error loading more videos: $e');
  } finally {
    isFetchingMoreData = false;
    notifyListeners();
  }
}
```

**Issues:**
- Generic error handling without HTTP status code awareness
- No retry logic
- User sees generic "Failed to load more videos" message
- No specific UI handling for 502 errors
- No exponential backoff before showing error

---

## 2. Laravel API Exception Handling

### 2.1 Bootstrap Configuration (bootstrap/app.php)

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php'
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        
        $middleware->group('web', [
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ]);
        $middleware->validateCsrfTokens();
        
        $middleware->alias([
            'auth.firebase' => \App\Http\Middleware\AuthenticateFirebaseToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {})
    ->create();
```

**Issues:**
- Empty exception handler: `.withExceptions(function (Exceptions $exceptions) {})`
- No custom error handling for 502s
- No logging configuration for exceptions

### 2.2 Firebase Middleware (app/Http/Middleware/AuthenticateFirebaseToken.php)

```php
public function handle(Request $request, Closure $next): Response
{
    $authHeader = $request->header('Authorization');

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        return response()->json([
            'success' => false,
            'message' => 'Missing or invalid Authorization header',
            'error' => 'UNAUTHORIZED'
        ], 401);
    }

    $idToken = substr($authHeader, 7);

    try {
        $verifiedIdToken = $this->firebaseAuth->verifyIdToken($idToken);
        $uid = $verifiedIdToken->claims()->get('sub');

        $firebaseUser = $this->firebaseAuth->getUser($uid);
        $user = PlatformUser::where('firebase_uid', $uid)->first();

        if (!$user && $firebaseUser->email) {
            $user = PlatformUser::where('email', $firebaseUser->email)->first();
            if ($user) {
                $user->firebase_uid = $uid;
                $user->save();
            }
        }

        if (!$user) {
            $user = PlatformUser::create([
                'firebase_uid' => $uid,
                'email' => $firebaseUser->email,
                'display_name' => $firebaseUser->displayName ?? $firebaseUser->email,
                'photo_url' => $firebaseUser->photoUrl ?? null,
                'email_verified_at' => $firebaseUser->emailVerified ? now() : null,
            ]);
        }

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
```

**Issues:**
- Catches all exceptions as 500, not 502
- Logs only to Laravel log, not structured
- No retry logic for transient Firebase errors
- No distinction between Firebase service unavailability (could be 502) and auth errors

### 2.3 Base API Controller (app/Http/Controllers/Api/V1/BaseApiController.php)

```php
protected function serverErrorResponse(string $message = 'Internal server error'): JsonResponse
{
    return $this->errorResponse($message, 'SERVER_ERROR', 500);
}

protected function errorResponse(
    string $message,
    string $errorCode = 'ERROR',
    int $statusCode = 400,
    array $errors = []
): JsonResponse {
    $response = [
        'success' => false,
        'message' => $message,
        'error' => $errorCode,
    ];

    if (!empty($errors)) {
        $response['errors'] = $errors;
    }

    return response()->json($response, $statusCode);
}
```

**Issues:**
- No specific method for 502 Bad Gateway
- Uses generic SERVER_ERROR code
- No logging in controller methods
- Controllers don't distinguish between their own errors and upstream errors (e.g., Firebase)

### 2.4 Video Controller Error Handling

**Example from VideoController.php:**
```php
public function search(Request $request): JsonResponse
{
    // ... validation ...

    try {
        $searchQuery = PlatformVideo::search($query);
        // ... Algolia search logic ...
        $videos = $searchQuery->paginate($perPage);
        $videos->load('channel');

        if ($videos->isEmpty()) {
            throw new \Exception('Algolia empty - using fallback');
        }

    } catch (\Exception $e) {
        // Fallback to database search
        $dbQuery = PlatformVideo::with('channel')
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where(function($q) use ($query) {
                $q->where('video_title', 'LIKE', "%{$query}%")
                  ->orWhere('description', 'LIKE', "%{$query}%");
            });

        if ($categoryId) {
            $dbQuery->where('category_id', $categoryId);
        }
        if ($audioOnly) {
            $dbQuery->where('is_audio_only', true);
        }

        $videos = $dbQuery->orderByDesc('view_count')->paginate($perPage);
    }

    // ... response formatting ...
}
```

**Positive Aspects:**
- Has fallback mechanism (Algolia → Database)
- Generic exception catching allows recovery

**Issues:**
- Catches all exceptions, not just Algolia-specific ones
- No logging of why Algolia failed
- No distinction between network errors (502) and data errors
- Fallback doesn't explicitly indicate it was used

### 2.5 Logging Configuration (config/logging.php)

**Current Setup:**
```php
'default' => env('LOG_CHANNEL', 'stack'),

'channels' => [
    'stack' => [
        'driver' => 'stack',
        'channels' => explode(',', env('LOG_STACK', 'single')),
        'ignore_exceptions' => false,
    ],

    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'replace_placeholders' => true,
    ],
    // ... other channels ...
]
```

**Issues:**
- Default log level is 'debug', may have too much logging
- No separate channel for error-level logs
- No external logging service configured (Slack, Papertrail, etc.)
- Firebase HTTP interactions not explicitly logged

### 2.6 Firebase Configuration (config/firebase.php)

```php
'logging' => [
    'http_log_channel' => env('FIREBASE_HTTP_LOG_CHANNEL'),
    'http_debug_log_channel' => env('FIREBASE_HTTP_DEBUG_LOG_CHANNEL'),
],

'http_client_options' => [
    'timeout' => env('FIREBASE_HTTP_CLIENT_TIMEOUT'),
    'guzzle_middlewares' => [],
],

'transport' => 'rest',
'http_client_options' => [
    'http_errors' => false,
    'force_ip_resolve' => 'v4',
],
```

**Issues:**
- Firebase logging channels not configured in .env by default
- `http_errors` set to false prevents proper Guzzle error handling
- No timeout configured (uses default)
- Could mask network issues that result in 502s

---

## 3. Analysis of 502 Error Scenarios

### 3.1 Where 502 Errors Come From

**Upstream Services:**
1. **Firebase Services** (Auth, Firestore)
   - Firebase Auth token verification failing
   - Firestore queries timing out
   - Firebase service unavailability

2. **AWS S3/CloudFront**
   - Video upload service unavailable
   - Thumbnail generation timeout
   - CDN issues

3. **Algolia Search**
   - Search service temporarily down
   - Network timeout to Algolia API

4. **External APIs**
   - YouTube fetch operations
   - TorahAnytime fetch operations

### 3.2 Current 502 Handling Flow

```
Flutter App
  ↓ (Dio HTTP Client)
  ├─ onError: Checks only for 401
  ├─ 502 StatusCode → No special handling
  ├─ Convert to ApiException (statusCode: 502)
  ↓
Repository Layer
  ├─ _handleDioException()
  ├─ No retry logic
  ├─ Throw ApiException with statusCode: 502
  ↓
ViewModel
  ├─ on ApiException catch → _lastError = e.message
  ├─ debugPrint error
  ├─ No retry logic
  ├─ Show user generic error message
  ↓
UI Layer
  └─ Display: "Failed to load videos"
```

**Problems:**
- No distinction between 502 and other errors
- No automatic retry
- User sees generic error immediately
- No exponential backoff
- No logging of 502s for debugging

---

## 4. Best Practices Comparison

### 4.1 What's Missing in Current Implementation

| Feature | Current | Needed |
|---------|---------|--------|
| Retry Logic | ❌ None | ✅ Exponential backoff |
| 502 Specific Handling | ❌ No | ✅ Automatic retry with backoff |
| Circuit Breaker | ❌ No | ✅ Prevent cascading failures |
| Structured Logging | ⚠️ Basic | ✅ JSON/Detailed error logs |
| Error Telemetry | ❌ No | ✅ Monitor 502 frequency |
| Timeout Configuration | ⚠️ 30s fixed | ✅ Adaptive/Configurable |
| Network Error Detection | ⚠️ Basic | ✅ Distinguish network vs app errors |
| User-Facing Messages | ⚠️ Generic | ✅ Specific guidance per error |
| Fallback Mechanisms | ⚠️ Partial (Search) | ✅ For all critical endpoints |

### 4.2 Working Examples in Codebase

**Search with Fallback (Good Pattern):**
```php
// VideoController.search()
try {
    $videos = PlatformVideo::search($query)->paginate($perPage);
    if ($videos->isEmpty()) {
        throw new \Exception('Algolia empty - using fallback');
    }
} catch (\Exception $e) {
    // Fallback to database search
    $videos = PlatformVideo::with('channel')
        ->where('is_public', true)
        // ... database search logic ...
        ->paginate($perPage);
}
```

**Benefits:**
- Service degrades gracefully
- User still gets results
- No 502 returned to client

---

## 5. Recommended Improvements

### 5.1 For Flutter (Dio Client)

#### Add Retry Interceptor
```dart
// Exponential backoff retry with jitter
class RetryInterceptor extends Interceptor {
  static const maxRetries = 3;
  static const initialDelayMs = 100;
  static const maxDelayMs = 5000;
  
  // Retryable status codes
  static const retryableStatuses = [502, 503, 504];
  
  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final shouldRetry = err.response != null && 
        retryableStatuses.contains(err.response!.statusCode) &&
        err.requestOptions.extra['retryCount'] != null;
    
    if (shouldRetry) {
      int retryCount = err.requestOptions.extra['retryCount'] ?? 0;
      
      if (retryCount < maxRetries) {
        retryCount++;
        err.requestOptions.extra['retryCount'] = retryCount;
        
        // Exponential backoff with jitter
        final delayMs = min(
          initialDelayMs * (1 << (retryCount - 1)) + Random().nextInt(1000),
          maxDelayMs
        );
        
        debugPrint('🔄 Retrying request (attempt $retryCount/$maxRetries) after ${delayMs}ms');
        
        await Future.delayed(Duration(milliseconds: delayMs));
        return handler.resolve(await _dio.fetch(err.requestOptions));
      }
    }
    
    return handler.next(err);
  }
}
```

#### Enhance ApiException
```dart
class ApiException implements Exception {
  // ... existing fields ...
  
  bool get isBadGateway => statusCode == 502;
  bool get isServiceUnavailable => statusCode == 503;
  bool get isGatewayTimeout => statusCode == 504;
  bool get isRetryable => [502, 503, 504].contains(statusCode);
  bool get isNetworkError => statusCode == 0;
}
```

#### Add Logging
```dart
_setupInterceptors() {
  _dio.interceptors.add(LogInterceptor(
    requestBody: true,
    responseBody: true,  // Log error responses
    error: true,
    logPrint: (obj) {
      // Send to Crashlytics for 5xx errors
      if (obj.toString().contains('502') || 
          obj.toString().contains('503') ||
          obj.toString().contains('504')) {
        FirebaseCrashlytics.instance.recordError(
          'HTTP Error: $obj',
          StackTrace.current,
          fatal: false,
        );
      }
      debugPrint(obj.toString());
    }
  ));
}
```

### 5.2 For Laravel (API Layer)

#### Create Custom Exception Handler
```php
// app/Exceptions/Handler.php
public function register(): void
{
    $this->reportable(function (Throwable $e) {
        if ($e instanceof \Kreait\Firebase\Exception\Firebase) {
            Log::error('Firebase Error', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    });
}

public function render($request, Throwable $e)
{
    if ($request->is('api/*')) {
        // Handle Firebase unavailability
        if ($this->isFirebaseUnavailable($e)) {
            Log::warning('Firebase service unavailable', [
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Service temporarily unavailable. Please try again.',
                'error' => 'SERVICE_UNAVAILABLE',
            ], 503);
        }
        
        // Handle other exceptions
        Log::error('API Error', [
            'path' => $request->path(),
            'method' => $request->method(),
            'message' => $e->getMessage(),
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'An error occurred',
            'error' => 'INTERNAL_ERROR',
        ], 500);
    }
    
    return parent::render($request, $e);
}
```

#### Add Middleware for Service Checks
```php
// app/Http/Middleware/CheckServiceHealth.php
class CheckServiceHealth
{
    public function handle(Request $request, Closure $next)
    {
        // Check Firebase connectivity
        try {
            cache()->remember('firebase_health_check', 30, function () {
                app('firebase.auth')->listUsers();
                return true;
            });
        } catch (\Exception $e) {
            Log::error('Firebase health check failed', [
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Backend service temporarily unavailable',
                'error' => 'SERVICE_UNAVAILABLE',
            ], 502);
        }
        
        return $next($request);
    }
}
```

### 5.3 Database-Based Fallbacks

#### For Category Videos
```php
// VideoController.byCategory()
public function byCategory(Request $request, string $categoryId): JsonResponse
{
    try {
        // Try to get category first (validates it exists)
        $category = Category::findOrFail($categoryId);
        
        $videos = PlatformVideo::with('channel')
            ->where('category_id', $categoryId)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->orderByDesc('upload_time')
            ->paginate($request->get('per_page', 20));
        
        return $this->paginatedResponse($videos, 'Videos retrieved successfully');
    } catch (\Exception $e) {
        Log::error('Error fetching category videos', [
            'category_id' => $categoryId,
            'error' => $e->getMessage(),
        ]);
        
        // Fallback: return empty list instead of 500
        return $this->paginatedResponse(
            collect([]),
            'Temporarily unable to load videos. Please try again.'
        );
    }
}
```

---

## 6. Logging Strategy

### 6.1 Structured Logging Template

```dart
// Flutter - Log all API errors with context
Future<void> loadMoreVideos() async {
  try {
    final response = await _videoRepository.getHomeVideos(
      page: _currentPage + 1,
    );
  } on ApiException catch (e) {
    final errorLog = {
      'timestamp': DateTime.now().toIso8601String(),
      'endpoint': '/videos',
      'method': 'GET',
      'statusCode': e.statusCode,
      'errorCode': e.errorCode,
      'message': e.message,
      'isRetryable': e.isRetryable,
      'userId': FirebaseAuth.instance.currentUser?.uid,
      'platform': 'mobile',
      'appVersion': '1.0.0',
    };
    
    // Send to logging service
    _logToService(errorLog);
    
    // For 502/503/504, show specific message
    if (e.isRetryable) {
      Methods.showSnackbar(context, 
        message: 'Connection issue. Retrying...',
        duration: 3,
      );
    } else {
      Methods.showSnackbar(context, 
        message: 'Failed to load videos: ${e.message}',
      );
    }
  }
}
```

```php
// Laravel - Structured error logging
Log::channel('api_errors')->error('API Request Failed', [
    'timestamp' => now()->toIso8601String(),
    'request_id' => request()->header('X-Request-ID'),
    'method' => request()->getMethod(),
    'path' => request->path(),
    'status_code' => 502,
    'error' => 'Bad Gateway',
    'user_id' => auth()->id(),
    'source' => 'firebase',
    'error_message' => $exception->getMessage(),
    'trace' => $exception->getTraceAsString(),
    'duration_ms' => round(microtime(true) * 1000 - LARAVEL_START),
]);
```

### 6.2 Logging Config Enhancement

```php
// config/logging.php - Add error-specific channel
'channels' => [
    // ... existing channels ...
    
    'api_errors' => [
        'driver' => 'daily',
        'path' => storage_path('logs/api-errors.log'),
        'level' => 'notice',  // Only errors and higher
        'days' => 30,
    ],
    
    'firebase' => [
        'driver' => 'daily',
        'path' => storage_path('logs/firebase.log'),
        'level' => 'debug',
        'days' => 7,
    ],
]
```

---

## 7. Testing Recommendations

### 7.1 Flutter Unit Tests

```dart
test('ApiException isRetryable returns true for 502', () {
  final exception = ApiException(
    message: 'Bad Gateway',
    errorCode: 'BAD_GATEWAY',
    statusCode: 502,
  );
  
  expect(exception.isRetryable, isTrue);
  expect(exception.isBadGateway, isTrue);
});

test('Retry interceptor retries on 502', () async {
  final dio = Dio();
  dio.interceptors.add(RetryInterceptor());
  
  // Mock response that fails then succeeds
  var callCount = 0;
  final mockAdapter = MockAdapter(dio);
  
  mockAdapter.onGet('/test', (request) {
    callCount++;
    if (callCount == 1) {
      return Response(statusCode: 502);
    }
    return Response(statusCode: 200, data: {'success': true});
  });
  
  final response = await dio.get('/test');
  expect(response.statusCode, equals(200));
  expect(callCount, equals(2)); // Called twice
});
```

### 7.2 Laravel Feature Tests

```php
test('returns 502 when Firebase is unavailable', () {
    // Mock Firebase to throw exception
    $this->mock(Auth::class, function ($mock) {
        $mock->shouldReceive('verifyIdToken')
            ->andThrow(new \Exception('Service Unavailable'));
    });
    
    $response = $this->postJson('/api/v1/videos', [], [
        'Authorization' => 'Bearer fake-token'
    ]);
    
    $response->assertStatus(502);
    $response->assertJsonPath('success', false);
    $response->assertJsonPath('error', 'SERVICE_UNAVAILABLE');
});
```

---

## 8. Deployment Checklist for 502 Handling

- [ ] Enable Dio retry interceptor in Flutter
- [ ] Add structured logging for all API errors
- [ ] Configure separate log channel for errors
- [ ] Implement Firebase health check middleware
- [ ] Add 502/503/504 specific handlers in Laravel
- [ ] Create fallback mechanisms for critical endpoints
- [ ] Set up error monitoring (Sentry/Crashlytics)
- [ ] Test with intentional backend downtime
- [ ] Add user-facing error messages for 502s
- [ ] Configure log retention policies
- [ ] Set up alerting for sustained 502 rates
- [ ] Document error recovery procedures for ops team

---

## 9. Error Code Reference

### HTTP Status Codes
- `502 Bad Gateway` - Upstream server returned invalid response
- `503 Service Unavailable` - Upstream server temporarily down
- `504 Gateway Timeout` - Upstream server didn't respond in time

### Application Error Codes
- `SERVER_ERROR` - Generic 500
- `SERVICE_UNAVAILABLE` - 502/503/504
- `NETWORK_ERROR` - Connection failed
- `TIMEOUT` - Request exceeded timeout
- `INVALID_RESPONSE` - Response didn't match expected format

---

## Summary Table

| Layer | Component | Issue | Solution |
|-------|-----------|-------|----------|
| **Flutter** | Dio Interceptor | No 502 retry | Add exponential backoff retry |
| **Flutter** | Repository | No error logging | Log errors with context |
| **Flutter** | ViewModel | Generic errors | Handle retryable errors differently |
| **Laravel** | Middleware | No service checks | Add Firebase health middleware |
| **Laravel** | Controllers | No 502 handling | Return 503 for service issues |
| **Laravel** | Exception Handler | Empty implementation | Add custom error handling |
| **Both** | Logging | Insufficient | Configure structured logging |
| **Both** | User Messages | Generic | Add specific error messages |

---

## References

- Dart Dio: https://pub.dev/packages/dio
- Laravel Exception Handling: https://laravel.com/docs/11.x/errors
- Firebase PHP SDK: https://github.com/kreait/firebase-php
- HTTP Status Codes: https://httpwg.org/specs/rfc7231.html
- Exponential Backoff: https://en.wikipedia.org/wiki/Exponential_backoff
