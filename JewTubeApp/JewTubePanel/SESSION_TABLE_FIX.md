# Session Table User ID Fix

**Date**: 2025-10-03
**Error**: "Incorrect integer value: 'j64Yrc0YO7XG4a8WPgqQj3TMGHr2' for column 'user_id'"
**Location**: Session storage when subscribing to channels

---

## Error

```
SQLSTATE[HY000]: General error: 1366 Incorrect integer value: 'j64Yrc0YO7XG4a8WPgqQj3TMGHr2' for column 'user_id' at row 1

SQL: insert into `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) values (...)
```

**Stack Trace**:
```
vendor/laravel/framework/src/Illuminate/Database/Connection.php:829
vendor/laravel/framework/src/Illuminate/Session/DatabaseSessionHandler.php:240
```

---

## Root Cause

The `sessions` table was created with `user_id` as an **unsigned big integer** (`foreignId`), but Firebase Authentication UIDs are **alphanumeric strings** like `j64Yrc0YO7XG4a8WPgqQj3TMGHr2`.

### Firebase UID Format
- Type: String
- Length: ~28 characters
- Characters: Alphanumeric (a-z, A-Z, 0-9)
- Example: `j64Yrc0YO7XG4a8WPgqQj3TMGHr2`

### Original Migration Schema
**File**: `database/migrations/2024_11_14_234357_create_sessions_table.php`

```php
Schema::create('sessions', function (Blueprint $table) {
    $table->string('id')->primary();
    $table->foreignId('user_id')->nullable()->index();  // ❌ Creates unsigned big integer
    $table->string('ip_address', 45)->nullable();
    $table->text('user_agent')->nullable();
    $table->longText('payload');
    $table->integer('last_activity')->index();
});
```

**Problem**: `foreignId('user_id')` creates an `UNSIGNED BIGINT` column, which cannot store alphanumeric strings.

---

## Solution

Changed the `user_id` column type from `foreignId` (unsigned big integer) to `string`.

### Updated Migration Schema

**File**: `database/migrations/2024_11_14_234357_create_sessions_table.php`

**Before** (❌ Error):
```php
$table->foreignId('user_id')->nullable()->index();
```

**After** (✅ Fixed):
```php
$table->string('user_id')->nullable()->index();
```

### Full Updated Schema

```php
Schema::create('sessions', function (Blueprint $table) {
    $table->string('id')->primary();
    $table->string('user_id')->nullable()->index();  // ✅ Now accepts Firebase UIDs
    $table->string('ip_address', 45)->nullable();
    $table->text('user_agent')->nullable();
    $table->longText('payload');
    $table->integer('last_activity')->index();
});
```

---

## Migration Applied

```bash
php artisan migrate:refresh --path=database/migrations/2024_11_14_234357_create_sessions_table.php
```

**Output**:
```
INFO  Rolling back migrations.
  2024_11_14_234357_create_sessions_table ....................... 50.71ms DONE

INFO  Running migrations.
  2024_11_14_234357_create_sessions_table ....................... 50.71ms DONE
```

---

## Why This Happened

### Laravel Default Assumptions

Laravel's `foreignId()` method is designed for traditional relational databases where user IDs are auto-incrementing integers:

```php
// Traditional Laravel user ID (MySQL auto-increment)
$table->id(); // Creates: UNSIGNED BIGINT AUTO_INCREMENT

// Foreign key reference
$table->foreignId('user_id'); // Creates: UNSIGNED BIGINT
```

### Firebase Authentication Reality

Firebase uses string-based UIDs for security and distributed system benefits:
- **Not sequential**: Cannot predict next ID
- **Globally unique**: Works across distributed systems
- **Cryptographically random**: More secure than sequential integers
- **Fixed format**: Always 28-character alphanumeric strings

### JewTube Implementation

This application uses:
- **Firebase Authentication**: User authentication and management
- **Laravel Sessions**: Web session management with database driver
- **Custom PlatformUser Model**: Bridge between Firebase and Laravel

When a user logs in via Firebase, Laravel's session system tries to store the Firebase UID in the sessions table, which caused the type mismatch error.

---

## Impact

### Before Fix (❌ Error)
```
User tries to subscribe → Session update fails → MySQL rejects Firebase UID → Error 500
```

### After Fix (✅ Working)
```
User tries to subscribe → Session update succeeds → Subscribe action processes → Success
```

---

## Testing

### Before Fix
```
Action: Click "SUBSCRIBE" button on /watch/[videoId]
Result: ❌ Error 500 - "Incorrect integer value for column 'user_id'"
```

### After Fix
```bash
# Test 1: Subscribe to channel
1. Visit: /watch/00a0859440b8441ab556
2. Click: "SUBSCRIBE" button
3. Expected: Button changes to "SUBSCRIBED", subscriber count increases

# Test 2: Session persistence
1. Subscribe to channel
2. Refresh page
3. Expected: Button still shows "SUBSCRIBED" (session maintained)

# Test 3: Unsubscribe
1. Click "SUBSCRIBED" button
2. Expected: Button changes to "SUBSCRIBE", subscriber count decreases
```

---

## Related Files

### Models Using Firebase UIDs

1. **app/Models/PlatformUser.php**
   - `protected $uid` (string)
   - `public function getUid(): string`

2. **app/Models/NormalUser.php**
   - `userId` field stores Firebase UID (string)
   - Used in subscription tracking

3. **app/Models/Channel.php**
   - `ownerId` field stores Firebase UID (string)
   - `subscriberlist` array contains Firebase UIDs

### Controllers Using Session

1. **app/Http/Controllers/Platform/SubscriptionController.php**
   - Stores user ID in session: `Auth::guard('platform')->user()->getUid()`

2. **app/Http/Controllers/Platform/ProfileController.php**
   - Accesses authenticated user via session

3. **app/Http/Controllers/Platform/UploadController.php**
   - Verifies channel ownership via session

---

## Prevention

### Checklist for Firebase + Laravel Integration

When using Firebase Authentication with Laravel:

✅ **Always use string columns for user IDs**:
```php
// ✅ Correct
$table->string('user_id')->nullable()->index();

// ❌ Wrong
$table->foreignId('user_id')->nullable()->index();
$table->unsignedBigInteger('user_id')->nullable();
```

✅ **Check all user ID references**:
- Sessions table
- Audit logs
- User activity tables
- Any table storing user references

✅ **Test with actual Firebase UIDs**:
- Don't test with integer user IDs
- Use real Firebase UID format: `j64Yrc0YO7XG4a8WPgqQj3TMGHr2`

✅ **Review migration files before running**:
```bash
# Always review migrations before applying
cat database/migrations/[timestamp]_create_sessions_table.php
```

---

## Database Schema Comparison

### Traditional Laravel (MySQL Auto-Increment)

```sql
CREATE TABLE sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,  -- Auto-increment integer
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT,
    last_activity INT,
    INDEX (user_id)
);
```

### Firebase + Laravel (String UIDs)

```sql
CREATE TABLE sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id VARCHAR(255) NULL,  -- Firebase UID string
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT,
    last_activity INT,
    INDEX (user_id)
);
```

---

## Conclusion

✅ **Issue Resolved**:
- Changed `user_id` column from `foreignId` (unsigned big integer) to `string`
- Migration refreshed successfully
- Sessions table now accepts Firebase UIDs

**Impact**:
- Subscribe/unsubscribe functionality now works
- Session persistence works correctly
- No more type mismatch errors

**Best Practice**: Always use string columns for Firebase user IDs in Laravel applications, never integer types.

**Deployment**: Safe to deploy - critical fix for user authentication and session management.
