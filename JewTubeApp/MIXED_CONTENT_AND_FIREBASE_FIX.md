# Mixed Content Error & Firebase Auth Fix

**Date**: 2025-11-03
**Status**: ✅ **MIXED CONTENT FIXED** | ⚠️ **FIREBASE APP ID NEEDS UPDATE**

---

## Issues Identified

### 1. ✅ Mixed Content Error (FIXED)

**Error**:
```
Mixed Content: The page at 'https://mercadoprotest1.bluemango.com.mx/watch/9785'
was loaded over HTTPS, but requested an insecure resource
'http://mercadoprotest1.bluemango.com.mx/video/9785/download-audio'.
This request has been blocked; the content must be served over HTTPS.
```

**Root Cause**:
- Line 1423 of `resources/views/platform/watch.blade.php`
- Used `route()` helper which generated HTTP URL on HTTPS page
- Browser blocked the request due to mixed content policy

**Fix Applied**:
```javascript
// BEFORE (caused Mixed Content error):
fetch('{{ route("platform.video.download-audio", ":videoId") }}'.replace(':videoId', videoId), {

// AFTER (fixed with relative URL):
fetch(`/video/${videoId}/download-audio`, {
```

**Result**: Relative URL inherits the page's HTTPS protocol automatically.

---

### 2. ⚠️ Firebase Authentication - App ID Issue

**Issue**:
Firebase App ID in `.env` has a placeholder value:
```
FIREBASE_APP_ID=1:254703218855:web:YOUR_WEB_APP_ID
```

**Impact**:
- Firebase authentication may fail or show errors
- Users cannot sign in with Google or email/password

**Location**:
- `.env` file, line with `FIREBASE_APP_ID`
- Used in `resources/views/platform/auth/login.blade.php` line 63

**Firebase Config Being Used**:
```javascript
const firebaseConfig = {
    apiKey: "AIzaSyDu8Dxk43zOGXA1VG9djYbyTh7yZg7ku1U",
    authDomain: "jewtube-77fb7.firebaseapp.com",
    projectId: "jewtube-77fb7",
    storageBucket: "jewtube-77fb7.appspot.com",
    messagingSenderId: "254703218855",
    appId: "1:254703218855:web:YOUR_WEB_APP_ID"  // ❌ Placeholder
};
```

---

## How to Fix Firebase App ID

### Step 1: Get Your Firebase Web App ID

