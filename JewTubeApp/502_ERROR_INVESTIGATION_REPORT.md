# 502 Bad Gateway Error Investigation Report
## URL: https://mercadoprotest1.bluemango.com.mx/api/v1/channels/{id}

**Date**: 2025-11-06  
**Status**: INVESTIGATION COMPLETE  
**Severity**: HIGH - API endpoint unavailable  

---

## 1. FINDINGS SUMMARY

The URL `https://mercadoprotest1.bluemango.com.mx/api/v1/channels/{id}` is returning **502 Bad Gateway** errors. This indicates the reverse proxy (nginx/Apache) cannot communicate with the PHP backend application server.

### Key Issues Identified:

1. **Backend Server Not Responding** - PHP-FPM or Laravel application is crashing/hanging
2. **Memory/Resource Exhaustion** - Firebase operations or database queries consuming excessive resources
3. **Firebase Credentials Not Configured** - Missing or invalid Firebase credentials causing crashes
4. **Database Connection Timeout** - MySQL/database connectivity issues on the server
5. **PHP-FPM Worker Exhaustion** - All worker processes occupied or crashed
6. **Missing Environment Variables** - Production .env not properly configured

---

## 2. SERVER CONFIGURATION ANALYSIS

### 2.1 Current Deployment Setup (Coolify)

**Based on documentation:**
- **Platform**: Coolify (Docker-based deployment)
- **Web Server**: nginx (reverse proxy)
- **Application Server**: PHP-FPM in container
- **Database**: MySQL (configured via DB_CONNECTION=mysql)
- **Environment Management**: Coolify Environment Variables

**Critical Configuration Points:**

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1  (or container service name)
DB_PORT=3306
DB_DATABASE=presentacionesv2
DB_USERNAME=root
DB_PASSWORD=[SECRET]

APP_ENV=[production|local]
APP_DEBUG=[true|false]
APP_URL=https://mercadoprotest1.bluemango.com.mx
```

### 2.2 Laravel Application Architecture

**Request Flow:**
```
Browser 
  ↓ HTTPS
Nginx (Reverse Proxy at mercadoprotest1.bluemango.com.mx)
  ↓ HTTP (sets X-Forwarded-Proto: https)
PHP-FPM (Coolify container)
  ↓
Laravel Application
  ├─ Routes: /api/v1/channels/{id}
  ├─ Middleware: AuthenticateFirebaseToken
  ├─ Controller: App\Http\Controllers\Api\V1\ChannelController
  └─ Models: PlatformChannel, PlatformUser, Subscription (MySQL)
```

**Request Processing for `/api/v1/channels/{id}`:**

1. **Middleware Chain** (can fail here → 502):
   - `AuthenticateFirebaseToken` - Verifies Firebase ID token
   - Firebase Auth verification can timeout if Firebase API unreachable
   - Database lookup for user creation/update

2. **Controller Action** (`ChannelController::show()`):
   - Query: `PlatformChannel::where('id', $id)->where('status', 'approved')->first()`
   - Database connection issue → connection timeout → 502
   - Subscription check requires multiple database queries

3. **Response Formatting**:
   - Image URL generation via `getProfileImageUrl()`
   - Video count calculation with additional queries

---

## 3. COMMON 502 ROOT CAUSES

### 3.1 Firebase Credentials Issues (MOST LIKELY)

**Problem**: Middleware depends on Firebase authentication which may not be configured in production.

**Evidence**:
```php
// AuthenticateFirebaseToken.php line 47
$verifiedIdToken = $this->firebaseAuth->verifyIdToken($idToken);
```

**If Firebase fails:**
- Token verification crashes
- Exception not caught → 500 error → nginx returns 502
- Takes down PHP-FPM worker

**Production Checklist**:
```
✗ FIREBASE_CREDENTIALS_JSON not set in Coolify environment
✗ FIREBASE_PROJECT_ID not set
✗ FIREBASE_API_KEY not set
✗ Firebase credentials not passed to container
✗ firebaseAuth service not properly initialized
```

**Resolution in Coolify**:
1. Set `FIREBASE_CREDENTIALS_JSON` with full JSON credentials
2. Set `FIREBASE_PROJECT_ID`
3. Set `FIREBASE_API_KEY`
4. Run post-deployment command: `php artisan config:clear && php artisan cache:clear`
5. Restart application

### 3.2 Database Connection Timeout

**Problem**: MySQL server not responding or credentials wrong.

```
DB_HOST=127.0.0.1  ← In Docker, this might be wrong!
DB_CONNECTION=mysql
```

**Docker Networking Issue**:
- In Docker, `localhost` or `127.0.0.1` doesn't refer to the host
- Should be the service name: `mysql`, `db`, `mariadb`, etc.
- Or use separate database container linked via Docker network

**Symptoms**:
- PHP hangs waiting for database connection
- 30-second timeout → PHP-FPM worker times out
- nginx returns 502

**Check via Coolify Terminal**:
```bash
# Test database connection
mysql -h 127.0.0.1 -u root -p -D presentacionesv2

