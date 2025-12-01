# Laravel Authentication Middleware - Code Reference Guide

## Quick Pattern Comparison

This guide shows the three authentication patterns used in JewTube, with examples and trade-offs.

---

## Pattern 1: Route Middleware (RECOMMENDED)

### Location
`routes/web.php`

### Implementation
```php
Route::name('platform.')->group(function () {
    // Public routes - no middleware
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/watch/{id}', [VideoController::class, 'watch'])->name('watch');
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Protected routes - require auth:platform middleware
    Route::middleware(['auth:platform'])->group(function () {
        // Upload routes
        Route::get('/upload', [UploadController::class, 'index'])->name('upload');
        Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');
        
        // Profile routes
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        
        // User actions
        Route::post('/like/{videoId}', [VideoController::class, 'like'])->name('like');
        Route::post('/download-audio/{videoId}', [VideoController::class, 'downloadAudio'])->name('video.download-audio');
        Route::post('/subscribe/{channelId}', [SubscriptionController::class, 'subscribe'])->name('subscribe');
    });
});
```

### How It Works
1. **Request comes in** → Route matched
2. **Middleware stack runs** → `auth:platform` checks authentication
3. **If not authenticated** → Returns 401/redirects (controller NOT called)
4. **If authenticated** → Controller method is called

### Advantages
- ✓ Security failure happens BEFORE controller instantiation
- ✓ No repeated auth checks in multiple controller methods
- ✓ Clean separation of concerns
- ✓ Easy to see which routes need auth (in routes file)
- ✓ Middleware runs once for all grouped routes
- ✓ Standard Laravel pattern

### Disadvantages
- ✗ Less flexibility for method-specific auth logic
- ✗ If you need custom error responses, harder to implement

### When to Use
- **Always use this as the primary defense**
- Protecting multiple routes at once
- Standard CRUD operations
- Consistent error handling acceptable

### Example in This Project
Lines 174-191 of `routes/web.php`:
```php
Route::middleware(['auth:platform'])->group(function () {
    Route::post('/subscribe/{channelId}', 
        [App\Http\Controllers\Platform\SubscriptionController::class, 'subscribe']
    )->name('subscribe');
    
    Route::post('/video/{videoId}/download-audio', 
        [App\Http\Controllers\Platform\VideoController::class, 'downloadAudio']
    )->name('video.download-audio');
});
```

---

## Pattern 2: Constructor Middleware

### Location
`app/Http/Controllers/Platform/UploadController.php`

### Implementation
```php
namespace App\Http\Controllers\Platform;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UploadController extends Controller
{
    protected $s3Service;
    protected $videoService;

    public function __construct(S3Service $s3Service, VideoService $videoService)
    {
        // Apply middleware to entire controller
        $this->middleware('auth:platform');
        
        // OR: Apply to specific methods only
        // $this->middleware('auth:platform')->only(['store', 'update']);
        
        // OR: Apply to all except specific methods
        // $this->middleware('auth:platform')->except(['index', 'show']);
        
        $this->s3Service = $s3Service;
        $this->videoService = $videoService;
    }

    public function index()
    {
        // Middleware check already done before this method
        $user = Auth::guard('platform')->user();
        return view('platform.upload', ['user' => $user]);
    }

    public function store(Request $request)
    {
        // Middleware check already done before this method
        $user = Auth::guard('platform')->user();
        
        // Process upload...
        return response()->json(['success' => true]);
    }
}
```

### How It Works
1. **Controller instantiated** → Constructor runs
2. **Middleware registered** → Applied to controller methods
3. **Request routed to method** → Middleware checks authentication BEFORE method
4. **If not authenticated** → Returns 401/redirects
5. **If authenticated** → Method is executed

### Advantages
- ✓ Still prevents unauthenticated access
- ✓ Better than manual checks in every method
- ✓ Can exclude specific methods easily
- ✓ Middleware applies once to the whole controller
- ✓ Cleaner than repeating checks in every method

### Disadvantages
- ✗ Less explicit (middleware logic not in routes file)
- ✗ If you inherit the controller, middleware is applied to all methods
- ✗ Slightly less performant than route-level (controller instantiation happens)

### When to Use
- All or most methods in a controller need authentication
- You need to exclude a few public methods
- Better organization than repeating checks

