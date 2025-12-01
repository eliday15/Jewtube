# Production Firebase Connection Issue 🔥

## Problem

Your production server is showing **fallback/sample data** instead of your real Firebase data:

**Categories Shown (Hardcoded Fallback)**:
- Torah Study
- Jewish History
- Kosher Cooking
- Hebrew Language
- Jewish Music
- Philosophy
- Holidays
- Kids Content

**Sample Video**:
- "Jewish History - The Temple Era" by Jewish Heritage TV

These are **not from your Firebase** - they're hardcoded fallback values in `HomeController.php`!

---

## Root Cause

The Laravel admin panel **cannot connect to your Firebase project**, so it's using fallback data defined in the code. This happens when:

1. Firebase credentials are missing/incorrect
2. Wrong Firebase Project ID
3. Firebase project is empty
4. Network/firewall issues

---

## Where Fallback Data is Defined

### File: `app/Http/Controllers/Platform/HomeController.php`

**Lines 148-158** (Hardcoded Categories):
```php
// Default categories if none in Firebase
return collect([
    (object)['id' => '1', 'name' => 'Torah Study'],
    (object)['id' => '2', 'name' => 'Jewish History'],
    (object)['id' => '3', 'name' => 'Kosher Cooking'],
    (object)['id' => '4', 'name' => 'Hebrew Language'],
    (object)['id' => '5', 'name' => 'Jewish Music'],
    (object)['id' => '6', 'name' => 'Philosophy'],
    (object)['id' => '7', 'name' => 'Holidays'],
    (object)['id' => '8', 'name' => 'Kids Content']
]);
```

**Lines 106-127** (Sample Videos):
```php
if ($items->isEmpty()) {
    \Log::info('No videos found in Firebase, using sample data');
    $allVideos = $this->getSampleVideos(); // ← Sample video data
    // ...
}
```

---

## Diagnostic Steps

### Step 1: Run Diagnostic Script

Upload `check_firebase_connection.php` to your production server and run:

```bash
cd /path/to/JewTubePanel
php check_firebase_connection.php
```

This will show:
- ✅ or ✗ for each environment variable
- Whether credentials file exists and is valid
- Whether Firebase connection works
- What data is actually being fetched

### Step 2: Check Your .env File

Your production `.env` file **MUST** have these variables:

```bash
# Required: Your Firebase Project ID
FIREBASE_PROJECT_ID=your-actual-project-id

# Required: Credentials (choose ONE method)

# Method 1: JSON in environment variable (Docker/Coolify)
FIREBASE_CREDENTIALS_JSON='{"type":"service_account","project_id":"your-project",...}'

# Method 2: File path (traditional hosting)
FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json

# Optional but recommended
FIREBASE_API_KEY=your-api-key
```

### Step 3: Verify Project ID

Check that `FIREBASE_PROJECT_ID` matches your **actual** Firebase project:

1. Go to [Firebase Console](https://console.firebase.google.com)
2. Open your project
3. Click settings gear → **Project settings**
4. Copy **Project ID** (not Project Name!)
5. Verify it matches your `.env` file

### Step 4: Verify Credentials

**For Docker/Coolify (FIREBASE_CREDENTIALS_JSON)**:

1. Go to Firebase Console → Project settings → Service accounts
2. Click **Generate new private key**
3. Download the JSON file
4. **Minify it** (remove newlines):
   ```bash
   cat firebase-key.json | jq -c . > firebase-key-minified.json
   ```
5. Copy the entire JSON and set as environment variable:
   ```bash
   FIREBASE_CREDENTIALS_JSON='{"type":"service_account",...}'
   ```

**For Traditional Hosting (FIREBASE_CREDENTIALS)**:

1. Upload credentials JSON file to: `storage/app/firebase-credentials.json`
2. Set environment variable:
   ```bash
   FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
   ```
3. Verify file permissions (readable by web server)

---

## Common Issues

### Issue 1: Wrong Project Credentials

**Symptom**: Connected to Firebase, but seeing different data than expected

**Cause**: Using credentials from a **test/development Firebase project**

**Fix**:
1. Verify `project_id` in credentials JSON matches your production project
2. Download fresh credentials from correct project
3. Update `.env` with correct credentials

### Issue 2: Environment Variable Not Loading

**Symptom**: Diagnostic script shows "NOT SET" for variables

**Causes**:
- `.env` file not in correct location
- Web server can't read `.env` file
- Config cached with old values

**Fix**:
```bash
# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Verify .env is loaded
php artisan tinker
>>> env('FIREBASE_PROJECT_ID')
```

### Issue 3: JSON Parsing Error

**Symptom**: "Failed to parse FIREBASE_CREDENTIALS_JSON"

**Causes**:
- JSON not properly escaped in environment variable
- Newlines in JSON
- Special characters not escaped

**Fix**:
```bash
# Minify JSON (remove all whitespace)
cat firebase-key.json | jq -c . > minified.json

# For Docker/Coolify, use this format:
FIREBASE_CREDENTIALS_JSON='{"type":"service_account",...}'

# Ensure single quotes around JSON
# No spaces, no newlines in the JSON
```

### Issue 4: Cached Fallback Data

**Symptom**: Fixed credentials, but still seeing fallback data

**Cause**: Categories are cached for 1 hour (line 145)

**Fix**:
```bash
php artisan cache:clear
```

Or wait 1 hour for cache to expire.

---

## Testing After Fix

### 1. Clear All Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### 2. Run Diagnostic
```bash
php check_firebase_connection.php
```

Should show:
- ✓ All environment variables set
- ✓ Valid credentials
- ✓ Connected to Firebase
- ✓ Found X categories (your real data)
- ✓ Found X videos (your real data)

### 3. Visit Website
Navigate to your production site and verify:
- Categories match your Firebase data
- Videos are your actual content
- NOT the hardcoded fallback data

---

## Quick Fix Checklist

**On Production Server**:

1. [ ] Check `.env` file exists and is readable
2. [ ] Verify `FIREBASE_PROJECT_ID` is set and correct
3. [ ] Verify credentials are set (JSON or file path)
4. [ ] Run diagnostic: `php check_firebase_connection.php`
5. [ ] Clear caches: `php artisan cache:clear`
6. [ ] Check Laravel logs: `tail -f storage/logs/laravel.log`
7. [ ] Visit website and verify real data appears

---

## Laravel Log Clues

Check `storage/logs/laravel.log` for these messages:

**❌ Bad Signs** (means fallback data is being used):
```
No videos found in Firebase, using sample data
Categories fetch error: ...
Firebase fetch error: ...
```

**✅ Good Signs** (means Firebase is working):
```
Firebase credentials loaded from FIREBASE_CREDENTIALS_JSON
Firebase credentials loaded from file: ...
```

---

## Environment Variable Format Examples

### Docker/Coolify (Recommended)

```bash
# In your Coolify/Docker environment variables:
FIREBASE_PROJECT_ID=jewtube-prod-123456
FIREBASE_CREDENTIALS_JSON='{"type":"service_account","project_id":"jewtube-prod-123456","private_key_id":"abc123","private_key":"-----BEGIN PRIVATE KEY-----\nMIIE...","client_email":"firebase-adminsdk@jewtube-prod.iam.gserviceaccount.com","client_id":"123456","auth_uri":"https://accounts.google.com/o/oauth2/auth","token_uri":"https://oauth2.googleapis.com/token","auth_provider_x509_cert_url":"https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url":"https://www.googleapis.com/robot/v1/metadata/x509/firebase-adminsdk%40jewtube-prod.iam.gserviceaccount.com"}'
```

### Traditional Hosting (.env file)

```bash
# In .env file:
FIREBASE_PROJECT_ID=jewtube-prod-123456
FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
```

---

## Verification Command

After fixing, verify with this one-liner:

```bash
php artisan tinker --execute="dump(env('FIREBASE_PROJECT_ID')); dump(env('FIREBASE_CREDENTIALS') ?? 'Using JSON'); dump(\App\Models\Category::orderBy('name')->values()->pluck('name'));"
```

Should output:
```
"your-actual-project-id"
"Using JSON" or "storage/app/firebase-credentials.json"
Collection [
  "Actual Category 1",
  "Actual Category 2",
  ...
]
```

**NOT**:
```
Collection [
  "Torah Study",    ← Fallback data!
  "Jewish History",
  ...
]
```

---

## Files to Check

1. ✅ `.env` - Environment variables
2. ✅ `config/firebase.php` - Firebase config (line 59)
3. ✅ `app/Services/Api/FirestoreRestService.php` - Credentials loading (lines 18-95)
4. ✅ `app/Http/Controllers/Platform/HomeController.php` - Fallback data (lines 106-127, 148-158)
5. ✅ `storage/logs/laravel.log` - Error messages

---

## Summary

Your production server is using **hardcoded fallback data** because it cannot connect to Firebase. The most likely causes are:

1. **Wrong Firebase Project ID** - Using dev/test project instead of production
2. **Missing Credentials** - `FIREBASE_CREDENTIALS_JSON` not set correctly
3. **Cached Data** - Old fallback data cached for 1 hour

**Fix**:
1. Run `check_firebase_connection.php` to diagnose
2. Set correct `FIREBASE_PROJECT_ID` and credentials
3. Clear cache: `php artisan cache:clear`
4. Verify real data appears on website

---

**Created**: 2025-10-27
**Status**: Diagnostic script provided, awaiting production server check