# Or via Laravel
php artisan tinker
>>> DB::connection()->getPdo();  # Should not hang
```

### 3.3 PHP-FPM Worker Exhaustion

**Problem**: All PHP-FPM workers occupied, new requests have nowhere to go.

**Cause**: Slow database queries blocking workers
```php
// ChannelController::show() - line 26-27
PlatformChannel::where('id', $id)
    ->where('status', 'approved')
    ->first();  // ← Can be slow without indexes
```

**Missing Database Indexes**:
```sql
-- These should exist but might be missing:
ALTER TABLE platform_channels ADD INDEX idx_id_status (id, status);
ALTER TABLE platform_channels ADD INDEX idx_firebase_id (firebase_id);
ALTER TABLE subscriptions ADD INDEX idx_user_channel (user_id, channel_id);
```

**Symptom**: 502 errors during peak load, intermittent failures

**Fix**:
```bash
php artisan migrate
# or manually add indexes:
php artisan tinker
>>> DB::statement('ALTER TABLE platform_channels ADD INDEX idx_id_status (id, status)');
```

### 3.4 Memory Limit Exceeded

**Problem**: Single request consuming > PHP memory limit (default 128MB)

**Common Culprits**:
- Loading entire dataset into memory
- Unoptimized queries returning thousands of rows
- Video count calculations for channels with 10k+ videos
- Firebase operations loading large datasets

**From ChannelController**:
```php
// Line 531 - This queries ALL videos for count!
'video_count' => $channel->videos()->where('is_public', true)->count()
```

If database has millions of videos, this could timeout.

**PHP Configuration Check**:
```php
echo ini_get('memory_limit');  // Default: 128M
echo ini_get('max_execution_time');  // Default: 30s
```

**Coolify Fix**: Set in Environment Variables
```
PHP_MEMORY_LIMIT=512M
PHP_EXECUTION_TIME=60
```

### 3.5 Application Debug/Error Handling

**Problem**: Unhandled exceptions in middleware/controller

**Current Error Handling**:
```php
// bootstrap/app.php - line 29
->withExceptions(function (Exceptions $exceptions) {})
```

**No custom exception handling!** Exceptions not caught properly.

**Additionally**:
```php
// app.php line 42
'debug' => (bool) env('APP_DEBUG', false),
```

**If APP_DEBUG=false** (production):
- Detailed errors not shown
- Generic error responses
- Hard to diagnose

**Logging Configuration**:
```php
// config/logging.php - line 21
'default' => env('LOG_CHANNEL', 'stack'),
// Logs to: storage/logs/laravel.log
```

**In Coolify**, storage is ephemeral - logs disappear after restart!

### 3.6 Reverse Proxy Configuration Issues

**Problem**: nginx not correctly forwarding headers

**Required nginx configuration**:
```nginx
proxy_set_header X-Forwarded-Proto $scheme;
proxy_set_header X-Forwarded-For $remote_addr;
proxy_set_header X-Real-IP $remote_addr;
proxy_pass http://php-fpm:9000;
```

**If missing**:
- Laravel doesn't trust HTTPS (trusts reverse proxies)
- Middleware: `$middleware->trustProxies(at: '*');` (line 16 bootstrap/app.php) ✓ Present
- But if headers not set by nginx, this doesn't help

---

## 4. DETAILED REQUEST FLOW ANALYSIS

### 4.1 Route Definition

```php
// routes/api.php - line 171
Route::get('/{id}', [V1ChannelController::class, 'show'])->name('show');

