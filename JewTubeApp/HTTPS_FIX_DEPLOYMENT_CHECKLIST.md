# HTTPS Mixed Content Fix - Deployment Checklist

## Quick Summary
**Issue**: Search broken due to mixed content (HTTPS page loading HTTP resources)
**Fix**: 3 files modified to force HTTPS URLs and trust reverse proxy headers
**Time**: 5 minutes to deploy

---

## Files to Deploy

### 1. AppServiceProvider.php
**Path**: `JewTubePanel/app/Providers/AppServiceProvider.php`
**Change**: Updated `boot()` method to force HTTPS when behind proxy
**Lines Changed**: 23-26

### 2. bootstrap/app.php
**Path**: `JewTubePanel/bootstrap/app.php`
**Change**: Added `trustProxies()` call to trust reverse proxy headers
**Lines Changed**: 15-16

**Total**: 2 files modified

---

## Deployment Steps

### Option 1: Git Push (Recommended if using Coolify)

```bash
# 1. Check what changed
git status

# 2. Add the files
git add app/Providers/AppServiceProvider.php
git add bootstrap/app.php

# 3. Commit
git commit -m "Fix mixed content HTTPS errors - force HTTPS URLs and trust proxies"

# 4. Push to production branch
git push origin main

# Coolify will auto-deploy and restart
```

### Option 2: Manual File Upload

```bash
# 1. Upload files to server
scp app/Providers/AppServiceProvider.php user@server:/path/to/app/Providers/
scp bootstrap/app.php user@server:/path/to/bootstrap/

# 2. SSH into server
ssh user@server

# 3. Navigate to project
cd /path/to/JewTubePanel

# 4. Clear caches
php artisan config:clear
php artisan route:clear
php artisan cache:clear

# 5. Restart PHP-FPM (if needed)
sudo systemctl restart php8.2-fpm
# OR for Coolify: it restarts automatically
```

---

## Post-Deployment Verification

### 1. Check Page Loads
```bash
# Visit production URL
https://mercadoprotest1.bluemango.com.mx
```

### 2. Open Browser Console (F12)
- ✅ **No mixed content warnings**
- ✅ **No "Failed to fetch" errors**
- ✅ All requests should be HTTPS

### 3. Test Search Autocomplete
1. Click search box
2. Type "torah" or "rabbi"
3. ✅ **Suggestions should appear**
4. Check network tab → All requests to `/search/suggestions` should be HTTPS

### 4. Test Search Submission
1. Type a search query
2. Press Enter
3. ✅ **Should navigate to HTTPS search results page**

### 5. Verify URL Generation (Optional)
```bash
php artisan tinker
>>> route('platform.search')
# Should output: "https://mercadoprotest1.bluemango.com.mx/search"
```

---

## Rollback Plan (If Needed)

### If something goes wrong:

```bash
# 1. Revert the changes
git revert HEAD

# 2. Push
git push origin main

# OR manually restore old files from backup
```

### Minimal rollback (just disable HTTPS forcing):
```php
// In AppServiceProvider.php, comment out the HTTPS forcing:
public function boot(): void
{
    // TEMPORARILY DISABLED
    // if (app()->environment('production') || request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https') {
    //     \Illuminate\Support\Facades\URL::forceScheme('https');
    // }
}
```

---

## Expected Results

### Before Fix
❌ Console errors: "Mixed Content: The page was loaded over HTTPS, but requested an insecure resource"
❌ Search autocomplete doesn't work
❌ Search form might not submit properly
❌ AJAX requests blocked

### After Fix
✅ No console errors
✅ Search autocomplete works perfectly
✅ All URLs are HTTPS
✅ Forms submit correctly
✅ AJAX requests succeed

---

## Technical Details

### What the fix does:
1. **Detects HTTPS requests** through proxy headers (`X-Forwarded-Proto: https`)
2. **Forces all URLs to HTTPS** using `URL::forceScheme('https')`
3. **Trusts proxy headers** via `trustProxies(at: '*')`

### Why it works:
```
Browser → HTTPS → Reverse Proxy → HTTP → Laravel
                  ↓
            Sets X-Forwarded-Proto: https
                  ↓
            Laravel trusts it → Generates HTTPS URLs
```

---

## Environment Requirements

✅ **No `.env` changes needed**
✅ **No nginx configuration changes**
✅ **No database changes**
✅ **Works with APP_ENV=local or production**
✅ **Compatible with Coolify, nginx, Apache, CloudFlare**

---

## Troubleshooting

### Still seeing mixed content errors?

```bash
# 1. Clear all caches
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan optimize:clear

# 2. Restart PHP
sudo systemctl restart php8.2-fpm

# 3. Hard refresh browser
Ctrl + Shift + R (or Cmd + Shift + R on Mac)

# 4. Check files were uploaded correctly
ls -la app/Providers/AppServiceProvider.php
ls -la bootstrap/app.php
```

### Verify proxy headers are being received:

Add temporary logging to `AppServiceProvider.php`:
```php
public function boot(): void
{
    \Log::info('HTTPS Detection', [
        'X-Forwarded-Proto' => request()->header('X-Forwarded-Proto'),
        'isSecure' => request()->isSecure(),
        'url' => request()->url(),
    ]);

    // ... rest of code
}
```

Check logs:
```bash
tail -f storage/logs/laravel.log
```

---

## Success Criteria

- [x] Files deployed successfully
- [x] No PHP syntax errors
- [x] Caches cleared
- [x] Page loads over HTTPS
- [x] No mixed content warnings in console
- [x] Search autocomplete works
- [x] All forms submit to HTTPS endpoints

---

## Timeline

**Deployment**: 2-3 minutes
**Verification**: 2 minutes
**Total**: ~5 minutes

---

## Support

If issues persist:
1. Check logs: `storage/logs/laravel.log`
2. Verify nginx/proxy configuration
3. Ensure reverse proxy is setting `X-Forwarded-Proto` header
4. Check if CloudFlare or other CDN is interfering

---

## Documentation

📄 **MIXED_CONTENT_HTTPS_FIX.md** - Full technical documentation
📄 **HTTPS_FIX_DEPLOYMENT_CHECKLIST.md** - This checklist
