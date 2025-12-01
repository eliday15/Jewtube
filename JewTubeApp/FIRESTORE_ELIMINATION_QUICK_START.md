# Firestore Elimination - Quick Start Guide 🚀

**Goal:** Remove ALL Firestore from the Flutter app
**Keep:** Firebase Auth + FCM + Crashlytics only
**Migrate:** Dynamic Links → app_links

---

## ⚡ TL;DR

**Current Status:**
- 30% migrated (READ operations via API)
- 70% remaining (WRITE operations still use Firestore)
- Firebase Dynamic Links deprecated (must migrate by August 2025)

**What You Need:**
1. Migrate Dynamic Links to app_links (1-2 days)
2. Create missing Laravel API endpoints (3-4 days)
3. Migrate Flutter write operations (2-3 days)
4. Remove Firestore completely (1 day)
5. Test everything (2 days)

**Total Time:** 9-12 days

---

## 🎯 Start HERE: Dynamic Links Migration (Day 1-2)

### Why Start Here?
- ✅ No backend changes needed
- ✅ Low risk (doesn't touch database)
- ✅ `app_links` package already installed
- ✅ Quick win before tackling bigger migration
- ⚠️ Firebase deprecating in August 2025 (urgent!)

### Files to Modify (5 files):

**1. Create New DynamicLinkService**

**File:** `lib/core/services/dynamic_link_service.dart`

Replace entire file with:

```dart
import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:provider/provider.dart';

class DynamicLinkService {
  final AppLinks _appLinks = AppLinks();
  StreamSubscription<Uri>? _linkSubscription;

  /// Initialize app links handling
  Future<void> initialize(BuildContext context) async {
    // Handle initial link when app opens from cold start
    final initialUri = await _appLinks.getInitialAppLink();
    if (initialUri != null) {
      _handleDeepLink(context, initialUri);
    }

    // Handle links while app is running
    _linkSubscription = _appLinks.uriLinkStream.listen(
      (Uri uri) {
        _handleDeepLink(context, uri);
      },
      onError: (error) {
        debugPrint('Link error: $error');
      },
    );
  }

  /// Build shareable link for video
  String buildVideoLink(Video video) {
    // Using custom URI scheme
    return 'jewtube://video/${video.id}';

    // Alternative: Universal link (requires backend setup)
    // return 'https://jewtube.com/watch/${video.id}';
  }

  /// Handle incoming deep link
  void _handleDeepLink(BuildContext context, Uri uri) {
    debugPrint('[AppLinks] Handling link: $uri');

    // Parse URI: jewtube://video/123 or https://jewtube.com/watch/123
    if (uri.pathSegments.isNotEmpty) {
      final path = uri.pathSegments;

      // Handle: jewtube://video/{id}
      if (path.length >= 2 && path[0] == 'video') {
        final videoId = path[1];
        debugPrint('[AppLinks] Opening video: $videoId');

        Provider.of<VideoPlayViewModel>(context, listen: false)
            .getVideoByIdAndNavigate(context, videoId);
      }
      // Handle: jewtube://watch/{id} (alternative format)
      else if (path.length >= 2 && path[0] == 'watch') {
        final videoId = path[1];
        debugPrint('[AppLinks] Opening video: $videoId');

        Provider.of<VideoPlayViewModel>(context, listen: false)
            .getVideoByIdAndNavigate(context, videoId);
      }
      // Handle query parameter: ?id=123
      else if (uri.queryParameters.containsKey('id')) {
        final videoId = uri.queryParameters['id'];
        debugPrint('[AppLinks] Opening video from query: $videoId');

        Provider.of<VideoPlayViewModel>(context, listen: false)
            .getVideoByIdAndNavigate(context, videoId);
      }
    }
  }

  /// Cleanup
  void dispose() {
    _linkSubscription?.cancel();
  }
}
```

**2. Update Home Screen**

**File:** `lib/screens/home/home.dart`

Find line ~30:
```dart
final dynamicLinkService = DynamicLinkService();
```

In `initState()`, replace:
```dart
// OLD:
dynamicLinkService.handleInitialDynamicLinks(context);

// NEW:
dynamicLinkService.initialize(context);
```

**3. Update Video Player Share Button**

**File:** `lib/screens/video_player_2/player/video_play_screen.dart`

Find line ~823-828, replace:
```dart
// OLD:
onShareLink: () async {
  final dynamicLinkService = DynamicLinkService();
  final videoLinkURI = await dynamicLinkService
      .buildDynamicLink(widget.video);

  debugPrint("videoLinkURI: ${videoLinkURI.toString()}");

  // Share.share(videoLinkURI.toString());
},

// NEW:
onShareLink: () async {
  final dynamicLinkService = DynamicLinkService();
  final videoLink = dynamicLinkService.buildVideoLink(widget.video);

  debugPrint("videoLink: $videoLink");

  Share.share(videoLink); // Uncomment when ready
},
```

**4. Update Ad Link Handler**

**File:** `lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

Find line ~223, replace:
```dart
// OLD:
} else if (widget.ad!.adType == AdType.jewtube) {
  final dynamicLinkService = DynamicLinkService();
  dynamicLinkService.handleDynamicLinks(context,
      uri: Uri.parse(widget.ad!.linkUrl));
}