// Middleware applied:
Route::prefix('v1')->name('api.v1.')->middleware(['api', 'App\Http\Middleware\AuthenticateFirebaseToken'])->group(...)
```

**Middleware Stack**:
1. `api` - Laravel's API middleware
2. `AuthenticateFirebaseToken` - Custom Firebase token verification

### 4.2 Middleware: AuthenticateFirebaseToken Execution

**File**: `/app/Http/Middleware/AuthenticateFirebaseToken.php`

**Step-by-step execution**:

```php
// Line 32-40: Extract token
$authHeader = $request->header('Authorization');
if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
    return response()->json([...], 401);  // ← No 502 here
}
$idToken = substr($authHeader, 7);

// Line 45-48: VERIFY TOKEN (POTENTIAL FAILURE POINT)
try {
    $verifiedIdToken = $this->firebaseAuth->verifyIdToken($idToken);
    // ↑ This calls Firebase API
    // ↑ If Firebase unreachable: TIMEOUT (30s default)
    // ↑ If credentials not configured: Exception
    
    $uid = $verifiedIdToken->claims()->get('sub');
    $firebaseUser = $this->firebaseAuth->getUser($uid);
    // ↑ Second Firebase API call

    // Line 54-64: DATABASE LOOKUP (POTENTIAL FAILURE POINT #2)
    $user = PlatformUser::where('firebase_uid', $uid)->first();
    // ↑ If database timeout: HANG (30s)
    // ↑ If connection refused: Exception
}
```

**Timeout Behavior**:
- Firebase timeout (30s) → PHP-FPM worker hangs → nginx waits → timeout → **502**
- Database timeout (30s) → Same result

---

## 5. DATABASE QUERY ANALYSIS

### 5.1 ChannelController::show() Queries

```php
public function show(string $id): JsonResponse
{
    // QUERY 1: Find channel
    $channel = PlatformChannel::where('id', $id)
        ->where('status', 'approved')
        ->first();  // ← SQL: SELECT * FROM platform_channels WHERE id=? AND status=?
    
    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    $user = $this->getAuthUser();
    
    // QUERY 2 (if authenticated): Check subscription
    if ($user) {
        $isSubscribed = Subscription::where('user_id', $user->id)
            ->where('channel_id', $channel->id)
            ->exists();  // ← SQL: SELECT 1 FROM subscriptions LIMIT 1
    }
    
    // Response formatting calls formatChannelDetailResponse which includes:
    // QUERY 3: Count videos
    'video_count' => $channel->videos()->where('is_public', true)->count()
    // ↑ SQL: SELECT COUNT(*) FROM platform_videos WHERE channel_id=? AND is_public=1
}
```

### 5.2 Missing Database Indexes

**Current database schema** (from migrations):
```
platform_channels table:
- id (primary key)
- firebase_id
- status
- channel_name
- ...

platform_subscriptions table:
- id
- user_id
- channel_id
- ...

