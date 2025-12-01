# Testing Guide: Home Feed API Integration

**Date:** November 5, 2025
**Status:** Ready for Testing
**Estimated Time:** 30-45 minutes

---

## 🎯 What We're Testing

The HomeViewModel has been migrated from Firebase to REST API. We need to verify:
1. Home feed loads videos from Laravel API
2. Pagination works (infinite scroll)
3. Pull-to-refresh works
4. Category filtering works
5. View count increments via API
6. Error handling is user-friendly

---

## 📋 Pre-Testing Checklist

### 1. Install Dependencies
```bash
cd jewtubefiestore-abdullah_work
flutter pub get
```

**Expected Output:**
```
Running "flutter pub get" in jewtubefiestore-abdullah_work...
Got dependencies!
```

### 2. Check API Service Configuration
The API base URL should be set to production:

**File:** `lib/core/services/api_service.dart` (line 16)
```dart
static const String baseUrl = 'https://mercadoprotest1.bluemango.com.mx/api/v1';
```

### 3. Verify Backend is Running
Open browser and check:
```
https://mercadoprotest1.bluemango.com.mx/api/v1/videos
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Videos retrieved successfully",
  "data": [...]
}
```

If you get a 401 error, that's expected (no auth token from browser).

---

## 🧪 Test Scenarios

### Test 1: App Launch & Firebase Login ✅

**Steps:**
1. Run the app:
   ```bash
   flutter run
   ```

2. Wait for app to open on device/emulator

3. Login with Firebase credentials

**Expected Result:**
- ✅ Login succeeds
- ✅ Home screen appears

**Watch For:**
- Console should show Firebase Auth initialization
- No crashes on login

---

### Test 2: Home Feed Loads via API ✅

**Steps:**
1. After login, observe the home feed

2. Check debug console for API calls

**Expected Console Output:**
```
[API] GET https://mercadoprotest1.bluemango.com.mx/api/v1/videos?page=1&per_page=20
[API] Authorization: Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6...
[API] Response: 200 OK
[API] Loaded 20 videos, hasMore: true
```

**Expected UI:**
- ✅ Videos appear in feed
- ✅ Thumbnails load
- ✅ Channel names visible
- ✅ View counts shown
- ✅ Upload times displayed

**Failure Scenarios:**

**If you see 401 Unauthorized:**
```
[API] Response: 401 Unauthorized
[API] Error: Invalid or expired Firebase token
```
**Fix:** Token interceptor may not be working. Check Firebase Auth is initialized.

**If you see network error:**
```
[DioException] SocketException: Failed host lookup
```
**Fix:** Backend may be down or network issue. Verify backend URL.

---

### Test 3: Pagination (Infinite Scroll) ✅

**Steps:**
1. Scroll down to bottom of video feed
2. Keep scrolling past the last video
3. Watch for loading indicator
4. More videos should appear

**Expected Console Output:**
```
[API] GET https://mercadoprotest1.bluemango.com.mx/api/v1/videos?page=2&per_page=20
[API] Response: 200 OK
[API] Loaded 20 more videos, total: 40
```

**Expected UI:**
- ✅ Loading indicator appears at bottom
- ✅ New videos load seamlessly
- ✅ No duplicates
- ✅ Scroll continues smoothly

**Test Multiple Pages:**
- Scroll to load page 3, 4, 5...
- Eventually `hasMore: false` should appear

**Failure Scenarios:**

**If pagination doesn't trigger:**
- Check `isFetchingMoreData` flag
- Verify `_hasMoreData` is true
- Check scroll listener is attached

**If duplicates appear:**
- Check `loadedVideoIds` set is working
- Verify duplicate filtering logic

---

### Test 4: Pull-to-Refresh ✅

**Steps:**
1. Scroll to top of feed
2. Pull down from top of screen
3. Release to refresh

**Expected Console Output:**
```
[API] Refreshing videos...
[API] GET https://mercadoprotest1.bluemango.com.mx/api/v1/videos?page=1&per_page=20
[API] Response: 200 OK
[API] Feed refreshed with 20 videos
```

**Expected UI:**
- ✅ Pull-to-refresh indicator appears
- ✅ Feed reloads from page 1
- ✅ Pagination resets
- ✅ New videos replace old ones

---

### Test 5: Category Filtering ✅

**Steps:**
1. Tap category dropdown/filter
2. Select a category (e.g., "Torah Lectures")
3. Observe filtered results

**Expected Console Output:**
```
[API] GET https://mercadoprotest1.bluemango.com.mx/api/v1/videos/category/xyz123?page=1&per_page=20
[API] Response: 200 OK
[API] Loaded 15 videos in category "Torah Lectures"
```

**Expected UI:**
- ✅ Only videos from selected category appear
- ✅ Category filter is preserved on pagination
- ✅ Can clear filter to see all videos

**Test Pagination with Category:**
- Scroll to bottom with category filter active
- Pagination should use category endpoint

---

### Test 6: View Count Increment ✅

**Steps:**
1. Note the view count of a video (e.g., "1,234 views")
2. Tap the video to watch
3. Video player opens
4. Check debug console

**Expected Console Output:**
```
[API] POST https://mercadoprotest1.bluemango.com.mx/api/v1/videos/xyz123/view
[API] Response: 200 OK
[API] View count incremented
```

**Expected UI:**
- ✅ View count increases by 1 (locally)
- ✅ No error message shown
- ✅ Video plays normally

