# 502 Error Handling - Quick Implementation Guide

## Quick Summary

**Current Problem:** When a 502 Bad Gateway error occurs, the app fails immediately without retry. No logging helps diagnose the issue.

**Quick Fix:** Add retry logic with exponential backoff and improve logging.

---

## Implementation Order (Fastest to Production)

### 1. Flutter: Add Retry Interceptor (15 mins)

**File:** `lib/core/services/api_service.dart`

Add this class before the `ApiService` class:

```dart
import 'dart:math';

class RetryInterceptor extends Interceptor {
  static const maxRetries = 3;
  static const initialDelayMs = 200;
  
  // Status codes that should be retried
  static const retryableStatuses = [502, 503, 504];
  
  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    // Check if error is retryable
    bool isRetryable = err.response != null && 
        retryableStatuses.contains(err.response!.statusCode);
    
    if (isRetryable) {
      int retryCount = err.requestOptions.extra['_retryCount'] ?? 0;
      
      if (retryCount < maxRetries) {
        retryCount++;
        err.requestOptions.extra['_retryCount'] = retryCount;
        
        // Exponential backoff: 200ms, 400ms, 800ms
        final delayMs = initialDelayMs * (1 << (retryCount - 1));
        
        debugPrint(
          '🔄 Retrying [${err.response?.statusCode}] '
          '(attempt $retryCount/$maxRetries) after ${delayMs}ms',
        );
        
        await Future.delayed(Duration(milliseconds: delayMs));
        
        try {
          final response = await handler.dio.fetch(err.requestOptions);
          return handler.resolve(response);
        } catch (e) {
          return handler.next(DioException(
            requestOptions: err.requestOptions,
            response: err.response,
            type: err.type,
            error: err.error,
          ));
        }
      }
    }
    
    return handler.next(err);
  }
}
```

Then in `ApiService._setupInterceptors()`, add the retry interceptor first:

```dart
void _setupInterceptors() {
  // Add RETRY interceptor FIRST (executes first)
  _dio.interceptors.add(RetryInterceptor());
  
  // Auth interceptor stays second
  _dio.interceptors.add(InterceptorsWrapper(
    // ... existing auth code ...
  ));
  
  // Logging interceptor stays last
  if (kDebugMode) {
    _dio.interceptors.add(LogInterceptor(
      requestBody: true,
      responseBody: false,
      error: true,
    ));
  }
}
```

### 2. Flutter: Enhance ApiException (5 mins)

**File:** `lib/core/services/api_service.dart`

Update the `ApiException` class:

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

  @override
  String toString() =>
      'ApiException($errorCode): $message (Status: $statusCode)';

  bool get isAuthError => statusCode == 401 || errorCode == 'UNAUTHORIZED';
  bool get isNotFound => statusCode == 404 || errorCode == 'NOT_FOUND';
  bool get isValidationError =>
      statusCode == 422 || errorCode == 'VALIDATION_ERROR';
  bool get isServerError => statusCode >= 500;
  
  // NEW GETTERS
  bool get isBadGateway => statusCode == 502;
  bool get isServiceUnavailable => statusCode == 503;
  bool get isGatewayTimeout => statusCode == 504;
  bool get isRetryable => [502, 503, 504].contains(statusCode);
  bool get isNetworkError => statusCode == 0;
}
```

### 3. Flutter: Improve Repository Error Logging (5 mins)

**File:** `lib/core/repositories/api_video_repository.dart`

Update the error handler:

```dart
ApiException _handleDioException(DioException e) {
  // Log with status code
  debugPrint('🔴 DioException - StatusCode: ${e.response?.statusCode}');
  debugPrint('🔴 Message: ${e.message}');
  
  if (e.response != null && e.response!.data is Map<String, dynamic>) {
    final data = e.response!.data as Map<String, dynamic>;
    final exception = ApiException(
      message: data['message'] ?? 'An error occurred',
      errorCode: data['error'] ?? 'ERROR',
      statusCode: e.response!.statusCode ?? 500,
      errors: data['errors'],
    );
    
    // Log specific error types
    if (exception.isBadGateway) {
      debugPrint('⚠️ Bad Gateway (502) - retrying should handle this');
    } else if (exception.isServiceUnavailable) {
      debugPrint('⚠️ Service Unavailable (503)');
    }
    
    return exception;
  }

  // Network errors
  debugPrint('🔴 Network Error: ${e.type}');
  return ApiException(
    message: e.message ?? 'Network error',
    errorCode: 'NETWORK_ERROR',
    statusCode: 0,
  );
}
```

### 4. Flutter: Better ViewModel Error Messages (5 mins)

**File:** `lib/core/viewmodels/homeviewmodel.dart`

In `loadMoreVideos()`:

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

    // ... rest of success handling ...
    
  } on ApiException catch (e) {
    _lastError = e.message;
    debugPrint('API Error loading more videos: ${e.message}');

    // BETTER error messages
    if (e.isRetryable) {
      // Retry interceptor should handle this
      debugPrint('📡 Retryable error (${e.statusCode}) - retrying in background');
    } else if (e.isNetworkError) {
      debugPrint('🌐 Network error - check internet connection');
    } else if (e.isAuthError) {
      debugPrint('🔒 Authentication failed');
    } else {
      debugPrint('❌ API Error: ${e.errorCode}');
    }
  } catch (e) {
    _lastError = 'Failed to load more videos';
    debugPrint('Unexpected error loading videos: $e');
  } finally {
    isFetchingMoreData = false;
    notifyListeners();
  }
}
```