// NEW:
} else if (widget.ad!.adType == AdType.jewtube) {
  final dynamicLinkService = DynamicLinkService();
  final uri = Uri.parse(widget.ad!.linkUrl);
  dynamicLinkService._handleDeepLink(context, uri);
}
```

**5. Update Home Ad Handler**

**File:** `lib/screens/home/local_widgets/home_swiper_ads_view.dart`

Find line ~90, same change as above.

---

### Android Configuration

**File:** `android/app/src/main/AndroidManifest.xml`

Add inside `<activity>` tag (after other intent-filters):

```xml
<!-- App Links for deep linking -->
<intent-filter>
    <action android:name="android.intent.action.VIEW" />
    <category android:name="android.intent.category.DEFAULT" />
    <category android:name="android.intent.category.BROWSABLE" />
    <!-- Custom URI scheme -->
    <data android:scheme="jewtube" android:host="video" />
    <data android:scheme="jewtube" android:host="watch" />
</intent-filter>
```

---

### iOS Configuration

**File:** `ios/Runner/Info.plist`

Add before `</dict>`:

```xml
<!-- App Links for deep linking -->
<key>CFBundleURLTypes</key>
<array>
    <dict>
        <key>CFBundleTypeRole</key>
        <string>Editor</string>
        <key>CFBundleURLName</key>
        <string>com.videoapp.jewtube</string>
        <key>CFBundleURLSchemes</key>
        <array>
            <string>jewtube</string>
        </array>
    </dict>
</array>
```

---

### Remove Firebase Dynamic Links

**File:** `pubspec.yaml`

Remove this line:
```yaml
firebase_dynamic_links: ^6.0.8  # DELETE THIS
```

Run:
```bash
flutter pub get
flutter clean
```

---

### Test Deep Linking

**Android:**
```bash
# Test video link
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://video/test123"

# Test alternative format
adb shell am start -W -a android.intent.action.VIEW -d "jewtube://watch/test123"
```

**iOS Simulator:**
```bash
xcrun simctl openurl booted "jewtube://video/test123"
```

**Verify:**
- App opens and navigates to video
- No errors in console
- Works from cold start and background

---

## 📅 Next Steps (After Dynamic Links)

### Day 3-6: Backend API Development

Create missing Laravel endpoints:

```bash
cd JewTubePanel

# Day 3: Watch History
php artisan make:controller Api/V1/WatchHistoryController

# Day 4: Video Management
php artisan make:controller Api/V1/VideoManagementController

# Day 5: Comment Management
# (extend existing CommentController)

# Day 6: Channel/Category Management
php artisan make:controller Api/V1/ChannelManagementController
php artisan make:controller Api/V1/CategoryManagementController
```

**Refer to:** `COMPLETE_FIRESTORE_ELIMINATION_PLAN.md` Phase 2 for endpoint details.

---

### Day 7-9: Flutter Write Operations

Migrate write operations to use new APIs:

```bash
cd jewtubefiestore-abdullah_work

