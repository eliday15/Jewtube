# Firebase Credentials Fix for Docker/Coolify Deployment

## Problem Summary

The application was failing in production (Docker/Coolify) with:
```
SplFileObject::__construct(/var/www/html/storage/firebase/firebase_credentials.json):
Failed to open stream: No such file or directory
```

**Root Cause**:
- Docker containers cannot easily mount credential files
- The kreait/laravel-firebase package was configured to load credentials from a file path
- Setting `FIREBASE_CREDENTIALS_JSON` environment variable wasn't working because:
  1. Laravel's config caching doesn't work well with runtime logic (IIFE approach)
  2. The `env()` helper in config files gets cached
  3. The kreait package expects a file path or credentials array, but config was returning null

## Solution Implemented

Created a **Service Provider** (`FirebaseCredentialsProvider`) that runs early in the Laravel bootstrap process, BEFORE the kreait Firebase package loads.

### How It Works

1. **Early Bootstrap**: Registered in `bootstrap/providers.php` as the first provider
2. **JSON to File Conversion**: If `FIREBASE_CREDENTIALS_JSON` env var exists:
   - Parses the JSON
   - Writes it to a temporary file in `/tmp` directory
   - Sets `FIREBASE_CREDENTIALS` and `GOOGLE_APPLICATION_CREDENTIALS` to point to temp file
3. **Transparent to kreait**: The package always sees a valid file path, even when credentials come from JSON

### Files Created/Modified

1. **NEW**: `app/Providers/FirebaseCredentialsProvider.php`
   - Handles credential loading from JSON env var
   - Creates temporary credentials file
   - Sets environment variables before other providers load

2. **MODIFIED**: `bootstrap/providers.php`
   - Added `FirebaseCredentialsProvider` as first provider
   - Ensures it loads before AppServiceProvider and FirebaseAuthServiceProvider

3. **MODIFIED**: `config/firebase.php`
   - Simplified to use standard file path approach
   - Removed IIFE logic (no longer needed)
   - Added comments explaining the provider handles credentials

4. **MODIFIED**: `app/Services/Api/FirestoreRestService.php`
   - Added JSON env var support for custom REST API operations
   - Falls back to file path if no JSON env var

5. **MODIFIED**: `app/Services/Api/FirebaseAuthRestService.php`
   - Added JSON env var support for custom REST API operations
   - Fixed PHP 8.3 strict typing issue

## Deployment Instructions for Coolify

### Step 1: Set Environment Variable

In Coolify dashboard > Environment Variables, add:

```env
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"your-project-id",...}
```

**Note**: This must be the complete, minified JSON from Firebase Console.

### Step 2: Also Set These

```env
FIREBASE_PROJECT_ID=your-project-id
FIREBASE_API_KEY=your_api_key
```

### Step 3: Add Post-Deployment Command

In Coolify > Post-Deployment Command:

```bash
php artisan config:clear && php artisan cache:clear && php artisan view:clear && php artisan route:clear
```

### Step 4: Deploy

Redeploy your application. The provider will:
- Read `FIREBASE_CREDENTIALS_JSON`
- Create temporary file in `/tmp`
- Set environment variables
- Log success/failure

## Verification

Check Laravel logs after deployment:

```bash
# Should see this log:
[INFO] Firebase credentials loaded from JSON env var
       temp_path: /tmp/firebase_credentials_[hash].json

# Should NOT see:
[ERROR] Failed to parse FIREBASE_CREDENTIALS_JSON
[WARNING] Firebase credentials not found
```

## Why This Approach Works

1. **Service Provider Order**: Runs before kreait package initializes
2. **Temporary File**: kreait package can read from file system (standard approach)
3. **Environment Override**: Sets `FIREBASE_CREDENTIALS` dynamically at runtime
4. **Cache Safe**: Doesn't rely on config caching behavior
5. **Backward Compatible**: Still works with file path in local development

## Security Notes

✅ **Advantages**:
- Temporary file is in `/tmp` (cleared on container restart)
- File path is hashed based on JSON content
- No credentials in git repository
- Environment variables encrypted by Coolify

⚠️ **Important**:
- Never commit `.env` with credentials
- Never commit real credentials to git
- If credentials were exposed, revoke immediately in Firebase Console

## Local Development

No changes needed! The provider checks for JSON env var first, then falls back to the traditional file path approach:

```env
FIREBASE_CREDENTIALS=storage/firebase/firebase_credentials.json
```

## Troubleshooting

### Error: "Failed to parse FIREBASE_CREDENTIALS_JSON"

**Cause**: Invalid JSON format

**Solution**:
1. Validate JSON at jsonlint.com
2. Ensure JSON is minified (single line)
3. Ensure proper escaping in Coolify

### Error: "Firebase credentials not found"

**Cause**: `FIREBASE_CREDENTIALS_JSON` is empty or not set

**Solution**: Verify the environment variable is set in Coolify

### Error: "Cannot write to /tmp"

**Cause**: Container doesn't have write access to /tmp

**Solution**: This is extremely rare, but if it happens, check container permissions

## Testing the Fix

To verify locally that the JSON approach works:

1. Get your Firebase credentials JSON:
   ```bash
   cat storage/firebase/firebase_credentials.json | jq -c .
   ```

2. Set in `.env`:
   ```env
   FIREBASE_CREDENTIALS_JSON={"type":"service_account",...}
   ```

3. Clear cache and test:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan tinker --execute="echo 'Test passed'; exit;"
   ```

4. Check logs for:
   ```
   [INFO] Firebase credentials loaded from JSON env var
   ```

## Summary

This fix enables Firebase credentials to be passed as JSON in environment variables (required for Docker/Coolify), while maintaining backward compatibility with file-based credentials for local development. The solution is transparent to the kreait package and doesn't require modifying vendor code.
