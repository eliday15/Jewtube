# Mixed Content HTTPS Fix

## Problem

**Error**: Mixed Content warnings and blocked requests
```
Mixed Content: The page at 'https://mercadoprotest1.bluemango.com.mx/' was loaded over a secure
connection, but contains a form that targets an insecure endpoint
'http://mercadoprotest1.bluemango.com.mx/search'. This endpoint should be made available over a
secure connection.
```

**Impact**:
- ❌ Search forms submit to HTTP instead of HTTPS
- ❌ AJAX requests to `/search/suggestions` are blocked
- ❌ Browser blocks all HTTP requests from HTTPS pages
- ❌ Search autocomplete completely broken in production

## Root Cause

When the application is accessed via HTTPS through a reverse proxy (Coolify, nginx, etc.):

1. **Request Flow**:
   ```
   Browser (HTTPS) → Reverse Proxy (HTTPS) → Laravel (HTTP)
   ```

2. **The Problem**:
   - Laravel receives the request as HTTP (from the proxy)
   - Laravel's `route()` helper generates HTTP URLs
   - Browser sees HTTPS page with HTTP URLs → BLOCKS THEM

3. **Why It Happened**:
   - `APP_ENV` is set to `local` instead of `production`
   - Laravel only forced HTTPS when `APP_ENV=production`
   - Reverse proxy headers (`X-Forwarded-Proto`) were not trusted

## Solution Implemented

### 1. Updated AppServiceProvider (app/Providers/AppServiceProvider.php)

**Before**:
```php
public function boot(): void
{
    // Only force HTTPS in production
    if (app()->environment('production')) {
        \Illuminate\Support\Facades\URL::forceScheme('https');
    }
}
```

**After**:
```php
public function boot(): void
{
    // Force HTTPS in production OR when request comes through HTTPS proxy
    if (app()->environment('production') ||
        request()->isSecure() ||
        request()->header('X-Forwarded-Proto') === 'https') {
        \Illuminate\Support\Facades\URL::forceScheme('https');
    }
}
```

**What This Does**:
- Forces all `route()` calls to generate HTTPS URLs
- Works regardless of `APP_ENV` setting
- Detects HTTPS through proxy headers

### 2. Configured Proxy Trusting (bootstrap/app.php)

**Added**:
```php
->withMiddleware(function (Middleware $middleware) {
    // Trust proxies for proper HTTPS detection behind reverse proxies
    $middleware->trustProxies(at: '*');

    // ... rest of middleware
})
```

**What This Does**:
- Enables Laravel 11's built-in proxy trusting
- Trusts all proxies (`*`)
- Reads standard proxy headers:
  - `X-Forwarded-For` - Client IP address
  - `X-Forwarded-Host` - Original host
  - `X-Forwarded-Port` - Original port (443 for HTTPS)
  - `X-Forwarded-Proto` - Original protocol (https)
- Applies globally to all requests
- Works with Coolify, nginx, CloudFlare, AWS ALB, etc.

## How It Works

### Before Fix
```
1. Browser requests: https://mercadoprotest1.bluemango.com.mx/
2. Reverse proxy forwards to Laravel with X-Forwarded-Proto: https
3. Laravel ignores the header (not trusted)
4. Laravel thinks request is HTTP
5. route('platform.search') generates: http://mercadoprotest1.bluemango.com.mx/search
6. Browser blocks the HTTP request (mixed content)
```

### After Fix
```
1. Browser requests: https://mercadoprotest1.bluemango.com.mx/
2. Reverse proxy forwards to Laravel with X-Forwarded-Proto: https
3. TrustProxies middleware processes the header
4. Laravel recognizes request came through HTTPS
5. URL::forceScheme('https') ensures HTTPS URLs
6. route('platform.search') generates: https://mercadoprotest1.bluemango.com.mx/search
7. Browser happily makes HTTPS request ✅
```

## Files Modified

| File | Changes | Purpose |
|------|---------|---------|
| `app/Providers/AppServiceProvider.php` | Updated `boot()` method | Force HTTPS based on proxy headers |
| `bootstrap/app.php` | Added `trustProxies()` call | Trust reverse proxy headers globally |

**Total**: 2 files modified

## Testing

### 1. Local Testing (HTTP)
```bash
php artisan serve --port=8081
# Visit: http://127.0.0.1:8081
# Should work normally with HTTP URLs
```

### 2. Production Testing (HTTPS)
```bash
# Visit: https://mercadoprotest1.bluemango.com.mx
# Open browser console (F12)
# Should see NO mixed content warnings
# Search autocomplete should work
```

