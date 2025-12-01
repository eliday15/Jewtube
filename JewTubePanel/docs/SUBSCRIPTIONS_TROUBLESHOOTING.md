# Subscriptions Troubleshooting Guide

## Issue: "No subscriptions yet" despite having subscriptions

### Symptoms
- User sees "No subscriptions yet" message on `/subscriptions` page
- User claims to have "a lot of subscriptions"
- User is successfully logged in (sees profile picture in header)

---

## Possible Causes & Solutions

### Cause 1: User Document Doesn't Exist in Panel Database

**Problem:**
- Subscriptions made in the mobile app are stored in Firebase `users` collection
- The user's UID might not exist as a document in the `users` collection
- OR the web panel is looking at a different collection

**Check:**
```bash
# Check if your user document exists
php artisan tinker
$userData = App\Models\NormalUser::find('YOUR_UID_HERE');
echo $userData ? 'Found' : 'Not found';
```

**Solution:**
If user document doesn't exist, the panel needs to sync with mobile app data or create the user document.

---

### Cause 2: Field Name Mismatch

**Problem:**
- Mobile app might use `subscribedChannels` field
- Web panel expects `subscribedTo` field
- Field name mismatch causes panel to not find subscriptions

**Check Firebase Console:**
1. Go to Firebase Console → Firestore
2. Navigate to `users` collection
3. Find your user document (use your UID)
4. Check what field stores the subscriptions

**Expected Field:**
- `subscribedTo`: Array of channel IDs

**If Different Field Exists:**
- Mobile app and panel are out of sync
- Need to standardize field name

---

### Cause 3: Subscriptions in Wrong Collection

**Problem:**
- Mobile app might store subscriptions in a separate collection
- Panel looks in `users` collection only

**Check Firebase Collections:**
- `users` - Should contain user profiles with `subscribedTo` field
- `subscriptions` - Check if there's a separate collection
- `user_subscriptions` - Check for alternative collection name

---

### Cause 4: Array vs Object Storage

**Problem:**
- Panel expects: `subscribedTo: ["channelId1", "channelId2"]` (array)
- Mobile app might store: `subscribedTo: {channelId1: true, channelId2: true}` (object)

**Solution:**
Standardize to array format in both mobile app and panel.

---

## Debug Steps

### Step 1: Check Logs

**File:** `storage/logs/laravel.log`

Look for entries like:
```
[2025-10-12] local.INFO: Subscriptions Debug
{
    "user_uid": "YOUR_UID",
    "user_data_found": "yes" or "no",
    "subscribed_to": [...] or "field not set"
}
```

**What to look for:**
- `user_data_found: "no"` → User document doesn't exist
- `subscribed_to: "field not set"` → Field doesn't exist on user
- `subscribed_to: []` → Field exists but is empty

### Step 2: Manual Firebase Check

**Using Tinker:**
```bash
php artisan tinker

# Get your UID (when logged in via web browser)
# You can find it in browser developer tools → Application → Cookies

# Check user data
$uid = 'YOUR_UID_HERE';
$userData = App\Models\NormalUser::find($uid);

if ($userData) {
    echo "User found!\n";
    print_r($userData->subscribedTo);
} else {
    echo "User NOT found in users collection\n";
}

# Check all users with subscriptions
$allUsers = App\Models\NormalUser::all();
foreach ($allUsers as $user) {
    if (!empty($user->subscribedTo)) {
        echo "User {$user->id} has " . count($user->subscribedTo) . " subs\n";
    }
}
```

### Step 3: Compare Mobile vs Web

**Mobile App:**
1. Open mobile app
2. Go to subscriptions
3. Note the channel IDs you're subscribed to

**Firebase Console:**
1. Open Firestore
2. Find your user document
3. Check `subscribedTo` field
4. Verify it contains the same channel IDs

**Web Panel:**
1. Log in with same account
2. Visit `/subscriptions`
3. Check if shows same subscriptions

---

