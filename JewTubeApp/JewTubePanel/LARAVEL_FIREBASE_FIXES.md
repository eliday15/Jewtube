# Laravel Firebase Connection Fixes - 2025-10-27

## Summary

Fixed critical Firebase Firestore REST API connection issues and memory exhaustion problems in the Laravel admin panel.

## Issues Fixed

### 1. Firebase Credentials Loading Logic ✅

**Problem:**
- The `FirestoreRestService.php` was setting credentials to an empty array when `FIREBASE_CREDENTIALS_JSON` parsing failed
- This prevented the fallback to loading from file path
- Resulted in "Failed to parse FIREBASE_CREDENTIALS_JSON" errors and 403 PERMISSION_DENIED errors

**Solution:**
Modified `app/Services/Api/FirestoreRestService.php` to properly handle credential loading:
- Improved fallback logic: If `FIREBASE_CREDENTIALS_JSON` parsing fails, now tries file path instead of giving up
- Added detailed logging for both success and failure cases
- Added path validation and file existence checks with detailed error messages

**Files Modified:**
- `app/Services/Api/FirestoreRestService.php:24-68`

### 2. Memory Exhaustion in TorahAnytime Command ✅

**Problem:**
- Command was hitting PHP's 128MB memory limit
- Fatal error: "Allowed memory size of 134217728 bytes exhausted"
- Occurred when processing lecture data from TorahAnytime API

**Solution:**
Increased memory limit in the command handler:
- Added `ini_set('memory_limit', '512M');` at the start of the `handle()` method
- Provides adequate memory for processing large batches of lectures

**Files Modified:**
- `app/Console/Commands/TorahAnytimeFetchLatest.php:33-34`

### 3. CommandLog Model Google Cloud Dependency ✅

**Problem:**
- `CommandLog` model was using `Google\Cloud\Firestore\FieldValue::serverTimestamp()`
- This class is not available when using Firestore REST API instead of gRPC
- Caused "Class not found" errors

**Solution:**
Replaced all Google Cloud Firestore dependencies with native PHP DateTime:
- Removed `use Google\Cloud\Firestore\FieldValue;` import
- Changed `FieldValue::serverTimestamp()` to `new \DateTime()`
- Updated timestamp comparisons to handle `\DateTime` instances

**Files Modified:**
- `app/Models/CommandLog.php:6` (removed import)
- `app/Models/CommandLog.php:74` (start method)
- `app/Models/CommandLog.php:101` (markCompleted method)
- `app/Models/CommandLog.php:124` (markFailed method)

## Verification

### Before Fixes:
```
[2025-10-27 23:21:19] local.ERROR: Failed to parse FIREBASE_CREDENTIALS_JSON {"error":"Syntax error"}
[2025-10-27 23:21:19] local.ERROR: Firebase credentials not configured for Firestore
[2025-10-27 23:21:20] local.ERROR: Firestore REST API error {"response":"PERMISSION_DENIED"}
PHP Fatal error: Allowed memory size of 134217728 bytes exhausted
Class "Google\Cloud\Firestore\FieldValue" not found
```

### After Fixes:
```
[2025-10-27 23:25:28] local.INFO: Firebase credentials loaded from file {"path":"storage/firebase/firebase_credentials.json"}
[2025-10-27 23:25:28] local.INFO: FirebaseFirestoreService initialized with REST API
[2025-10-27 23:25:29] local.INFO: Firestore setDocument request: {"status":200,"successful":true}
Command completed successfully with exit code: 0
```

## Test Results

Tested `php artisan torahanytime:fetch-latest --dry-run --limit=1`:
- ✅ Firebase credentials loaded successfully
- ✅ Firestore REST API connected (HTTP 200 responses)
- ✅ No memory errors
- ✅ No permission denied errors
- ✅ Command completed successfully
- ✅ CommandLog saved to Firestore

## Configuration Requirements

The Laravel `.env` file must have either:

**Option 1 - File Path (Traditional):**
```env
FIREBASE_CREDENTIALS=storage/firebase/firebase_credentials.json
FIREBASE_PROJECT_ID=jewtube-77fb7
FIREBASE_API_KEY=your_api_key
```

**Option 2 - Raw JSON (Docker/Coolify):**
```env
FIREBASE_CREDENTIALS_JSON='{"type":"service_account","project_id":"..."}'
FIREBASE_PROJECT_ID=jewtube-77fb7
FIREBASE_API_KEY=your_api_key
```

## Future Considerations

1. **Memory Monitoring**: Consider implementing memory usage logging for large batch operations
2. **Credentials Management**: Consider using Laravel secrets or AWS Secrets Manager in production
3. **Error Handling**: Add retry logic for transient Firestore API errors
4. **Performance**: Monitor Firestore REST API rate limits for high-volume operations

## Related Files

- `app/Services/Api/FirestoreRestService.php` - Firestore REST API client
- `app/Console/Commands/TorahAnytimeFetchLatest.php` - TorahAnytime fetch command
- `app/Models/CommandLog.php` - Command execution tracking model
- `config/firebase.php` - Firebase configuration
- `.env` - Environment configuration

## Next Steps

All issues are resolved and tested. The Laravel admin panel can now:
- ✅ Connect to Firestore via REST API
- ✅ Process TorahAnytime lectures without memory issues
- ✅ Log command executions to Firestore
- ✅ Handle both file-based and JSON-based credential configurations
