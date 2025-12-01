# Coolify Literal Mode - Firebase Credentials Fix

**Date**: 2025-10-28
**Issue**: FirebaseCredentialsProvider not properly handling Coolify "literal" mode JSON
**Status**: Code updated, ready for testing

---

## What Changed

You mentioned that FIREBASE_CREDENTIALS_JSON is set as **"literal" in Coolify**, which means the JSON string should already be properly formatted. I've updated the code to handle this correctly.

### Changes Made

1. **Enhanced environment variable reading** (FirebaseCredentialsProvider.php):
   - Now tries multiple methods to read the env var: `env()`, `getenv()`, `$_ENV`, `$_SERVER`
   - This ensures compatibility with different Coolify configurations

2. **Smarter newline handling**:
   - Only converts escaped newlines if actual newlines are missing
   - Logs detailed analysis of private key format
   - Alerts if BEGIN/END markers are missing

3. **Created diagnostic script** (`debug_env_raw.php`):
   - Shows exactly what PHP receives from Coolify
   - Compares different methods of reading env vars
   - Identifies if there's a mismatch between sources

---

## Testing Steps

### Step 1: Run the Raw Environment Diagnostic

On your production server:

```bash
cd /var/www/html
php debug_env_raw.php
```

**What to look for**:
```
✓ Found in $_ENV
✓ Valid JSON
✓ Has BEGIN marker: YES  ← Must be YES
✓ Has END marker: YES    ← Must be YES
✓ All sources return the same value
```

**If you see**:
- "NO" for BEGIN/END markers → Your literal JSON is corrupted
- "Different values from different sources" → env var reading issue
- "NOT found" → env var not set or wrong name

### Step 2: Clear Caches and Restart

```bash
# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear

# Restart services
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx
```

### Step 3: Check Enhanced Logs

The updated FirebaseCredentialsProvider now logs detailed private key analysis:

```bash
tail -50 storage/logs/laravel.log | grep -A 10 "Private key format analysis"
```

**Expected output**:
```
[INFO] Private key format analysis
       has_begin_marker: true
       has_end_marker: true
       has_actual_newlines: true
       has_escaped_newlines: false
       first_50_chars: -----BEGIN PRIVATE KEY-----\nMIIEvQI...
```

**If you see**:
- `has_begin_marker: false` → JSON is corrupted in Coolify
- `has_escaped_newlines: true` + `has_actual_newlines: false` → Need to change Coolify setting

### Step 4: Run Original Diagnostics

```bash
# Check credentials format
php check_firebase_credentials_json.php

# Should now show:
# ✓ Has BEGIN marker: Yes
# ✓ Has END marker: Yes

# Test connection
php check_firebase_connection.php

# Should show:
# ✓ Connected to Firebase! Found X categories
```

### Step 5: Test Web Interface

1. Open production website
2. Hard refresh (Ctrl+Shift+R)
3. Verify real categories appear (NOT "Torah Study", "Jewish History")

---

## Understanding Coolify "Literal" Mode

### What "Literal" Means

When you set a variable as "literal" in Coolify:
- The value is passed **as-is** to the container
- No escaping or processing by Coolify
- Newlines in the text remain as actual newlines

### Correct Format for Literal Mode

Your FIREBASE_CREDENTIALS_JSON in Coolify should look like:

```json
{"type":"service_account","project_id":"jewtube-77fb7","private_key":"-----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqh...\n-----END PRIVATE KEY-----\n","client_email":"..."}
```

**Important**:
- Single line (minified JSON)
- `\n` in the private_key are **literal characters** (not actual line breaks)
- No extra quotes around the JSON
- No spaces in the wrong places

### How to Verify Your Literal JSON

**Option 1: Use the generator script** (on local machine):
```bash
php generate_clean_credentials_json.php ~/path/to/firebase-credentials.json
# Copy the output
```