# Day 7: Watch history + view tracking
# Day 8: Video management (upload, edit, delete)
# Day 9: Comment operations
```

**Refer to:** `COMPLETE_FIRESTORE_ELIMINATION_PLAN.md` Phase 3 for implementation.

---

### Day 10: Remove Firestore

```bash
# Delete files
rm lib/core/services/firestoreservice.dart
rm lib/core/services/video_query_helper.dart

# Clean models (remove DocumentReference, fromSnapshot methods)

# Update pubspec.yaml
# Remove: cloud_firestore, paginate_firestore

flutter pub get
flutter clean
flutter analyze
```

**Refer to:** `COMPLETE_FIRESTORE_ELIMINATION_PLAN.md` Phase 4 for complete checklist.

---

### Day 11-12: Testing

- [ ] All features work via API
- [ ] No Firestore errors in logs
- [ ] Firebase Auth works
- [ ] FCM works
- [ ] Crashlytics works
- [ ] App links work
- [ ] Performance is good

---

## 📋 Daily Checklist

### ✅ Day 1-2: Dynamic Links Migration

- [ ] Rewrite `DynamicLinkService` with app_links
- [ ] Update `home.dart` initialization
- [ ] Update video player share button
- [ ] Update ad link handlers (2 files)
- [ ] Configure `AndroidManifest.xml`
- [ ] Configure `Info.plist`
- [ ] Remove `firebase_dynamic_links` from pubspec
- [ ] Test deep linking on Android
- [ ] Test deep linking on iOS
- [ ] Verify no compilation errors

### 🔄 Day 3-6: Backend APIs (see full plan)

### 🔄 Day 7-9: Flutter Migration (see full plan)

### 🔄 Day 10: Firestore Removal (see full plan)

### ✅ Day 11-12: Testing (see full plan)

---

## 🆘 Troubleshooting

### Links not working?

**Android:**
- Check `AndroidManifest.xml` has correct scheme
- Run: `adb shell dumpsys package d` to verify intent filters
- Check logcat: `adb logcat | grep -i "applinks"`

**iOS:**
- Check `Info.plist` has correct scheme
- Check Console.app for errors
- Verify bundle ID matches

### App crashes on link?

- Check `VideoPlayViewModel.getVideoByIdAndNavigate` exists
- Verify Provider context is valid
- Add try-catch to `_handleDeepLink`

### Share not working?

- Uncomment `Share.share()` call
- Add `share_plus` package if needed
- Test with different apps (Messages, WhatsApp)

---

## 📊 Progress Tracking

**Overall Migration:**
```
[███████░░░░░░░░░░░░░░] 30% Complete

30% - READ operations (Weeks 1-5) ✅
10% - Dynamic Links migration ⏳ (YOU ARE HERE)
60% - WRITE operations + cleanup ⏳
```

**After Dynamic Links:**
```
[████████░░░░░░░░░░░░░] 40% Complete
```

---

## 🎯 Success Criteria (Day 1-2)

- ✅ App opens from deep links
- ✅ Video sharing creates `jewtube://` links
- ✅ Ad links navigate correctly
- ✅ No Firebase Dynamic Links warnings
- ✅ 0 compilation errors
- ✅ Works on both Android and iOS

---

## 📚 Reference Documents

**Full Plans:**
- `COMPLETE_FIRESTORE_ELIMINATION_PLAN.md` - Complete roadmap
- `FIRESTORE_DEPENDENCY_COMPLETE_INVENTORY.md` - All Firestore usage
- `FLUTTER_WRITE_OPERATIONS_ANALYSIS.md` - Write operations catalog

**Migration Status:**
- `PHASE_2_WEEK_5_COMPLETE.md` - Current status
- `CURRENT_STATUS_WEEK_5_COMPLETE.md` - Quick summary

---

## 🚀 Ready to Start?

**Command to begin:**
```bash
cd jewtubefiestore-abdullah_work
code lib/core/services/dynamic_link_service.dart
```

**Replace the file contents** with the new code from above and start the migration!

---

**Good luck! You've got this! 💪**

*Questions? Check the full plan or ask!*