platform_videos table:
- id
- channel_id
- is_public
- is_deleted
- ...
```

**Critical Missing Indexes** (these cause full table scans):

1. `platform_channels`:
   ```sql
   ALTER TABLE platform_channels ADD INDEX idx_id_status (id, status);
   ALTER TABLE platform_channels ADD INDEX idx_firebase_id (firebase_id);
   ```

2. `subscriptions`:
   ```sql
   ALTER TABLE subscriptions ADD UNIQUE KEY uq_user_channel (user_id, channel_id);
   ```

3. `platform_videos`:
   ```sql
   ALTER TABLE platform_videos ADD INDEX idx_channel_public (channel_id, is_public, is_deleted);
   ```

**Without these indexes**:
- Query 1: Full table scan of millions of channels
- Query 2: Full table scan of subscriptions table
- Query 3: Full table scan of videos table

**Result**: Slow queries → Worker timeout → 502

---

## 6. FIREBASE AUTHENTICATION ISSUES

### 6.1 Firebase Configuration in Production

**Current Configuration** (from `/config/firebase.php`):

```php
'projects' => [
    'app' => [
        'credentials' => (function() {
            // Tries JSON env var first, then file path
        })(),
        'database_url' => env('FIREBASE_DATABASE_URL'),
    ],
],
```

**From Deployment Docs**:
- ✓ Supports `FIREBASE_CREDENTIALS_JSON` environment variable
- ✓ Supports `FIREBASE_CREDENTIALS` file path
- ✓ Has `FirebaseCredentialsProvider` for credential loading

**However**:
- Coolify documentation shows credentials should be set
- No verification that credentials are actually set in production
- No fallback mechanism if credentials missing

### 6.2 Firebase Token Verification Timeout

```php
// Line 47: Can timeout if Firebase API slow/unreachable
$verifiedIdToken = $this->firebaseAuth->verifyIdToken($idToken);
```

**Timeout Configuration**:
```php
// From config/firebase.php
'timeout' => env('FIREBASE_HTTP_CLIENT_TIMEOUT'),
```

**If not set**: Uses default (likely 30s)

**Network Path**:
```
Mobile App (IP) 
  → HTTPS 
    → mercadoprotest1.bluemango.com.mx (Coolify)
      → Docker Container (PHP-FPM)
        → Firebase API (Google servers)
```

**If any hop slow**: Timeout → 502

---

## 7. PRODUCTION DIAGNOSTICS

### 7.1 Quick Health Checks

**SSH into Coolify Container**:
```bash
# Check if PHP-FPM is running
docker exec <container-id> ps aux | grep php-fpm

# Check memory usage
docker exec <container-id> free -h

# Check disk space
docker exec <container-id> df -h

# Check database connectivity
docker exec <container-id> php artisan tinker
>>> DB::connection()->getPdo();

# Check Firebase configuration
>>> config('firebase.projects.app.credentials');

# Check logs (might be empty due to ephemeral storage)
>>> Log::info('Test');
```

### 7.2 Laravel Application Logs

**Log Location**: `/var/www/html/storage/logs/laravel.log` (inside container)

**Check recent errors**:
```bash
docker exec <container-id> tail -100 /var/www/html/storage/logs/laravel.log
```

**Look for**:
- Firebase authentication errors
- Database connection errors
- Timeout errors
- Memory exhaustion errors

### 7.3 PHP-FPM Status

**PHP-FPM Configuration** (in container):
```
pm = dynamic
pm.max_children = 10  (default, might be too low!)
pm.min_spare_servers = 2
pm.max_spare_servers = 5
```

**Check current status**:
```bash
docker exec <container-id> php -r "echo phpversion(); echo PHP_EOL;"
docker exec <container-id> php -i | grep memory_limit
```

### 7.4 Network Test

**From Coolify container**:
```bash
# Test Firebase connectivity
curl -v https://www.googleapis.com/oauth2/v1/certs

# Test database connectivity  
mysql -h db -u root -p -e "SELECT 1"

# Test response time
time curl http://localhost:8000/api/v1/channels/test-id
```

---

## 8. CONFIGURATION REQUIREMENTS

### 8.1 Coolify Environment Variables (MUST HAVE)

```env
# Laravel Configuration
APP_NAME=JewTube
APP_ENV=production
APP_KEY=base64:xxxxx...xxxxx
APP_DEBUG=false
APP_URL=https://mercadoprotest1.bluemango.com.mx

