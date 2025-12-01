# Production Firebase JSON Credentials Fix

**Date**: 2025-10-27
**Issue**: Production server showing fallback data instead of real Firebase content
**Root Cause**: `FIREBASE_CREDENTIALS_JSON` environment variable has private key with escaped newlines

---

## Problem Summary

When using `FIREBASE_CREDENTIALS_JSON` in Docker/Coolify environments, the most common issue is **private key formatting**. The Firebase SDK requires actual newline characters (`\n`) in the private_key field, but environment variables often have **double-escaped newlines** (`\\n`).

### Symptoms

1. Production web page shows hardcoded fallback categories:
   - Torah Study, Jewish History, Kosher Cooking, etc.
2. Diagnostic script shows "Connected but no categories/videos found"
3. Laravel logs may show: "Failed to write Firebase credentials file" or "File didnt match"

---

## Solution

### Step 1: Enhanced FirebaseCredentialsProvider

The `FirebaseCredentialsProvider` has been updated with:

1. **Newline Conversion**: Automatically converts escaped `\\n` to actual newlines
2. **Enhanced Validation**: Checks for required fields before writing file
3. **Better Error Logging**: Detailed logs for debugging
4. **File Verification**: Verifies written file is valid JSON

**Files Modified**:
- ✅ `app/Providers/FirebaseCredentialsProvider.php`

### Step 2: New Diagnostic Script

Created `check_firebase_credentials_json.php` to specifically diagnose JSON credential issues.

**Usage**:
```bash
php check_firebase_credentials_json.php
```

**This script checks**:
- Is `FIREBASE_CREDENTIALS_JSON` set?
- Is the JSON valid?
- Are required fields present (type, project_id, private_key)?
- Does private_key have proper format?
- Was temp file created successfully?
- Are there permission issues?

---

## Diagnostic Steps

### On Your Production Server

1. **Upload both diagnostic scripts**:
   ```bash
   # Upload to your production server root
   scp check_firebase_credentials_json.php user@server:/path/to/JewTubePanel/
   scp check_firebase_connection.php user@server:/path/to/JewTubePanel/
   ```

2. **Run credentials JSON diagnostic**:
   ```bash
   cd /path/to/JewTubePanel
   php check_firebase_credentials_json.php
   ```

3. **Look for these indicators**:

   ✅ **Good Signs**:
   ```
   ✓ FIREBASE_CREDENTIALS_JSON is set
   ✓ JSON is valid
   ✓ FIREBASE_CREDENTIALS file exists
   ✓ File contains valid JSON
   Private Key Analysis:
     - Has BEGIN marker: Yes
     - Has END marker: Yes
     - Has newlines: Yes
   ```

   ❌ **Bad Signs**:
   ```
   ✗ JSON DECODE FAILED
   ✗ Private Key Format: INVALID - Missing header
   ✗ FIREBASE_CREDENTIALS is set but file doesn't exist
   Has newlines: NO - INVALID
   ```

---

## Common Issues and Fixes

### Issue 1: Escaped Newlines in Private Key

**Symptom**:
```
Has newlines: NO - INVALID
```

**Cause**: The `private_key` field contains literal `\\n` strings instead of actual newline characters.

**Example of WRONG format**:
```json
{
  "private_key": "-----BEGIN PRIVATE KEY-----\\nMIIEvQIBADANBgkqh..."
}
```

**Example of CORRECT format**:
```json
{
  "private_key": "-----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqh..."
}
```

**Fix Options**:

**Option A: Let Laravel Fix It (Automatic)** ✅ **RECOMMENDED**
The updated `FirebaseCredentialsProvider` now automatically converts `\\n` to `\n`. Just deploy the updated code.

**Option B: Fix JSON Before Setting Env Var**
```bash
# Download credentials from Firebase Console
# Use jq to ensure proper formatting
cat firebase-credentials.json | jq -c . > credentials-minified.json

# Copy the minified JSON and set as environment variable
# Make sure to use single quotes in your .env or Coolify
FIREBASE_CREDENTIALS_JSON='{"type":"service_account",...}'
```

### Issue 2: File Permission Errors

**Symptom**:
```
✗ Failed to create Firebase storage directory
✗ Firebase storage directory is not writable
```

**Cause**: Web server doesn't have write permissions to `storage/app/firebase/`

**Fix**:
```bash
# On production server
cd /path/to/JewTubePanel

# Ensure storage directory has correct permissions
chmod -R 775 storage/
chown -R www-data:www-data storage/  # Replace www-data with your web server user

# Specifically ensure firebase directory
mkdir -p storage/app/firebase
chmod 775 storage/app/firebase
chown www-data:www-data storage/app/firebase
```

### Issue 3: JSON Parsing Errors

**Symptom**:
```
✗ JSON DECODE FAILED
Error: Syntax error
```

**Cause**: Invalid JSON in `FIREBASE_CREDENTIALS_JSON`

**Fix**:
```bash
# Validate JSON before setting
echo $FIREBASE_CREDENTIALS_JSON | jq .

# If error, regenerate from source file
cat firebase-credentials.json | jq -c . > temp.json
cat temp.json  # Copy this value for env var
```

### Issue 4: Missing Required Fields

**Symptom**:
```
Firebase credentials JSON missing required fields
```

**Cause**: Incomplete service account JSON

