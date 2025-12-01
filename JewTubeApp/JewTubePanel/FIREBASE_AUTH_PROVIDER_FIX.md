# Firebase Auth Provider Fix - Production Issue

**Date**: 2025-10-28
**Issue**: FirebaseAuthServiceProvider failing with "No such file or directory"
**Error**: `SplFileObject::__construct(/var/www/html/storage/firebase/firebase_credentials.json)`

---

## Problem Analysis

### The Error
```
Internal Server Error
Kreait\Firebase\Exception\InvalidArgumentException
SplFileObject::__construct(/var/www/html/storage/firebase/firebase_credentials.json):
Failed to open stream: No such file or directory

at vendor/kreait/firebase-php/src/Firebase/Factory.php:183
```

### Root Causes

1. **Corrupted FIREBASE_CREDENTIALS_JSON** - Has extra spaces in private key:
   - `"-----BEGIN PRIVATE    KEY-----"` (extra spaces after PRIVATE)
   - Random spaces in base64 lines: `"Jna6zfe   XaS1dwrvNZX"`
   - Spaces in URLs: `"https://accounts.google   .com"`

2. **Cached Config** - Laravel may have cached the old configuration before FirebaseCredentialsProvider ran

3. **Private Key Format Invalid** - Even after decoding, the private key is missing BEGIN/END markers

---

## Solution Steps

### Step 1: Set Clean JSON in Coolify ✅ USER MUST DO THIS

**Current Problem**: Your FIREBASE_CREDENTIALS_JSON has corrupted formatting with extra spaces.

**Fix**: Replace FIREBASE_CREDENTIALS_JSON in Coolify with this clean format:

```json
{"type":"service_account","project_id":"jewtube-77fb7","private_key_id":"YOUR_KEY_ID","private_key":"-----BEGIN PRIVATE KEY-----\nYOUR_ACTUAL_KEY_CONTENT_HERE\n-----END PRIVATE KEY-----\n","client_email":"YOUR_CLIENT_EMAIL","client_id":"YOUR_CLIENT_ID","auth_uri":"https://accounts.google.com/o/oauth2/auth","token_uri":"https://oauth2.googleapis.com/token","auth_provider_x509_cert_url":"https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url":"YOUR_CERT_URL","universe_domain":"googleapis.com"}
```

**Important Notes**:
- Use **single quotes** around the entire JSON in Coolify/env
- The `\n` in private_key should be literal backslash-n (not actual newlines)
- No extra spaces anywhere
- Minified (single line, no formatting)

**How to Get Clean JSON**:
```bash
# From your downloaded credentials file
cat firebase-credentials.json | jq -c .
```

### Step 2: Clear ALL Caches on Production

After setting the clean JSON in Coolify, run these commands on production:

```bash
cd /path/to/JewTubePanel

# Clear ALL caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

# If using OPcache, restart PHP-FPM
sudo systemctl restart php8.2-fpm  # or your PHP version
```

**Why This Matters**:
- `php artisan config:cache` caches environment variables
- Once cached, changes to .env or Coolify env vars are IGNORED
- FirebaseCredentialsProvider runs during bootstrap, but if config is cached, it may not set the temp file path correctly

### Step 3: Verify Credentials After Clear

```bash
# Check if credentials are being loaded
php check_firebase_credentials_json.php

# Expected output:
# ✓ FIREBASE_CREDENTIALS_JSON is set
# ✓ JSON is valid
# ✓ Required fields present
# ✓ FIREBASE_CREDENTIALS file exists
# Private Key Analysis:
#   - Has BEGIN marker: Yes
#   - Has END marker: Yes
#   - Has newlines: Yes
```

### Step 4: Test Firebase Connection

```bash
php check_firebase_connection.php

# Expected output:
# ✓ Firebase connection successful
# ✓ Project ID: jewtube-77fb7
# ✓ Found X categories
# ✓ Found Y videos
```

### Step 5: Test Web Page

Visit your production URL and verify:
- ✅ Real categories appear (not fallback data)
- ✅ Real videos appear with correct thumbnails
- ✅ No "Video Deleted" placeholders

---

## Why This Happens

### Config Caching Issue

When you run `php artisan config:cache`, Laravel:
1. Reads all .env variables
2. Caches them to `bootstrap/cache/config.php`
3. Stops reading .env file entirely

**The Problem**:
- FirebaseCredentialsProvider sets environment variables dynamically during bootstrap
- But if config is cached, it may use old cached values instead
- The cached config might point to a non-existent file path

### Service Provider Order

The order providers load matters:
1. `FirebaseCredentialsProvider` (runs EARLY - creates temp file)
2. `Kreait\Laravel\Firebase\FirebaseServiceProvider` (loads credentials from file)
3. `FirebaseAuthServiceProvider` (uses FirebaseAuth from container)

If config is cached between steps 1 and 2, step 2 may not see the updated FIREBASE_CREDENTIALS environment variable.

---

## Verification Checklist

Run these checks after fixing:

### 1. Environment Variables Check
```bash
php artisan tinker --execute="
  dump('Has JSON: ' . (env('FIREBASE_CREDENTIALS_JSON') ? 'Yes' : 'No'));
  dump('Credentials File: ' . env('FIREBASE_CREDENTIALS'));
  dump('Project ID: ' . env('FIREBASE_PROJECT_ID'));
"
```

**Expected**:
```
"Has JSON: Yes"
"Credentials File: /var/www/html/storage/app/firebase/credentials_[hash].json"
"Project ID: jewtube-77fb7"
```