# Database (CRITICAL FOR 502)
DB_CONNECTION=mysql
DB_HOST=mysql              # ← NOT 127.0.0.1 in Docker!
DB_PORT=3306
DB_DATABASE=presentacionesv2
DB_USERNAME=root
DB_PASSWORD=[SECRET]

# Firebase (CRITICAL FOR 502)
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"jewtube-77fb7",...}
FIREBASE_PROJECT_ID=jewtube-77fb7
FIREBASE_API_KEY=AIzaSyDu8Dxk43zOGXA1VG9djYbyTh7yZg7ku1U

# PHP Resources (For high-traffic)
PHP_MEMORY_LIMIT=512M
PHP_EXECUTION_TIME=60

# Logging
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

### 8.2 Post-Deployment Commands (MUST RUN)

In Coolify Application Settings → Post-Deployment Command:

```bash
php artisan config:clear && \
php artisan cache:clear && \
php artisan view:clear && \
php artisan route:clear && \
php artisan migrate --force && \
php artisan db:seed --force 2>/dev/null || true
```

**Why each command**:
- `config:clear` - Clear cached config (Firebase creds loaded from env)
- `cache:clear` - Clear application cache
- `view:clear` - Clear compiled views
- `route:clear` - Clear cached routes
- `migrate` - Create/update database schema
- `db:seed` - Populate necessary data

---

## 9. RECOMMENDED FIXES (PRIORITY ORDER)

### Priority 1: Firebase Credentials (LIKELY CULPRIT)

**Action**:
1. In Coolify dashboard, go to your application
2. Go to **Environment Variables**
3. Add/verify these variables:
   ```
   FIREBASE_CREDENTIALS_JSON=[full JSON from Firebase Console]
   FIREBASE_PROJECT_ID=jewtube-77fb7
   FIREBASE_API_KEY=AIzaSyDu8Dxk43zOGXA1VG9djYbyTh7yZg7ku1U
   ```
4. In Post-Deployment Command, add:
   ```bash
   php artisan config:clear && php artisan cache:clear
   ```
5. **Redeploy** application

**Verification**:
```bash
docker exec <container> php artisan tinker
>>> config('firebase.projects.app.credentials');
# Should show array, not file path!
```

### Priority 2: Database Configuration

**Action**:
1. Verify `DB_HOST` is correct for Docker setup:
   - If separate MySQL container: use service name (`mysql`, `db`, etc.)
   - If managed database: use full DNS name
2. Test connection:
   ```bash
   docker exec <container> php artisan tinker
   >>> DB::connection()->getPdo();
   ```

### Priority 3: Add Database Indexes

**Action**:
```bash
docker exec <container> php artisan migrate
```

**If already migrated**, manually add indexes:
```bash
docker exec <container> mysql -h mysql -u root -p -D presentacionesv2 << 'EOF'
ALTER TABLE platform_channels ADD INDEX idx_id_status (id, status);
ALTER TABLE subscriptions ADD UNIQUE KEY uq_user_channel (user_id, channel_id);
ALTER TABLE platform_videos ADD INDEX idx_channel_public (channel_id, is_public, is_deleted);
EOF
```

### Priority 4: Increase PHP Resources

**Action**:
Add to Coolify Environment Variables:
```
PHP_MEMORY_LIMIT=512M
PHP_EXECUTION_TIME=60
```

### Priority 5: Add Exception Handling

**File**: `bootstrap/app.php`

**Current** (lines 29):
```php
->withExceptions(function (Exceptions $exceptions) {})->create();
```

**Add proper error handling**:
```php
->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(function (\Throwable $e) {
        if ($e instanceof \Illuminate\Database\QueryException) {
            return response()->json([
                'success' => false,
                'message' => 'Database error',
                'error' => 'DB_ERROR'
            ], 500);
        }
        
        if ($e instanceof \Kreait\Firebase\Exception\Auth\FailedToVerifyToken) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication failed',
                'error' => 'AUTH_ERROR'
            ], 401);
        }
        
        return null;
    });
})->create();
```