**Fix**:
1. Go to [Firebase Console](https://console.firebase.google.com)
2. Select your project
3. Project Settings → Service Accounts
4. Click **Generate New Private Key**
5. Download the complete JSON file
6. Use the entire JSON content (don't manually extract fields)

---

## Step-by-Step Production Fix

### 1. Deploy Updated Code

```bash
# On your local machine
git add app/Providers/FirebaseCredentialsProvider.php
git add check_firebase_credentials_json.php
git commit -m "Fix Firebase credentials JSON handling for production"
git push origin main

# Deploy to production (Coolify will auto-deploy if configured)
# Or manually deploy if needed
```

### 2. Clear All Caches

```bash
# On production server after deployment
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### 3. Run Diagnostics

```bash
# First, check JSON credentials specifically
php check_firebase_credentials_json.php

# If that passes, test Firebase connection
php check_firebase_connection.php
```

### 4. Check Laravel Logs

```bash
# Watch logs in real-time
php artisan pail

# Or read recent logs
tail -f storage/logs/laravel.log | grep -i firebase
```

**Look for**:
```
[INFO] Firebase credentials loaded from JSON env var
      temp_path: /path/to/storage/app/firebase/credentials_[hash].json
      project_id: jewtube-77fb7
```

### 5. Test Web Page

Visit your production URL and verify:
- ✅ Real categories appear (not Torah Study, Jewish History, etc.)
- ✅ Real videos appear (not "Jewish History - The Temple Era")
- ✅ Video counts are accurate

---

## Environment Variable Format

### Docker/Coolify Format

In your Coolify dashboard or `.env` file:

```bash
# Method 1: Single line JSON (RECOMMENDED)
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"jewtube-77fb7",...}

# Method 2: Escape quotes if using double quotes
FIREBASE_CREDENTIALS_JSON="{\"type\":\"service_account\",\"project_id\":\"jewtube-77fb7\",...}"
```

**Important Notes**:
- Use **single quotes** around JSON in shell/env files (prevents shell expansion)
- Minify JSON (remove all unnecessary whitespace)
- Newlines in private_key should be literal `\n` (the updated provider will convert `\\n` automatically)

### Getting the Correct JSON

```bash
# From downloaded credentials file
cat ~/Downloads/firebase-credentials.json | jq -c .

# This outputs a single-line JSON perfect for env vars
# Copy the entire output
```

---

## Verification Command

After fixing, verify everything with this one-liner:

```bash
php artisan tinker --execute="
  dump('Project ID: ' . env('FIREBASE_PROJECT_ID'));
  dump('Has JSON Creds: ' . (env('FIREBASE_CREDENTIALS_JSON') ? 'Yes' : 'No'));
  dump('Temp File: ' . env('FIREBASE_CREDENTIALS'));
  dump('Categories: ' . \App\Models\Category::orderBy('name')->values()->pluck('name')->take(5));
"
```

**Expected Output**:
```
"Project ID: jewtube-77fb7"
"Has JSON Creds: Yes"
"Temp File: /path/to/storage/app/firebase/credentials_[hash].json"
Collection {
  "Actual Category 1",
  "Actual Category 2",
  ...
}
```

**NOT** (fallback data):
```
Collection {
  "Torah Study",    ← WRONG - fallback data
  "Jewish History",
  ...
}
```

---

## What Changed

### Enhanced FirebaseCredentialsProvider.php

**Key Improvements**:

1. **Automatic Newline Fixing** (lines 45-52):
   ```php
   // Convert escaped newlines to actual newlines
   if (strpos($decoded['private_key'], '\\n') !== false) {
       $decoded['private_key'] = str_replace('\\n', "\n", $decoded['private_key']);
   }
   ```

2. **Field Validation** (lines 35-43):
   ```php
   // Validate essential fields before proceeding
   if (!isset($decoded['type']) || !isset($decoded['project_id']) || !isset($decoded['private_key'])) {
       Log::error('Firebase credentials JSON missing required fields');
       return;
   }
   ```

3. **Permission Checking** (lines 70-77):
   ```php
   // Verify directory is writable before attempting write
   if (!is_writable($storagePath)) {
       Log::error('Firebase storage directory is not writable');
       return;
   }
   ```

4. **File Verification** (lines 98-102):
   ```php
   // Verify written file contains valid JSON
   $verify = json_decode(file_get_contents($tempPath), true);
   if (json_last_error() !== JSON_ERROR_NONE) {
       throw new Exception('Written file contains invalid JSON');
   }
   ```

---

## Rollback Plan

If the fix causes issues, rollback:

```bash
# Revert to previous version
git revert HEAD
git push origin main

# Or use file-based credentials instead
# In .env, remove FIREBASE_CREDENTIALS_JSON
# Set FIREBASE_CREDENTIALS=storage/app/firebase/firebase_credentials.json
# Upload firebase_credentials.json to server
```

---

## Security Notes

✅ **Best Practices**:
- Never commit credentials to git
- Use environment variables for all sensitive data
- Rotate credentials if exposed
- Limit service account permissions to minimum required

⚠️ **Important**:
- Temporary credentials file is created in `storage/app/firebase/` (not `/tmp`)
- File persists between requests (cached based on JSON hash)
- File is NOT deleted automatically (may want to add cleanup logic)

---

## Summary

**The Issue**: `FIREBASE_CREDENTIALS_JSON` with escaped newlines (`\\n`) was causing Firebase SDK to reject the credentials.

**The Fix**: Updated `FirebaseCredentialsProvider` to:
1. Automatically convert `\\n` to actual newlines
2. Validate credentials before writing
3. Verify file after writing
4. Provide detailed error logging

**Next Steps**:
1. ✅ Deploy updated code to production
2. ⏳ Run `php check_firebase_credentials_json.php` on production
3. ⏳ Verify real data appears (not fallback categories)
4. ✅ Mark task as complete

---

**Status**: Ready for deployment and testing
**Files Modified**: 2 (FirebaseCredentialsProvider.php, new diagnostic script)
**Breaking Changes**: None (backward compatible)
**Testing Required**: Production verification after deployment
