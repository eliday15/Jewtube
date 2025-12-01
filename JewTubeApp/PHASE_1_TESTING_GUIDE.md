# Phase 1: Dynamic Links Testing Guide

**Quick reference for testing the Dynamic Links migration**

---

## 🧪 Testing Checklist

### ✅ Pre-Flight Checks

- [x] `flutter pub get` completed successfully
- [x] `flutter analyze` shows 0 Dynamic Links errors
- [ ] Build app for testing: `flutter run`

---

## 📱 Android Testing

### Test 1: Video Link from Terminal (Cold Start)

**Kill app completely, then run:**
```bash
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://video/test-video-id-123"
```

**Expected Result:**
- ✅ App launches
- ✅ Console shows: `[AppLinks] Found initial link: jewtube://video/test-video-id-123`
- ✅ App attempts to navigate to video (may show error if ID doesn't exist, that's OK)
- ✅ No crash

### Test 2: Video Link While App Running

**With app open and running:**
```bash
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://video/another-test-id"
```

**Expected Result:**
- ✅ Console shows: `[AppLinks] Received link while running: jewtube://video/another-test-id`
- ✅ App attempts to navigate to video
- ✅ No crash

### Test 3: Alternative Watch Format

**Test the alternative URI format:**
```bash
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://watch/test123"
```

**Expected Result:**
- ✅ Console shows path parsing
- ✅ Extracts video ID from watch path
- ✅ Navigates correctly

### Test 4: Query Parameter Format

**Test query parameter format:**
```bash
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://video?id=querytest123"
```

**Expected Result:**
- ✅ Console shows: `Extracted video ID from query parameter`
- ✅ Navigates to video

### Test 5: Real Video ID

**Get a real video ID from your database and test:**
```bash
# Replace REAL_VIDEO_ID with actual video ID from your Firestore/MySQL
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://video/REAL_VIDEO_ID"
```

**Expected Result:**
- ✅ App navigates to actual video
- ✅ Video loads and plays
- ✅ All video details display correctly

---

## 📱 iOS Testing

### Test 1: Simulator Video Link (Cold Start)

**Kill app completely, then run:**
```bash
xcrun simctl openurl booted "jewtube://video/test-video-id-123"
```

**Expected Result:**
- ✅ App launches
- ✅ Console shows: `[AppLinks] Found initial link`
- ✅ App attempts to navigate to video

### Test 2: While App Running

**With app open in simulator:**
```bash
xcrun simctl openurl booted "jewtube://video/another-test-id"
```

**Expected Result:**
- ✅ Console shows: `[AppLinks] Received link while running`
- ✅ Navigates correctly

### Test 3: Real Video ID

```bash
xcrun simctl openurl booted "jewtube://video/REAL_VIDEO_ID"
```

**Expected Result:**
- ✅ Video loads and plays

---

## 🔗 Share Button Testing

### Test 6: Video Share Functionality

**Steps:**
1. Open app
2. Navigate to any video
3. Tap the share button
4. Check console output

**Expected Console Output:**
```
[AppLinks] Built video link: jewtube://video/[VIDEO_ID]
videoLink: jewtube://video/[VIDEO_ID]
```

**Expected Behavior:**
- ✅ Share dialog opens (Messages, WhatsApp, etc.)
- ✅ Link is: `jewtube://video/[VIDEO_ID]`
- ✅ NOT a Firebase Dynamic Link (no jewtube.page.link)
- ✅ No async delay (instant)

### Test 7: Share Link Reception

**Steps:**
1. Share video link to yourself via Messages/WhatsApp
2. Open the link on same device
3. App should open and navigate to video

**Expected Result:**
- ✅ Tapping link opens JewTube app
- ✅ Navigates to correct video
- ✅ Video plays

---

## 🎯 Ad Link Testing

### Test 8: JewTube Ad Deep Links

**Only test if you have JewTube-type ads in your system:**

**Steps:**
1. Find a video with a JewTube ad
2. Tap the ad
3. Check navigation

**Expected Console Output:**
```
[AppLinks] Handling deep link: jewtube://video/[AD_VIDEO_ID]
```

**Expected Result:**
- ✅ Navigates to linked video
- ✅ No crash

---

## 🔍 Debug Logging Verification

### Test 9: Check Console Logs

**Look for these log patterns:**

**Initialization:**
```
[AppLinks] Initializing dynamic link service
[AppLinks] Found initial link: ... OR No initial link found
[AppLinks] Dynamic link service initialized
```

**Link Handling:**
```
[AppLinks] Handling deep link: jewtube://video/123
[AppLinks] Scheme: jewtube, Host: video, Path: /123
[AppLinks] Path segments: [video, 123]
[AppLinks] Extracted video ID from path[1]: 123
[AppLinks] Navigating to video: 123
```

**Link Building:**
```
[AppLinks] Built video link: jewtube://video/123
```

---

## ❌ Error Scenarios

### Test 10: Invalid Video ID