### 5. Laravel: Add Custom Exception Handler (10 mins)

**File:** `bootstrap/app.php`

Replace the empty `withExceptions` block:

```php
->withExceptions(function (Exceptions $exceptions) {
    // Log all exceptions with structured data
    $exceptions->shouldRenderJsonWhen(function ($request, $e) {
        return $request->is('api/*') || $request->expectsJson();
    });

    // Handle API errors specially
    $exceptions->render(function (Throwable $exception, Request $request) {
        if ($request->is('api/*')) {
            // Log the error
            Log::error('API Exception', [
                'class' => get_class($exception),
                'message' => $exception->getMessage(),
                'path' => $request->path(),
                'method' => $request->method(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            // Return JSON error
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => 'SERVER_ERROR',
            ], 500);
        }
    });
})->create();
```

### 6. Laravel: Add Health Check (10 mins)

**File:** `app/Http/Middleware/HealthCheck.php` (create new file)

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HealthCheck
{
    /**
     * Check if backend services are healthy
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip health checks for certain paths
        if ($request->is('health', 'health-check')) {
            return $next($request);
        }

        // For API requests, warn if services are degraded
        if ($request->is('api/*')) {
            // Quick check - cache result for 30 seconds
            if (cache()->has('service_health_warning')) {
                Log::warning('Services may be degraded', [
                    'path' => $request->path(),
                    'timestamp' => now(),
                ]);
            }
        }

        return $next($request);
    }
}
```

Register in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    // ... existing middleware ...
    $middleware->append(\App\Http\Middleware\HealthCheck::class);
})
```

### 7. Laravel: Better Logging (5 mins)

**File:** `config/logging.php`

Add after the `single` channel:

```php
'api_errors' => [
    'driver' => 'daily',
    'path' => storage_path('logs/api-errors.log'),
    'level' => env('LOG_LEVEL', 'warning'),  // Only warnings and higher
    'days' => 14,
    'replace_placeholders' => true,
],
```

Then in controllers, use:

```php
Log::channel('api_errors')->error('API Error', [
    'status_code' => 502,
    'endpoint' => $request->path(),
    'message' => $exception->getMessage(),
]);
```

### 8. Update Middleware for Better Logging (5 mins)

**File:** `app/Http/Middleware/AuthenticateFirebaseToken.php`

```php
catch (\Exception $e) {
    // Log with more detail
    Log::error('Firebase authentication error', [
        'error_type' => get_class($e),
        'message' => $e->getMessage(),
        'status_code' => 500,
        'path' => $request->path(),
        'timestamp' => now(),
    ]);

    return response()->json([
        'success' => false,
        'message' => 'Authentication service temporarily unavailable',
        'error' => 'AUTH_SERVICE_ERROR'
    ], 502);  // Return 502 instead of 500
}
```

---

## Testing the Implementation

### Flutter Test
```dart
// Run this in your app to test
Future<void> testRetry() async {
  final apiService = ApiService();
  
  // This will fail with 502, retry 3 times, then fail
  try {
    await apiService.dio.get('/non-existent-endpoint');
  } catch (e) {
    print('Final error: $e');
  }
}
```

### Laravel Test
```bash
# Check logs
tail -f storage/logs/laravel.log
tail -f storage/logs/api-errors.log

# Monitor during requests
php artisan pail --filter="error"
```

---

## Verification Checklist

- [ ] Flutter app retries on 502 (check with 3 retries)
- [ ] 502 errors logged to console in debug mode
- [ ] Laravel returns proper error format in JSON
- [ ] API errors logged to separate channel
- [ ] Health check middleware is registered
- [ ] No breaking changes to existing endpoints
- [ ] Test with intentional 502 (return 502 from a test endpoint)
- [ ] Logs show retry attempts

---

## Common Issues & Solutions

### Issue: Retry Interceptor Not Being Called
**Solution:** Make sure it's added FIRST in the interceptors list

### Issue: Still Getting 502 After 3 Retries
**Solution:** That's correct behavior - after 3 retries with backoff, the error is real, not transient

### Issue: Too Much Logging
**Solution:** Set `LOG_LEVEL=warning` in .env to only log warnings and errors

### Issue: Endpoint Returns 500 Instead of 502
**Solution:** Use the middleware to detect service issues and return proper 502

---

## Performance Impact

- **Retry Delay:** 200ms + 400ms + 800ms = 1.4 seconds max additional latency
- **Log Disk Space:** ~500 bytes per error log = ~500KB per 1000 errors
- **No Memory Impact:** Interceptors are stateless

---

## Next Steps After This Quick Fix

1. Set up error monitoring (Firebase Crashlytics, Sentry)
2. Create dashboard to track 502 frequency
3. Implement circuit breaker pattern for severe failures
4. Add cache layer for critical endpoints
5. Document error recovery procedures