### Example in This Project
From `app/Http/Controllers/Platform/UploadController.php`:
```php
public function __construct(S3Service $s3Service, VideoService $videoService)
{
    $this->middleware('auth:platform');  // <-- Applied to all methods
    $this->s3Service = $s3Service;
    $this->videoService = $videoService;
}
```

From `app/Http/Controllers/Platform/ProfileController.php`:
```php
public function __construct(S3Service $s3Service)
{
    $this->middleware('auth:platform');  // <-- All profile methods require auth
    $this->s3Service = $s3Service;
}
```

---

## Pattern 3: Manual Check in Method (Least Preferred)

### Location
`app/Http/Controllers/Platform/VideoController.php`

### Implementation
```php
class VideoController extends Controller
{
    public function watch($id)
    {
        // Public method - no auth check
        $video = PlatformVideo::findOrFail($id);
        return view('platform.watch', compact('video'));
    }

    public function like($videoId)
    {
        try {
            // MANUAL AUTH CHECK - happens AFTER controller instantiation
            if (!Auth::guard('platform')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please log in to like videos'
                ], 401);
            }

            $userId = Auth::guard('platform')->id();
            
            // Get video and create like record
            $video = PlatformVideo::findOrFail($videoId);
            
            // ... like logic
            
            return response()->json([
                'success' => true,
                'likeCount' => $video->like_count
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update like'
            ], 500);
        }
    }

    public function downloadAudio($videoId)
    {
        try {
            // MANUAL AUTH CHECK - appears AFTER route matching
            if (!Auth::guard('platform')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please log in to download audio'
                ], 401);
            }

            $video = PlatformVideo::findOrFail($videoId);
            
            // ... conversion and S3 upload logic
            
            return response()->json([
                'success' => true,
                'audioUrl' => $audioUrl
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process audio download'
            ], 500);
        }
    }
}
```

### How It Works
1. **Request routed** → No middleware check
2. **Controller instantiated** → Constructor runs (no middleware)
3. **Method executed** → Manual auth check INSIDE method
4. **If not authenticated** → Custom response returned (usually JSON)
5. **If authenticated** → Business logic continues

### Advantages
- ✓ Fully custom error responses (can return specific JSON)
- ✓ Granular control per method
- ✓ Can have different auth logic in different methods
- ✓ Can perform auth after some business logic

### Disadvantages
- ✗ Security check happens AFTER controller instantiation
- ✗ Must repeat check in every method that needs it
- ✗ Inconsistent if some methods checked, others not
- ✗ Less efficient (controller always instantiated)
- ✗ Error-prone (easy to forget the check)
- ✗ Not Laravel best practice

### When to Use
- API endpoints that need custom JSON responses
- **ONLY as a SECONDARY check** (paired with middleware)
- Complex auth logic that doesn't fit middleware pattern

### Example in This Project
From `app/Http/Controllers/Platform/VideoController.php`:
```php
public function like($videoId)
{
    try {
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to like videos'
            ], 401);
        }
        // ... rest of logic
    }
}

public function downloadAudio($videoId)
{
    try {
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to download audio'
            ], 401);
        }
        // ... rest of logic
    }
}
```

---

## Combining Patterns (Defense in Depth)

### Best Practice: Middleware + Manual Check

Use **route/constructor middleware as primary defense**, and **manual check as secondary check**:

```php
// routes/web.php - First line of defense
Route::middleware(['auth:platform'])->group(function () {
    Route::post('/video/{videoId}/like', [VideoController::class, 'like']);
    Route::post('/video/{videoId}/download-audio', [VideoController::class, 'downloadAudio']);
});

// app/Http/Controllers/Platform/VideoController.php - Second line of defense
public function like($videoId)
{
    // This check is redundant (middleware already checked)
    // But provides defense if middleware is accidentally removed
    if (!Auth::guard('platform')->check()) {
        return response()->json(['success' => false], 401);
    }
    
    // Guaranteed to have user here
    $userId = Auth::guard('platform')->id();
    // ... logic
}
```

### Why This Works
1. **First defense**: Middleware prevents unauthenticated requests from reaching controller
2. **Second defense**: Manual check catches edge cases or accidental middleware removal
3. **Result**: Unlikely for unauthenticated request to process business logic

---

## Configuration

### Guard Definition
`config/auth.php` - Defines what `auth:platform` means:

```php
'guards' => [
    'platform' => [
        'driver' => 'session',
        'provider' => 'platform_users',
    ],
],

'providers' => [
    'platform_users' => [
        'driver' => 'firebase',  // Custom Firebase provider
        'model' => App\Models\PlatformUser::class,
    ],
],
```

### Provider Registration
`app/Providers/FirebaseAuthServiceProvider.php` - Registers Firebase provider:

```php
public function boot()
{
    Auth::provider('firebase', function ($app, array $config) {
        $firebaseAuth = $app->make(FirebaseAuth::class);
        return new FirebaseUserProvider($firebaseAuth, $config['model']);
    });
}
```

### Session Configuration
`.env`:
```env
SESSION_DRIVER=file
SESSION_LIFETIME=120
COOKIE_SECURE=false
COOKIE_HTTP_ONLY=true
COOKIE_SAME_SITE=lax
```

---

## Middleware Execution Order

When a request comes to a protected route:

```
1. Request Received
   ↓
2. Route Matched
   ↓
3. Middleware Stack (Global → Group → Route)
   ├─ Global middleware runs
   ├─ auth:platform middleware runs ← AUTH CHECK #1
   │  ├─ If fails: Return 401/redirect (STOP)
   │  └─ If passes: Continue
   └─ Other middleware runs
   ↓
4. Controller Instantiated
   ├─ Constructor middleware runs
   │  └─ Additional auth checks can happen
   └─ Dependencies injected
   ↓
5. Controller Method Called
   ├─ Manual auth check (if present) ← AUTH CHECK #2
   │  ├─ If fails: Custom error response (STOP)
   │  └─ If passes: Continue
   └─ Business logic executes
   ↓
6. Response Returned
```

---

## Testing Each Pattern

### Test Pattern 1: Route Middleware
```bash
# Without authentication - should fail at middleware
curl -X POST http://localhost:8081/platform/like/123
# Response: 401 from middleware

# With authentication - should work
curl -X POST http://localhost:8081/platform/like/123 \
  -b "LARAVEL_SESSION=xxx"
# Response: 200 with JSON response
```

### Test Pattern 2: Constructor Middleware
```bash
# Behavior same as Pattern 1 but check happens in constructor

# Without session:
curl -X GET http://localhost:8081/platform/upload
# Response: 401 from constructor middleware

# With session:
curl -X GET http://localhost:8081/platform/upload \
  -b "LARAVEL_SESSION=xxx"
# Response: 200 with view
```

### Test Pattern 3: Manual Check
```bash
# Without authentication - reaches method, manual check fails
curl -X POST http://localhost:8081/platform/like/123
# Response: 401 from manual check in method

# With authentication - manual check passes
curl -X POST http://localhost:8081/platform/like/123 \
  -b "LARAVEL_SESSION=xxx"
# Response: 200 with JSON response
```

---

## Summary Table

| Aspect | Pattern 1 | Pattern 2 | Pattern 3 |
|--------|-----------|-----------|-----------|
| **Location** | routes/web.php | Controller constructor | Method body |
| **When checked** | Before controller | Constructor time | Method execution |
| **Performance** | Best (early exit) | Good | Worst (controller instantiated) |
| **Scalability** | Excellent (once per group) | Good (once per controller) | Poor (repeat per method) |
| **Customization** | Limited | Medium | High |
| **Error handling** | Standard Laravel | Standard Laravel | Custom JSON |
| **Security** | Best (middleware enforced) | Good | Risky (if check forgotten) |
| **Maintenance** | Easy (centralized) | Good | Hard (scattered checks) |
| **Laravel Best Practice** | YES | YES | NO (use as secondary) |

---

## Recommendation for Audio Download

The audio download route IS protected by **Pattern 1** (route middleware).

Current implementation in `routes/web.php` (lines 174-191):
```php
Route::middleware(['auth:platform'])->group(function () {
    Route::post('/video/{videoId}/download-audio', 
        [VideoController::class, 'downloadAudio']
    )->name('video.download-audio');
});
```

**This is correct and secure.** The 401 response means:
- Middleware IS working
- Request is reaching manual check in controller
- User is NOT authenticated

To further strengthen, optionally add constructor middleware as secondary defense:
```php
class VideoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:platform')->only(['downloadAudio']);
    }
}
```