**Test with non-existent video ID:**
```bash
adb shell am start -W -a android.intent.action.VIEW \
  -d "jewtube://video/this-does-not-exist-999"
```

**Expected Result:**
- ✅ App launches (no crash)
- ✅ Console shows: `[AppLinks] Navigating to video: this-does-not-exist-999`
- ✅ API call returns error
- ✅ User sees error message: "Failed to load video"
- ✅ App remains stable

### Test 11: Empty/Malformed Links

**Test edge cases:**
```bash
# Empty path
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://"

# No video ID
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://video/"

# Wrong host
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://unknown/123"
```

**Expected Result:**
- ✅ No crash
- ✅ Console shows: `Could not extract video ID from URI`
- ✅ App remains at current screen

---

## 🚫 Regression Testing

### Test 12: Firebase Dynamic Links Removed

**Verify Firebase is gone:**

```bash
# Search for Firebase Dynamic Links imports
grep -r "firebase_dynamic_links" lib/
```

**Expected Result:**
- ✅ No matches found (or only in comments)

```bash
# Check pubspec.yaml
grep "firebase_dynamic_links" pubspec.yaml
```

**Expected Result:**
- ✅ Line is commented out with "REMOVED" note

### Test 13: No Firebase Dynamic Links Crashes

**Look for these in console:**
```
❌ Should NOT see:
- "FirebaseDynamicLinks"
- "jewtube.page.link"
- "buildShortLink"
- "PendingDynamicLinkData"
```

**Expected Result:**
- ✅ None of these appear in logs

---

## 📊 Performance Testing

### Test 14: Link Generation Speed

**Compare before/after:**

**Before (Firebase Dynamic Links):**
- Tap share button → 1-2 second delay → share dialog

**After (app_links):**
- Tap share button → instant → share dialog

**Expected Result:**
- ✅ Share button is instant (no network delay)

---

## ✅ Acceptance Criteria

**All tests must pass before Phase 1 is considered complete:**

- [ ] Android cold start deep linking works
- [ ] Android warm state deep linking works
- [ ] iOS simulator deep linking works
- [ ] Share button generates correct links
- [ ] Shared links open app correctly
- [ ] Ad deep links work (if applicable)
- [ ] Console shows correct debug logs
- [ ] Invalid IDs handled gracefully
- [ ] No Firebase Dynamic Links references in code
- [ ] No Firebase Dynamic Links errors in console
- [ ] Share button is instant (no delay)

---

## 🐛 Troubleshooting

### Problem: App doesn't open from link

**Android:**
```bash
# Check intent filters are registered
adb shell dumpsys package d | grep -A 5 "jewtube"
```

**Expected Output:**
```
Scheme: "jewtube"
Authority: "video"
```

**iOS:**
```bash
# Check URL scheme in Info.plist
grep -A 5 "CFBundleURLSchemes" ios/Runner/Info.plist
```

**Expected Output:**
```
<array>
    <string>jewtube</string>
</array>
```

### Problem: App crashes on link

**Check console for:**
1. `VideoPlayViewModel` is null → Context issue
2. API errors → Backend not accessible
3. Navigation errors → Route not found

**Solution:**
- Add try-catch in `_handleDeepLink()`
- Verify Provider is initialized
- Check API endpoint is running

### Problem: Share button doesn't work

**Check:**
1. `Methods.shareVideoLink()` is implemented
2. `share_plus` package is installed
3. Share permissions are granted

---

## 🎯 Quick Test Script

**Run all critical tests at once:**

```bash
#!/bin/bash
echo "🧪 Testing JewTube Dynamic Links Migration"

echo "\n📱 Test 1: Cold start"
adb shell am kill com.videoapp.jewtube
sleep 1
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://video/test1"

echo "\n📱 Test 2: Warm state"
sleep 2
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://video/test2"

echo "\n📱 Test 3: Query params"
sleep 2
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://video?id=test3"

echo "\n✅ Tests complete! Check console output."
```

**Save as `test_deep_links.sh` and run:**
```bash
chmod +x test_deep_links.sh
./test_deep_links.sh
```

---

## 📝 Test Results Template

**Copy and fill out after testing:**

```markdown
## Test Results - Phase 1 Dynamic Links

**Date:** ___________
**Tester:** ___________
**Device:** ___________

### Android Tests
- [ ] Cold start deep linking
- [ ] Warm state deep linking
- [ ] Query parameter format
- [ ] Real video ID navigation
- [ ] Share button functionality

### iOS Tests
- [ ] Cold start deep linking (simulator)
- [ ] Warm state deep linking
- [ ] Real video ID navigation

### Edge Cases
- [ ] Invalid video ID handling
- [ ] Malformed links handling
- [ ] Firebase Dynamic Links removed

### Performance
- [ ] Share button is instant

### Issues Found:
1. ___________
2. ___________

### Overall Status: ✅ PASS / ❌ FAIL
```

---

**Happy Testing! 🚀**

*Remember: Phase 1 is complete when all tests pass!*