**Option 2: Manually check in Coolify**:
1. Go to Environment Variables
2. Click on FIREBASE_CREDENTIALS_JSON
3. The value should be a single long line starting with `{"`
4. The private_key should have `\n` characters (not actual line breaks)

---

## Troubleshooting

### Issue: "NOT found in $_ENV"

**Cause**: Environment variable not being passed to PHP

**Fix**:
1. Check variable name is exactly `FIREBASE_CREDENTIALS_JSON`
2. Verify it's enabled in Coolify
3. Redeploy the application
4. Restart services

### Issue: "Different values from different sources"

**Cause**: Laravel's env() helper reading cached config

**Fix**:
```bash
# Remove config cache file
rm -f bootstrap/cache/config.php

# Clear all caches
php artisan config:clear
php artisan cache:clear
```

### Issue: "Has BEGIN marker: NO"

**Cause**: JSON in Coolify is corrupted or incomplete

**Fix**:
1. Run `php generate_clean_credentials_json.php` locally
2. Copy the entire output (one long line)
3. Replace FIREBASE_CREDENTIALS_JSON in Coolify
4. Make sure it's set as "literal"
5. Redeploy

### Issue: "Has actual newlines: NO, Has escaped newlines: YES"

**Cause**: JSON has literal `\n` text but they're not being interpreted

**Good News**: The updated code will now convert these automatically!

**Verify**:
```bash
tail -20 storage/logs/laravel.log | grep "Converted escaped newlines"
# Should show: [INFO] Converted escaped newlines to actual newlines
```

---

## Code Changes Reference

### FirebaseCredentialsProvider.php

**Before**:
```php
$credentialsJson = env('FIREBASE_CREDENTIALS_JSON');
```

**After**:
```php
$credentialsJson = env('FIREBASE_CREDENTIALS_JSON')
    ?? getenv('FIREBASE_CREDENTIALS_JSON')
    ?? $_ENV['FIREBASE_CREDENTIALS_JSON']
    ?? $_SERVER['FIREBASE_CREDENTIALS_JSON']
    ?? null;
```

**Why**: Tries multiple methods to read the variable, ensuring Coolify literal mode compatibility.

---

**Before**:
```php
if (strpos($decoded['private_key'], '\\n') !== false) {
    $decoded['private_key'] = str_replace('\\n', "\n", $decoded['private_key']);
}
```

**After**:
```php
$hasActualNewlines = strpos($pk, "\n") !== false;
$hasEscapedNewlines = strpos($pk, '\\n') !== false;

// Only convert if needed
if ($hasEscapedNewlines && !$hasActualNewlines) {
    $decoded['private_key'] = str_replace('\\n', "\n", $decoded['private_key']);
}
```

**Why**: Only converts if actually needed, preserving literal newlines from Coolify.

---

## Next Steps

1. ✅ **Run diagnostic on production**:
   ```bash
   php debug_env_raw.php
   ```

2. ✅ **Check logs for private key analysis**:
   ```bash
   tail -50 storage/logs/laravel.log | grep "Private key format"
   ```

3. ✅ **If BEGIN/END markers are missing**:
   - Your literal JSON in Coolify is corrupted
   - Use `generate_clean_credentials_json.php` to create correct JSON
   - Replace in Coolify and redeploy

4. ✅ **If all checks pass**:
   - Clear caches
   - Restart services
   - Test web interface

---

## Success Criteria

✅ `debug_env_raw.php` shows:
- "Has BEGIN marker: YES"
- "Has END marker: YES"
- "All sources return the same value"

✅ Laravel logs show:
- "Private key format analysis: has_begin_marker: true"
- "Private key format analysis: has_end_marker: true"

✅ `check_firebase_connection.php` shows:
- "Connected to Firebase! Found X categories"
- Real category names (not fallback data)

✅ Web interface shows:
- Real categories and videos
- No "Torah Study", "Jewish History" fallback data

---

**Status**: Code ready for testing. Run `debug_env_raw.php` first to see what PHP is receiving from Coolify.