**Note:** This is fail-silent. Even if API fails, video should still play.

---

### Test 7: Error Handling ✅

**Steps to Simulate Errors:**

**Test 7a: Network Offline**
1. Turn off WiFi/mobile data
2. Pull to refresh
3. Observe error message

**Expected UI:**
- ✅ User-friendly error message: "Failed to load videos: Network error"
- ✅ No crash
- ✅ Can retry when network returns

**Test 7b: Invalid Token**
1. Clear app data (logout)
2. Try to load feed without logging in

**Expected UI:**
- ✅ Redirected to login screen
- ✅ No crash

**Test 7c: Backend Error (500)**
1. Temporarily break backend endpoint
2. Try to load videos

**Expected UI:**
- ✅ Error message: "Failed to load videos"
- ✅ No crash
- ✅ Can retry

---

## 📊 Performance Metrics to Watch

### Response Times
- **Target:** 100-300ms for database queries
- **With Algolia:** 20-50ms

**Measure in Console:**
```
[API] Request started at 10:30:45.123
[API] Response received at 10:30:45.287
[API] Duration: 164ms ✅ (Good!)
```

### Memory Usage
- **Max videos in feed:** 100
- **Auto-trim:** Should trigger after 100 videos loaded

**Check Console:**
```
Trimmed video list from 120 to 80 videos
```

---

## ✅ Success Criteria

### All Must Pass:
- ✅ Home feed loads from API (not Firebase)
- ✅ Pagination loads more videos
- ✅ Pull-to-refresh reloads feed
- ✅ Category filtering works
- ✅ View count increments via API
- ✅ Error messages are user-friendly
- ✅ No crashes or freezes
- ✅ Firebase Auth still works
- ✅ Performance is fast (< 300ms)

---

## 🐛 Common Issues & Fixes

### Issue 1: "Missing or invalid Authorization header"

**Cause:** Firebase token not being injected

**Fix:**
1. Check Firebase Auth is initialized before API calls
2. Verify `ApiService` interceptor is working
3. Check user is logged in

**Debug:**
```dart
final user = FirebaseAuth.instance.currentUser;
print('Current user: ${user?.uid}');
final token = await user?.getIdToken();
print('Token: $token');
```

---

### Issue 2: Videos not loading (blank feed)

**Cause:** API response not being parsed correctly

**Fix:**
1. Check console for API errors
2. Verify `Video.fromApi()` constructor is correct
3. Check response structure matches API

**Debug:**
```dart
print('Response data: ${response.data}');
print('Parsed videos: ${videosList?.length}');
```

---

### Issue 3: Pagination loads same videos

**Cause:** Page number not incrementing

**Fix:**
1. Verify `_currentPage++` is called after successful load
2. Check `_hasMoreData` flag is updated

**Debug:**
```dart
print('Current page: $_currentPage');
print('Has more: $_hasMoreData');
print('Loaded videos: ${loadedVideoIds.length}');
```

---

### Issue 4: App crashes on error

**Cause:** Exception not being caught

**Fix:**
1. Ensure all API calls are in `try-catch` blocks
2. Check `ApiException` is imported
3. Verify error handling in ViewModel

---

## 📝 Testing Checklist

Print this checklist and mark each item:

```
Pre-Testing:
[ ] Dependencies installed (flutter pub get)
[ ] API URL configured correctly
[ ] Backend is running and accessible

Test 1: Login
[ ] Firebase login works
[ ] No crashes

Test 2: Home Feed
[ ] Videos load from API
[ ] Console shows API calls
[ ] Thumbnails and data display

Test 3: Pagination
[ ] Scroll triggers pagination
[ ] Page 2, 3, 4+ load correctly
[ ] No duplicates
[ ] Eventually reaches end (hasMore: false)

Test 4: Pull-to-Refresh
[ ] Pull gesture works
[ ] Feed reloads from page 1
[ ] Console shows new API call

Test 5: Category Filter
[ ] Can select category
[ ] Videos filter correctly
[ ] Pagination respects category filter

Test 6: View Count
[ ] Tapping video increments view count
[ ] Console shows POST request
[ ] No errors shown to user

Test 7: Error Handling
[ ] Offline error is user-friendly
[ ] Invalid token redirects to login
[ ] Backend errors don't crash app
[ ] Can retry after error

Performance:
[ ] Response times < 300ms
[ ] Memory management working (max 100 videos)
[ ] App feels snappy and responsive

Overall:
[ ] No crashes encountered
[ ] No Firebase Firestore calls for videos
[ ] API is being used for all video data
[ ] User experience is smooth
```

---

## 🎉 After Testing

### If All Tests Pass:

**Celebrate!** 🎉 You've successfully migrated the home feed from Firebase to REST API!

**Next Steps:**
1. Document any issues found
2. Create tickets for minor bugs
3. Move to Week 2: Migrate VideoDetailViewModel

### If Tests Fail:

**Don't worry!** This is what testing is for.

**Action Plan:**
1. Document the failure in detail
2. Check the "Common Issues" section
3. Review error messages in console
4. Fix the issue
5. Re-test

---

## 📞 Support

If you encounter issues not covered here:

1. Check `API_V1_DOCUMENTATION.md` for API details
2. Review `PHASE_2_WEEK_1_COMPLETE.md` for architecture
3. Check Flutter console for error stack traces
4. Verify backend logs for API errors

---

**Happy Testing!** 🚀

Remember: The goal is to find issues NOW so they don't reach production!