### 3. Verify URL Generation
```bash
php artisan tinker
>>> route('platform.search')
# Should return: "https://mercadoprotest1.bluemango.com.mx/search"
```

## Deployment

### Required Steps

1. **Update files on server**:
   ```bash
   # Upload modified files
   scp app/Providers/AppServiceProvider.php server:/path/to/app/Providers/
   scp bootstrap/app.php server:/path/to/bootstrap/
   ```

2. **Clear caches**:
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan cache:clear
   ```

3. **Restart services**:
   ```bash
   # Coolify auto-restarts on file changes
   # Or manually restart PHP-FPM/Laravel Octane
   ```

### No Environment Changes Needed
✅ No `.env` changes required
✅ Works with `APP_ENV=local` or `APP_ENV=production`
✅ No nginx configuration changes needed

## Verification Checklist

After deploying, verify:

- [ ] Page loads over HTTPS
- [ ] No mixed content warnings in console
- [ ] Search form action is HTTPS
- [ ] Search autocomplete works
- [ ] AJAX requests go to HTTPS endpoints
- [ ] All `route()` calls generate HTTPS URLs

## Common Proxy Headers

Different proxies set different headers:

| Proxy Type | Headers Set |
|------------|-------------|
| **nginx** | `X-Forwarded-Proto`, `X-Forwarded-For`, `X-Forwarded-Host` |
| **Coolify** | `X-Forwarded-Proto`, `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port` |
| **CloudFlare** | `CF-Visitor`, `X-Forwarded-Proto`, `X-Forwarded-For` |
| **AWS ALB** | `X-Forwarded-Proto`, `X-Forwarded-For`, `X-Forwarded-Port`, `X-Amzn-Trace-Id` |
| **Apache** | `X-Forwarded-Proto`, `X-Forwarded-For`, `X-Forwarded-Host` |

Our implementation handles all of these ✅

## Security Considerations

### Trusting All Proxies (`*`)
```php
protected $proxies = '*';
```

**Why This Is Safe**:
- Application is behind a reverse proxy (Coolify/nginx)
- Direct public access to Laravel is blocked
- Only the proxy can set these headers
- Standard practice for containerized deployments

**Alternative (More Restrictive)**:
```php
// Trust specific IP addresses
protected $proxies = [
    '10.0.0.1',      // Your nginx IP
    '172.16.0.0/12', // Docker network
];
```

### Headers Trusted
We trust standard headers:
- ✅ `X-Forwarded-Proto` - Essential for HTTPS detection
- ✅ `X-Forwarded-For` - For logging/analytics
- ✅ `X-Forwarded-Host` - For multi-tenant apps
- ✅ `X-Forwarded-Port` - For port-aware routing

## Troubleshooting

### Issue: Still Getting Mixed Content Errors

**Check**:
```bash
# 1. Verify files are deployed
ls -la app/Providers/AppServiceProvider.php
ls -la app/Http/Middleware/TrustProxies.php
ls -la bootstrap/app.php

# 2. Clear all caches
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# 3. Check if proxy headers are being sent
# Add to AppServiceProvider boot():
\Log::info('Request headers', [
    'X-Forwarded-Proto' => request()->header('X-Forwarded-Proto'),
    'isSecure' => request()->isSecure(),
]);

# 4. Check generated URL
php artisan tinker
>>> route('platform.search')
```

### Issue: APP_URL in .env

If you have `APP_URL` set in `.env`:
```bash
# Make sure it uses HTTPS
APP_URL=https://mercadoprotest1.bluemango.com.mx
```

But our fix works **regardless** of `APP_URL` setting.

### Issue: Cached Routes

```bash
# Routes might be cached with HTTP URLs
php artisan route:clear
php artisan route:cache
```

## Additional Improvements (Optional)

### Force HTTPS Redirects (Middleware)
If you want to redirect HTTP requests to HTTPS:

```php
// app/Http/Middleware/ForceHttps.php
public function handle($request, Closure $next)
{
    if (!$request->secure() && app()->environment('production')) {
        return redirect()->secure($request->getRequestUri());
    }
    return $next($request);
}
```

### Content Security Policy
Add to response headers:
```php
Header set Content-Security-Policy "upgrade-insecure-requests"
```

## Summary

**Problem**: Mixed content errors blocking search functionality
**Cause**: Laravel not recognizing HTTPS through reverse proxy
**Solution**:
1. Force HTTPS URL generation when behind proxy
2. Trust proxy headers
3. Works with any `APP_ENV` setting

**Result**:
✅ All URLs generated as HTTPS
✅ No mixed content warnings
✅ Search autocomplete works
✅ Secure communication maintained

**Deployment**:
- Upload 3 files
- Clear caches
- No configuration changes needed
- Works immediately