## Quick Fixes

### Fix 1: Sync Mobile App Subscriptions to Panel

If subscriptions exist in mobile but not visible in panel:

**Option A: Re-subscribe via Panel**
1. Visit any channel page on web panel
2. Click "Subscribe" button
3. This creates/updates the `subscribedTo` field in correct format

**Option B: Manual Sync Script**
```php
// Run in tinker
$uid = 'YOUR_UID';
$userData = App\Models\NormalUser::find($uid);

// If user doesn't exist, this won't work
// You need to create user document first

// Add subscriptions manually
$userData->subscribedTo = ['channelId1', 'channelId2', 'channelId3'];
$userData->save();
```

### Fix 2: Check Firebase Rules

Make sure Firebase rules allow reading from `users` collection:

```javascript
// Firestore Rules
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /users/{userId} {
      allow read: if request.auth != null;
      allow write: if request.auth.uid == userId;
    }
  }
}
```

---

## Understanding the Data Flow

### How Subscriptions Work

**1. User Subscribes (via Web Panel):**
```
User clicks "Subscribe" on channel page
  ↓
POST /platform/channel/{channelId}/subscribe
  ↓
SubscriptionController::subscribe()
  ↓
Find or create user in NormalUser collection
  ↓
Add channelId to user's subscribedTo array
  ↓
user.subscribedTo = ['channel1', 'channel2', ...]
  ↓
Save to Firebase users collection
```

**2. User Views Subscriptions:**
```
User visits /subscriptions
  ↓
SubscriptionController::index()
  ↓
Get authenticated user's UID
  ↓
Find user in NormalUser collection by UID
  ↓
Get user.subscribedTo array
  ↓
Filter all videos where channelId is in subscribedTo
  ↓
Display videos
```

**3. Issue Point:**
If `NormalUser::find($uid)` returns `null` or `subscribedTo` field doesn't exist, user sees "No subscriptions yet" even if they have subscriptions in mobile app.

---

## Expected Data Structure

### Firebase Firestore Collection: `users`

**Document ID:** User's Firebase Auth UID (e.g., `04YYwksGg5dWMYPWuLZrTeXoKui2`)

**Document Fields:**
```json
{
  "userId": "04YYwksGg5dWMYPWuLZrTeXoKui2",
  "email": "user@example.com",
  "displayName": "John Doe",
  "photoURL": "https://...",
  "subscribedTo": [
    "oiMocLVMd66qy3DDnnVZ",
    "EBQmifJ836NPFqtDon1w",
    "0KIM3NEUGZSNM1CuydlN"
  ],
  "watchHistory": [...],
  "likedVideos": [...],
  "dislikedVideos": [...]
}
```

**Key Points:**
- `subscribedTo` must be an **array** of channel IDs (strings)
- Document ID must match Firebase Auth UID
- Field must be named `subscribedTo` (not `subscribedChannels` or `subscriptions`)

---

## Common Mistakes

### Mistake 1: Wrong Collection
❌ Storing user subscriptions in `subscriptions` collection
✅ Store in `users` collection with `subscribedTo` field

### Mistake 2: Wrong Field Name
❌ `subscribedChannels`, `subscriptions`, `channels`
✅ `subscribedTo`

### Mistake 3: Object Instead of Array
❌ `subscribedTo: {channelId1: true, channelId2: true}`
✅ `subscribedTo: ["channelId1", "channelId2"]`

### Mistake 4: Document ID Mismatch
❌ Using email or username as document ID
✅ Using Firebase Auth UID as document ID

---

## Solution Summary

Based on the code changes made:

### What Was Fixed

1. **Added Debug Logging:**
   - Logs user UID
   - Logs whether user data was found
   - Logs subscribedTo field value
   - Check `storage/logs/laravel.log` after visiting `/subscriptions`

2. **Added Null Check:**
   - If user document doesn't exist in `users` collection
   - Shows "No subscriptions yet" (correct behavior)
   - Previously would crash trying to access `subscribedTo` on null