### 2. Temp File Check
```bash
ls -la storage/app/firebase/

# Should show:
# credentials_[hash].json
```

### 3. File Content Check
```bash
cat storage/app/firebase/credentials_*.json | jq .private_key | head -1

# Should show:
# "-----BEGIN PRIVATE KEY-----\nMIIEvQI..."
# NOT "-----BEGIN PRIVATE    KEY-----" (no extra spaces)
```

### 4. Laravel Logs Check
```bash
tail -100 storage/logs/laravel.log | grep -i firebase

# Look for:
# [INFO] Firebase credentials loaded from JSON env var
#       temp_path: /var/www/html/storage/app/firebase/credentials_[hash].json
#       project_id: jewtube-77fb7
```

### 5. Web Interface Check
- Visit production URL
- Should NOT see fallback categories (Torah Study, Jewish History, etc.)
- Should see real categories and videos from Firebase

---

## Troubleshooting

### Issue: Still showing fallback data after clearing caches

**Possible Causes**:
1. Coolify hasn't redeployed with new env var
2. JSON still has formatting issues
3. Web server needs restart

**Fix**:
```bash
# Force Coolify redeploy
# (Use Coolify dashboard to redeploy)

# OR manually restart all services
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx  # or apache2
```

### Issue: Private key still shows as INVALID

**Possible Causes**:
1. JSON hasn't been updated in Coolify
2. FirebaseCredentialsProvider's str_replace isn't working
3. Original JSON has double-escaped newlines (`\\\\n`)

**Fix**:
```bash
# Check what's actually in the environment
php artisan tinker --execute="
  \$json = env('FIREBASE_CREDENTIALS_JSON');
  \$decoded = json_decode(\$json, true);
  dump('Private Key First 100 chars: ' . substr(\$decoded['private_key'], 0, 100));
"

# Should show:
# "Private Key First 100 chars: -----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqh..."
# NOT "-----BEGIN PRIVATE    KEY-----\nMII..." (no extra spaces)
```

### Issue: Temp file not being created

**Possible Causes**:
1. Permissions issue on storage/app/firebase/
2. FirebaseCredentialsProvider not running

**Fix**:
```bash
# Check permissions
ls -ld storage/app/firebase/
# Should show: drwxr-xr-x (755) owned by web server user

# Fix if needed
mkdir -p storage/app/firebase
chmod 775 storage/app/firebase
chown -R www-data:www-data storage/app/firebase  # Replace www-data with your user
```

### Issue: Config cache persisting

**Nuclear Option**:
```bash
# Delete ALL cached files
rm -f bootstrap/cache/config.php
rm -f bootstrap/cache/routes.php
rm -f bootstrap/cache/packages.php
rm -f bootstrap/cache/services.php

# Clear all Laravel caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

# Restart PHP and web server
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx
```

---

## Prevention

### Best Practices

1. **Never cache config in development**:
   ```bash
   php artisan config:clear  # Always run this in dev
   ```

2. **Only cache config in production if needed**:
   ```bash
   # Only if you need performance boost
   php artisan config:cache

   # But remember: any env changes require re-cache
   ```

3. **Validate JSON before setting**:
   ```bash
   # Test JSON is valid
   echo 'YOUR_JSON' | jq .

   # Test private key has no extra spaces
   echo 'YOUR_JSON' | jq -r .private_key | head -1
   # Should show: -----BEGIN PRIVATE KEY----- (no extra spaces)
   ```

4. **Use diagnostic scripts regularly**:
   ```bash
   # Before deployment
   php check_firebase_credentials_json.php
   php check_firebase_connection.php
   ```

---

## Quick Fix Summary

**For USER to do NOW**:

1. **Get clean JSON**:
   ```bash
   # On your local machine where you have the credentials file
   cat ~/path/to/firebase-credentials.json | jq -c .
   ```

2. **Set in Coolify**:
   - Go to Coolify dashboard
   - Find JewTubePanel environment variables
   - Update FIREBASE_CREDENTIALS_JSON with clean JSON
   - Use single quotes around JSON
   - Save and redeploy

3. **Clear caches on production**:
   ```bash
   cd /var/www/html
   php artisan config:clear
   php artisan cache:clear
   php artisan optimize:clear
   ```

4. **Restart services**:
   ```bash
   sudo systemctl restart php8.2-fpm
   sudo systemctl restart nginx
   ```

5. **Verify**:
   ```bash
   php check_firebase_credentials_json.php
   php check_firebase_connection.php
   ```

6. **Test in browser** - Visit production URL

---

## Status

- ✅ Code fixes complete (FirebaseCredentialsProvider enhanced)
- ✅ Diagnostic scripts created
- ⏳ **USER ACTION REQUIRED**: Set clean JSON in Coolify
- ⏳ **USER ACTION REQUIRED**: Clear caches on production
- ⏳ Verify fix works

---

## Related Documentation

- [PRODUCTION_FIREBASE_JSON_FIX.md](PRODUCTION_FIREBASE_JSON_FIX.md) - Original fix documentation
- [VIDEO_DELETED_PERMANENT_FIX.md](VIDEO_DELETED_PERMANENT_FIX.md) - Related video validation fixes
- [check_firebase_credentials_json.php](check_firebase_credentials_json.php) - Diagnostic script
- [check_firebase_connection.php](check_firebase_connection.php) - Connection test script

---

**Next Steps**: User must update Coolify env var with clean JSON and clear all caches.