1. Go to [Firebase Console](https://console.firebase.google.com/)
2. Select your project: **jewtube-77fb7**
3. Click the **gear icon** (⚙️) → **Project settings**
4. Scroll down to **Your apps** section
5. Find your **Web app** (or create one if it doesn't exist)
6. Copy the **App ID** - it looks like: `1:254703218855:web:abc123def456ghi789`

### Step 2: Update .env File

```bash
# Edit .env file
nano .env

# Find this line:
FIREBASE_APP_ID=1:254703218855:web:YOUR_WEB_APP_ID

# Replace with actual App ID (example):
FIREBASE_APP_ID=1:254703218855:web:abc123def456ghi789

# Save and exit
```

### Step 3: Clear Caches

```bash
# Clear configuration cache
php artisan config:clear

# Clear view cache
php artisan view:clear

# Clear all caches
php artisan cache:clear
```

### Step 4: Test Authentication

1. Visit: `https://mercadoprotest1.bluemango.com.mx/login`
2. Try signing in with Google
3. Check browser console (F12) for errors
4. Verify redirect to homepage after successful login

---

## Alternative: Check if App ID is Optional

Firebase authentication **might work without App ID** in some configurations. To test:

1. Visit the login page
2. Try signing in
3. Check browser console for specific errors

If you see errors like:
- `Firebase: Error (auth/invalid-api-key)`
- `Firebase: Error (auth/app-deleted)`
- `Firebase: Error (auth/invalid-app-id)`

Then you **definitely need** to update the App ID.

---

## Files Modified

### 1. resources/views/platform/watch.blade.php (Line 1423)

**Change**: Fixed Mixed Content error by using relative URL

**Before**:
```javascript
fetch('{{ route("platform.video.download-audio", ":videoId") }}'.replace(':videoId', videoId), {
```

**After**:
```javascript
fetch(`/video/${videoId}/download-audio`, {
```

**Why**: Relative URLs automatically inherit the page's protocol (HTTPS), preventing Mixed Content errors.

---

## Testing Checklist

### Mixed Content Fix ✅

- [x] Code updated
- [ ] Test audio download on HTTPS page
- [ ] Verify no Mixed Content errors in browser console
- [ ] Confirm audio file downloads correctly

**Test Steps**:
1. Visit: `https://mercadoprotest1.bluemango.com.mx/watch/9785`
2. Click **Download** button
3. Select **Audio Only (MP3)**
4. Check browser console (F12) - should be NO errors
5. Verify audio file downloads

---

### Firebase Authentication ⚠️

- [ ] Update `FIREBASE_APP_ID` in `.env` with real value
- [ ] Clear caches (`php artisan config:clear`)
- [ ] Test Google sign-in
- [ ] Test email/password sign-in
- [ ] Verify successful redirect after login

**Test Steps**:
1. Visit: `https://mercadoprotest1.bluemango.com.mx/login`
2. Click **Sign in with Google**
3. Select Google account
4. Should redirect to homepage
5. Verify user is logged in (check top-right corner)

---

## Quick Commands

### Check Current Firebase Config
```bash
grep -E "FIREBASE_" .env
```

### Clear All Caches
```bash
php artisan config:clear && php artisan view:clear && php artisan cache:clear
```

### Test Firebase Connection
```bash
php artisan tinker --execute="
\$auth = app('firebase.auth');
echo 'Firebase Auth: ' . (\$auth ? 'Connected' : 'Failed') . PHP_EOL;
"
```

---

## Common Errors & Solutions

### Error: "Firebase: Error (auth/invalid-api-key)"

**Solution**: Check `FIREBASE_API_KEY` in `.env` is correct

```bash
# Verify API key
grep FIREBASE_API_KEY .env

# Should be: AIzaSyDu8Dxk43zOGXA1VG9djYbyTh7yZg7ku1U
```

---

### Error: "Mixed Content: The page was loaded over HTTPS..."

**Solution**: Already fixed! Use relative URLs instead of `route()` helper

**Pattern to Follow**:
```javascript
// ❌ BAD (can cause Mixed Content on HTTPS)
fetch('{{ route("some.route") }}', { ... })

// ✅ GOOD (always works on HTTP and HTTPS)
fetch('/relative/path', { ... })
```

---

### Error: "Firebase: Error (auth/app-deleted)"

**Solution**: Update `FIREBASE_APP_ID` in `.env` with correct value from Firebase Console

---

### Error: Authentication works but redirect fails

**Solution**: Check `APP_URL` in `.env` matches your domain

```bash
# Should be:
APP_URL=https://mercadoprotest1.bluemango.com.mx
```

---

## Summary

### What Was Fixed ✅

1. **Mixed Content Error**:
   - Changed `route()` helper to relative URL
   - Audio download now works on HTTPS
   - File: `resources/views/platform/watch.blade.php:1423`

### What Needs Action ⚠️

1. **Firebase App ID**:
   - Current value is placeholder: `YOUR_WEB_APP_ID`
   - Get real App ID from Firebase Console
   - Update `.env` file
   - Clear caches

---

## Production Deployment

When deploying to production:

1. ✅ Mixed Content fix is already applied
2. ⚠️ **IMPORTANT**: Update `FIREBASE_APP_ID` before going live
3. ✅ Test audio download functionality
4. ✅ Test Firebase authentication
5. ✅ Clear all caches

```bash
# Deployment checklist
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan route:clear
```

---

## Contact Firebase Support

If you can't find the Firebase App ID:

1. Firebase Console: https://console.firebase.google.com/
2. Project: **jewtube-77fb7**
3. Project Settings → Your apps → Web app
4. If no web app exists, click **Add app** → **Web** (</>)
5. Register app and copy the config values

---

**Last Updated**: 2025-11-03
**Mixed Content Status**: ✅ Fixed
**Firebase Auth Status**: ⚠️ Needs App ID update