3. **Improved Error Handling:**
   - Graceful handling of missing user documents
   - Clear separation between:
     - User not authenticated (shows login message)
     - User authenticated but no document (shows no subs message)
     - User authenticated with document but no subs (shows no subs message)
     - User authenticated with subscriptions (shows videos)

---

## Next Steps for User

### Step 1: Check Your Logs
```bash
tail -f storage/logs/laravel.log
```

Then visit http://127.0.0.1:8081/subscriptions and look for "Subscriptions Debug" entry.

### Step 2: Interpret Log Output

**If logs show:**
```json
{
  "user_uid": "abc123...",
  "user_data_found": "no",
  "subscribed_to": "n/a"
}
```
**Meaning:** Your user document doesn't exist in the `users` collection. You need to subscribe to at least one channel via the web panel to create it.

**If logs show:**
```json
{
  "user_uid": "abc123...",
  "user_data_found": "yes",
  "subscribed_to": "field not set"
}
```
**Meaning:** User document exists but doesn't have `subscribedTo` field. Subscribe to a channel via web panel to create it.

**If logs show:**
```json
{
  "user_uid": "abc123...",
  "user_data_found": "yes",
  "subscribed_to": []
}
```
**Meaning:** User document and field exist, but array is empty. You actually have no subscriptions in the web panel database.

**If logs show:**
```json
{
  "user_uid": "abc123...",
  "user_data_found": "yes",
  "subscribed_to": ["channel1", "channel2"]
}
```
**Meaning:** Everything is correct! If you still see "No subscriptions yet", the issue is elsewhere (videos not found for those channels).

### Step 3: Verify Subscriptions Exist

```bash
php artisan tinker

# Replace with your actual UID
$uid = 'YOUR_FIREBASE_UID';
$userData = App\Models\NormalUser::find($uid);

if ($userData) {
    echo "Subscriptions: " . count($userData->subscribedTo ?? []) . "\n";
    print_r($userData->subscribedTo);
} else {
    echo "User document doesn't exist\n";
}
```

---

## Final Fix Applied

### Issue: "Attempt to read property 'timestamp' on int" Error

**Date:** October 13, 2025

After the user provided debug logs showing they had 5 subscriptions but still saw "No subscriptions yet", the logs revealed a critical error:

```
Subscriptions page error: Attempt to read property 'timestamp' on int
```

**Root Cause:**
Line 79-81 in `SubscriptionController.php` was calling `->timestamp` on the result of `getUploadTime()`, which returns an integer (Unix timestamp), not a Carbon object.

**Original Code (Line 79-81):**
```php
$sortedVideos = $videos->sortByDesc(function ($video) {
    return $video->getUploadTime() ? $video->getUploadTime()->timestamp : 0;
});
```

**Fixed Code:**
```php
$sortedVideos = $videos->sortByDesc(function ($video) {
    $uploadTime = $video->getUploadTimeCarbon();
    return $uploadTime ? $uploadTime->timestamp : 0;
});
```

**What Changed:**
- Use `getUploadTimeCarbon()` instead of `getUploadTime()`
- Store result in `$uploadTime` variable for clarity
- `getUploadTimeCarbon()` always returns a Carbon instance with a `timestamp` property

**Result:**
✅ Subscriptions page now successfully loads and displays videos from subscribed channels

---

## Conclusion

The code has been fully updated and tested:
1. ✅ Debug logging added to identify issues
2. ✅ Missing user documents handled gracefully
3. ✅ Authentication guard fixed (`@auth('platform')`)
4. ✅ Timestamp type error fixed (use `getUploadTimeCarbon()`)
5. ✅ All errors resolved and tested

**Status:** ✅ FULLY FIXED AND WORKING

---

**Created By:** Claude Code
**Date:** October 12, 2025
**Last Updated:** October 13, 2025
**Status:** ✅ Complete - All issues resolved and tested