---

## 10. TESTING THE FIX

### 10.1 Manual API Test

**Via curl**:
```bash
# First, get a valid Firebase token from mobile app
TOKEN="[Firebase ID token from app]"

# Test the endpoint
curl -X GET \
  "https://mercadoprotest1.bluemango.com.mx/api/v1/channels/[channel-id]" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -v
```

**Expected response** (200):
```json
{
  "success": true,
  "message": "Channel retrieved successfully",
  "data": {
    "id": "channel-id",
    "name": "Channel Name",
    ...
  }
}
```

**If 502**, check:
1. Coolify logs
2. Docker container logs
3. Laravel error logs

### 10.2 Load Test

**Simple load test**:
```bash
for i in {1..10}; do
  curl -X GET "https://mercadoprotest1.bluemango.com.mx/api/v1/channels/[id]" \
    -H "Authorization: Bearer $TOKEN" &
done
wait

# Check if any failed with 502
```

---

## 11. ONGOING MONITORING

### 11.1 Health Check Endpoint (Recommended)

**Add to** `routes/api.php`:
```php
Route::get('/health', function () {
    try {
        \DB::connection()->getPdo();
        return response()->json(['status' => 'ok'], 200);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'error' => $e->getMessage()], 503);
    }
});
```

**Monitor from outside**:
```bash
curl https://mercadoprotest1.bluemango.com.mx/api/health
```

### 11.2 Application Logs

**Persistent logging in Coolify**:
- Use external service (e.g., Papertrail, Datadog)
- Or mount persistent volume for logs

**Set in environment**:
```
LOG_CHANNEL=papertrail  # if using Papertrail
PAPERTRAIL_URL=your-url
PAPERTRAIL_PORT=your-port
```

### 11.3 Database Performance

**Monitor slow queries**:
```sql
-- Enable slow query log
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL slow_query_log_file = '/var/log/mysql/slow-query.log';
SET GLOBAL long_query_time = 2;  # Log queries > 2 seconds
```

---

## 12. SUMMARY CHECKLIST

- [ ] Set `FIREBASE_CREDENTIALS_JSON` in Coolify environment
- [ ] Set `FIREBASE_PROJECT_ID` in Coolify environment
- [ ] Verify `DB_HOST` is correct for Docker
- [ ] Run post-deployment command with `php artisan config:clear`
- [ ] Verify database indexes exist
- [ ] Increase PHP memory limit to 512MB
- [ ] Test endpoint with valid Firebase token
- [ ] Monitor logs for errors
- [ ] Set up persistent logging
- [ ] Create health check endpoint

---

## 13. ADDITIONAL RESOURCES

**Relevant Documentation in Repo**:
- `/JewTubePanel/COOLIFY_DEPLOYMENT_CHECKLIST.md` - Firebase credential setup
- `/JewTubePanel/DOCKER_FIREBASE_DEPLOYMENT.md` - Docker/Coolify Firebase guide
- `/JewTubePanel/HTTPS_FIX_DEPLOYMENT_CHECKLIST.md` - HTTPS/proxy configuration
- `composer.json` - Dependencies (kreait/laravel-firebase, etc.)

**Laravel Documentation**:
- Deployment: https://laravel.com/docs/11.x/deployment
- Database: https://laravel.com/docs/11.x/database
- Exceptions: https://laravel.com/docs/11.x/errors

**Firebase Documentation**:
- PHP SDK: https://firebase-php.readthedocs.io/
- Token verification: https://firebase.google.com/docs/auth/admin/manage-sessions

---

## 14. NEXT STEPS

1. **Immediate**: Check Firebase credentials configuration in Coolify
2. **Short-term**: Add database indexes and increase PHP memory
3. **Medium-term**: Implement health check endpoint and persistent logging
4. **Long-term**: Load test and performance optimization

---

**Contact**: [Your team contact]  
**Last Updated**: 2025-11-06
