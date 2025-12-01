# Firebase Credentials Production Fix

## Issue
Production server error when loading Firebase credentials from environment variable:
```
ErrorException
file_put_contents(/tmp/firebase_credentials_ff4f7f110961e98727eed0f98becf0b9.json): Failed to open stream: Permission denied
```

## Root Cause
The `FirebaseCredentialsProvider` was trying to write credentials to `/tmp` directory, which has restricted permissions on the production server (Coolify deployment).

## Solution
Modified the provider to use Laravel's `storage/app/firebase/` directory instead of `/tmp`:

### Changes Made

1. **FirebaseCredentialsProvider.php** (`app/Providers/FirebaseCredentialsProvider.php:35-69`)
   - Changed from: `sys_get_temp_dir() . '/firebase_credentials_' . md5($credentialsJson) . '.json'`
   - Changed to: `storage_path('app/firebase') . '/credentials_' . md5($credentialsJson) . '.json'`
   - Added directory creation: `@mkdir($storagePath, 0755, true)`
   - Added try-catch error handling around `file_put_contents()`
   - Added detailed error logging

2. **.gitignore**
   - Added pattern: `storage/app/firebase/*.json` to prevent credentials from being committed

## Benefits
- **Better Permissions**: Laravel's `storage/app/` directory is guaranteed to be writable by the web server
- **Error Handling**: Catches and logs write failures instead of crashing
- **Auto-creation**: Creates the `firebase/` subdirectory if it doesn't exist
- **Security**: Credentials are still in `.gitignore` and not committed

## Deployment
When deploying to production:
1. Ensure `storage/app/` directory has correct permissions (775 or 755)
2. Environment variable `FIREBASE_CREDENTIALS_JSON` must contain the full JSON credentials
3. The provider will automatically create `storage/app/firebase/` and write credentials

## File Locations
- Provider: `app/Providers/FirebaseCredentialsProvider.php`
- Runtime credentials: `storage/app/firebase/credentials_*.json` (auto-generated, gitignored)
- Config: `config/firebase.php`

## Verification
After deployment, check Laravel logs:
- Success: "Firebase credentials loaded from JSON env var"
- Failure: "Failed to write Firebase credentials file" or "Failed to parse FIREBASE_CREDENTIALS_JSON"

## Related Files
- `app/Providers/FirebaseCredentialsProvider.php` - The provider service
- `config/firebase.php` - Firebase configuration
- `.gitignore` - Prevents credentials from being committed
- `bootstrap/providers.php` - Registers the provider early in bootstrap
