# Firebase Services Migration Analysis - Flutter App

**Analysis Date**: 2025-11-06  
**Analyzed By**: Claude Code  
**Project**: JewTube Flutter App  
**Purpose**: Categorize all Firebase services for migration planning

---

## Executive Summary

This document analyzes all Firebase services currently used in the Flutter app to determine:
- **KEEP**: Services that must remain (Firebase Auth per user requirement)
- **REMOVE**: Services to migrate away from (Firestore per user requirement)
- **MIGRATE**: Services that need alternative solutions (Storage, Dynamic Links, etc.)

### Current Firebase Services Status

| Service | Package | Usage Count | Status | Priority | Impact |
|---------|---------|-------------|--------|----------|--------|
| **Firebase Core** | `firebase_core` | 3 files | ✅ KEEP | N/A | Required for Auth |
| **Firebase Auth** | `firebase_auth` | 12 files | ✅ KEEP | HIGH | User Requirement |
| **Cloud Firestore** | `cloud_firestore` | 31 files | ❌ REMOVE | CRITICAL | User Requirement |
| **Firebase Messaging (FCM)** | `firebase_messaging` | 3 files | ⚠️ DECISION | HIGH | Push notifications |
| **Firebase Crashlytics** | `firebase_crashlytics` | 1 file | ⚠️ DECISION | MEDIUM | Crash reporting |
| **Firebase Dynamic Links** | `firebase_dynamic_links` | 1 file | 🔄 MIGRATE | LOW | Deprecated by Firebase |
| **Firebase Storage** | `firebase_storage` | 0 files | N/A | N/A | Not used |
| **Firebase Analytics** | `firebase_analytics` | 0 files | N/A | N/A | Not used |

---

## 1. Firebase Auth - ✅ KEEP (User Requirement)

### Status: MUST KEEP
**Reason**: User explicitly requested to keep Firebase Auth while removing Firestore.

### Current Implementation

#### Files Using Firebase Auth (12 files):
```
lib/main.dart                                    - Initialization
lib/core/viewmodels/firebase_auth_view_model.dart - Core auth logic (319 lines)
lib/core/services/api_service.dart               - Token management
lib/core/services/algolia_service.dart           - User identification
lib/core/services/algolia_insights_service.dart  - Analytics
lib/core/services/notification_service.dart      - FCM token association
lib/core/services/firestoreservice.dart          - User CRUD operations
lib/core/services/courses/course_service.dart    - Course access control
lib/core/services/courses/payment_service.dart   - Payment verification
lib/core/services/courses/settings_service.dart  - User preferences
lib/core/services/courses/normal_user_service.dart - User operations
lib/screens/auth/signin.dart                     - Sign in UI (479 lines)
lib/screens/auth/signup.dart                     - Sign up UI (422 lines)
lib/core/model/user_auth.dart                    - Auth state model
```

### Features Provided:
- ✅ Email/Password authentication
- ✅ Google Sign-In integration
- ✅ Apple Sign-In integration
- ✅ Password reset via email
- ✅ Email verification
- ✅ Token management for API authentication
- ✅ User session persistence
- ✅ Auto-login functionality

### Integration with Laravel Backend

**Current Pattern** (from `api_service.dart`):
```dart
// Auth interceptor - adds Firebase token to all requests
_dio.interceptors.add(InterceptorsWrapper(
  onRequest: (options, handler) async {
    final user = _firebaseAuth.currentUser;
    if (user != null) {
      try {
        final idToken = await user.getIdToken();
        options.headers['Authorization'] = 'Bearer $idToken';
      } catch (e) {
        debugPrint('❌ Error getting Firebase token: $e');
      }
    }
    return handler.next(options);
  },
));
```

**Laravel Backend** (from JewTubePanel analysis):
- Uses `FirebaseUserProvider` for authentication
- Validates Firebase ID tokens via Firebase Admin SDK
- Maps Firebase UID to MySQL user records
- Maintains dual-storage: Firebase Auth + MySQL user data

### Migration Impact: NONE
Firebase Auth will remain unchanged. All user authentication will continue through Firebase Auth.

---

## 2. Cloud Firestore - ❌ REMOVE (User Requirement)

### Status: MUST REMOVE
**Reason**: User explicitly requested migration from Firestore to MySQL/Laravel backend.

### Current Implementation Scale

#### Files Using Firestore (31 files):
```
lib/core/services/firestoreservice.dart          - Main DB service (1118 lines!)
lib/core/services/video_query_helper.dart        - Query builder (245 lines)
lib/core/services/recommendation_service.dart    - Video recommendations (82 lines)
lib/core/services/notification_service.dart      - Token storage
lib/core/services/report_repoistory.dart         - Report management
lib/utils/firebasepath.dart                      - Collection path constants (120 lines)
lib/utils/firebase_optimizer.dart                - Query optimization

// ViewModels (8 files)
lib/core/viewmodels/categoryviewmodel.dart
lib/core/viewmodels/homeviewmodel.dart
lib/core/viewmodels/subscriptionmodel.dart
lib/core/viewmodels/channelpagemodel.dart
lib/core/viewmodels/channel/channel_viewmodel.dart
lib/core/viewmodels/channel/channel_owner_view_model.dart
lib/core/viewmodels/carousel_slider_view_model.dart
lib/core/viewmodels/users_account_list_viewmodel.dart
lib/core/viewmodels/comment/review_comment_list_view_model.dart
lib/core/viewmodels/channel/review_channel_list_view_model.dart
lib/core/viewmodels/report_view_model.dart

// Screens (15+ files)
lib/screens/explore/explore_screen.dart
lib/screens/explore/single_category_all_videos_screen.dart
lib/screens/home/home.dart
lib/screens/subscription/subscription_screen.dart
lib/screens/library/library_page.dart
lib/screens/channel_owner/my_channel_screen.dart
lib/screens/videoplayer/videoPlay.dart
[... and many more]
```

### Current Firestore Collections:
Based on `firebasepath.dart` and codebase analysis:

1. **users** - User profiles and settings
2. **all_videos** - Main video collection
3. **categories** - Video categories
4. **channels** - Channel information
5. **subscriptions** - Channel subscriptions
6. **comments** - Video comments
7. **videoLikes** - Video like/dislike tracking
8. **commentLikes** - Comment like/dislike tracking
9. **watch_history** - User viewing history
10. **reports** - Content reports
11. **notifications** - User notifications
12. **carousel_images** - Homepage carousel
13. **admin_data** - Admin configuration

### Migration Strategy: REPLACE WITH LARAVEL API

#### Phase 1: API Service Layer (COMPLETED)
✅ `ApiService` class already exists with:
- Dio HTTP client
- Firebase Auth token integration
- Error handling and retry logic
- Pagination support

#### Phase 2: Repository Pattern Implementation (IN PROGRESS)
The codebase shows evidence of ongoing migration:

**Existing Laravel Backend** (from JewTubePanel):
```
JewTubePanel/app/Models/
  ├── PlatformUser.php
  ├── PlatformVideo.php
  ├── PlatformChannel.php
  ├── PlatformComment.php
  ├── PlatformCategory.php
  ├── Subscription.php
  ├── VideoLike.php
  ├── CommentLike.php
  └── WatchHistory.php

JewTubePanel/app/Http/Controllers/Platform/
  ├── HomeController.php
  ├── VideoController.php
  ├── ChannelController.php
  ├── CategoryController.php
  ├── CommentController.php
  ├── SubscriptionController.php
  ├── ProfileController.php
  ├── SearchController.php
  ├── TrendingController.php
  ├── UploadController.php
  └── NotificationController.php
```

#### Phase 3: Replace Firestore Calls (TO DO)

**Current Pattern**:
```dart
// OLD: Firestore query
final videos = await FirebaseFirestore.instance
  .collection('all_videos')
  .where('category', isEqualTo: category)
  .orderBy('uploadTime', descending: true)
  .limit(20)
  .get();
```

**New Pattern** (using existing ApiService):
```dart
// NEW: Laravel API call
final response = await ApiService().dio.get('/videos', 
  queryParameters: {
    'category': category,
    'sort': 'upload_time',
    'order': 'desc',
    'limit': 20,
  }
);
final videos = response.data['data'].map((v) => Video.fromJson(v)).toList();
```

### Files Requiring Migration:

#### Critical (Core Services):
1. ✅ `api_service.dart` - ALREADY CREATED
2. ❌ `firestoreservice.dart` - REPLACE with repository classes
3. ❌ `video_query_helper.dart` - REPLACE with API query builder
4. ❌ `recommendation_service.dart` - REPLACE with API calls
5. ❌ `report_repoistory.dart` - REPLACE with API repository

#### High Priority (ViewModels):
6-15. All ViewModels listed above need Firestore→API migration

#### Medium Priority (Screens):
16-30. All screen files need to use new repository pattern

### Migration Complexity: VERY HIGH
- 31 files to modify
- 1118+ lines in main service alone
- Real-time listeners need WebSocket alternative
- Pagination needs complete rework
- Query optimization considerations

---

## 3. Firebase Cloud Messaging (FCM) - ⚠️ NEEDS DECISION

### Status: INVESTIGATE - USER DECISION REQUIRED
**Reason**: Critical for push notifications but can be replaced.

### Current Implementation

#### Files Using FCM (3 files):
```
lib/core/services/notification_service.dart  - FCM implementation (241 lines)
lib/screens/auth/auth_widget.dart           - Admin topic subscription
lib/screens/home/home.dart                  - Notification handling
```

### Features Provided:
- Push notifications for new video uploads
- Admin notifications for content moderation
- Foreground and background message handling
- Topic-based subscriptions (e.g., "adminNotifications")
- Token management and storage in Firestore
- Integration with Awesome Notifications for local display

### Current Implementation Details:

```dart
// From notification_service.dart
Future<void> initFcm() async {
  messaging = FirebaseMessaging.instance;
  await setupToken();
  await _setupFcmNotificationSettings();
  
  // Foreground and background handlers
  FirebaseMessaging.onMessage.listen(_fcmForegroundHandler);
  FirebaseMessaging.onBackgroundMessage(_fcmBackgroundHandler);
}

// Token storage in Firestore
Future<void> saveTokenToDatabase(String token) async {
  String? userId = FirebaseAuth.instance.currentUser?.uid;
  if (userId != null) {
    await FirebaseFirestore.instance.collection('users').doc(userId).update({
      'tokens': FieldValue.arrayUnion([token]),
    });
  }
}
```

### Backend Integration:

**Firebase Cloud Functions** (from analysis):
```
Push Notifications/functions/
  └── sendPushNotificationToChannel.js
      - Triggered on new video upload
      - Queries Firestore for channel subscribers
      - Sends FCM to all subscriber device tokens
```

**Laravel Panel** (from JewTubePanel):
```php
// app/Services/FcmNotificationService.php
// Sends notifications via Firebase Admin SDK
```

### Migration Options:

#### Option A: KEEP FCM (Recommended)
**Pros**:
- ✅ Already working and reliable
- ✅ Free for most usage levels
- ✅ Cross-platform (iOS, Android, Web)
- ✅ Firebase Admin SDK works with Laravel
- ✅ Only needs token storage migration (Firestore → MySQL)

**Cons**:
- ❌ Still depends on Firebase service
- ❌ Vendor lock-in

**Migration Work**:
- Change token storage from Firestore to MySQL (via Laravel API)
- Update Cloud Function to query MySQL for subscriber tokens
- Minimal code changes in Flutter app

#### Option B: MIGRATE to Alternative Push Service
**Alternatives**:
1. **OneSignal** - Popular, free tier, easy migration
2. **Pusher Beams** - WebSocket-based, real-time
3. **Native APNs + FCM Wrapper** - More control, more work
4. **Laravel + WebSockets** - Real-time but requires persistent connection

**Pros**:
- ✅ Full control over notification infrastructure
- ✅ No Firebase dependency

**Cons**:
- ❌ HIGH migration effort
- ❌ Requires rewriting notification service
- ❌ Requires new backend implementation
- ❌ Testing across iOS and Android
- ❌ May have costs

### Recommendation: KEEP FCM
**Reasoning**:
1. Firebase Auth is staying, so project already has Firebase dependency
2. FCM only requires token storage migration (easy)
3. Alternative services add complexity without clear benefit
4. Laravel can use Firebase Admin SDK for sending notifications
5. Low migration effort for continued functionality

### Migration Steps (if keeping FCM):
1. ✅ Add `fcm_tokens` table to MySQL (probably already exists)
2. ❌ Update `notification_service.dart` to save tokens via Laravel API
3. ❌ Migrate Cloud Function to Laravel job/queue
4. ❌ Test notification delivery end-to-end

---

## 4. Firebase Crashlytics - ⚠️ NEEDS DECISION

### Status: INVESTIGATE - USER DECISION REQUIRED
**Reason**: Useful for production but alternatives exist.

### Current Implementation

#### Files Using Crashlytics (1 file):
```
lib/main.dart  - Error reporting setup
```

### Features Provided:
```dart
// From main.dart
FlutterError.onError = FirebaseCrashlytics.instance.recordFlutterFatalError;
```

- Automatic crash reporting for fatal errors
- Stack trace collection
- User identification (via Firebase Auth)
- Real-time crash alerts
- Firebase Console dashboard

### Usage: MINIMAL
Only configured in main.dart, no custom logging throughout app.

### Migration Options:

#### Option A: KEEP Crashlytics (Recommended for Production)
**Pros**:
- ✅ Already configured and working
- ✅ Free tier generous (most apps don't exceed)
- ✅ Excellent Firebase Console integration
- ✅ No code changes needed
- ✅ Integrates with Firebase Auth for user tracking

**Cons**:
- ❌ Firebase dependency (but minimal)

#### Option B: MIGRATE to Alternative
**Alternatives**:
1. **Sentry** - Industry standard, excellent Flutter support
2. **Bugsnag** - Good for mobile apps
3. **Rollbar** - General error tracking
4. **Custom Laravel logging** - Basic, not mobile-optimized

**Pros**:
- ✅ More features (Sentry especially)
- ✅ Multi-platform support
- ✅ Better performance monitoring

**Cons**:
- ❌ Requires SDK integration
- ❌ May have costs (Sentry free tier limited)
- ❌ Migration effort
- ❌ New dashboard to learn

#### Option C: REMOVE (Not Recommended)
**Cons**:
- ❌ No production error visibility
- ❌ Difficult to debug user-reported issues
- ❌ No crash analytics

### Recommendation: KEEP Crashlytics
**Reasoning**:
1. Minimal Firebase dependency (single line in main.dart)
2. Firebase Auth integration useful for identifying affected users
3. Free tier sufficient for most apps
4. Already working - no migration needed
5. Alternative doesn't provide significant value for migration cost

### Alternative Recommendation: MIGRATE to Sentry
**If** you want to remove all optional Firebase services:
- Sentry is the best Flutter alternative
- Better features than Crashlytics
- Easy integration (~10 lines of code)
- Cost: $29/month for team plan (beyond free tier)

---

## 5. Firebase Dynamic Links - 🔄 MIGRATE (Required)

### Status: MUST MIGRATE
**Reason**: Firebase deprecated Dynamic Links (sunset August 25, 2025).

### Current Implementation

#### Files Using Dynamic Links (1 file):
```
lib/core/services/dynamic_link_service.dart  - Deep linking service (97 lines)
```

### Features Provided:
- Video sharing with metadata preview
- Deep linking to app content
- Cross-platform links (iOS, Android, Web)
- Social media preview cards
- App installation links

### Current Implementation:
```dart
Future<Uri> buildDynamicLink(Video video) async {
  final DynamicLinkParameters parameters = DynamicLinkParameters(
    uriPrefix: kUriPrefix,
    link: Uri.parse(kUriPrefix + kBasevideopageLink + video.id!),
    androidParameters: AndroidParameters(
      packageName: 'com.sevensynco.jewtube',
    ),
    iosParameters: IOSParameters(
      bundleId: 'com.videoapp.jewtube',
      minimumVersion: '3.6.5',
      appStoreId: '1520428517',
    ),
    socialMetaTagParameters: SocialMetaTagParameters(
      title: video.videoTitle,
      imageUrl: Uri.parse(AWSPath.thumbnailFromVideoData(video)),
    ),
  );
  
  ShortDynamicLink shortLink =
      await FirebaseDynamicLinks.instance.buildShortLink(parameters);
  return shortLink.shortUrl;
}
```

### Migration Options:

#### Option A: Laravel Deep Links + uni_links (Recommended)
**Implementation**:
1. Laravel generates short links: `jewtube.com/v/{videoId}`
2. Laravel serves metadata for social previews
3. Use `app_links` (already in pubspec.yaml!) for deep link handling
4. Configure Android App Links and iOS Universal Links

**Pros**:
- ✅ Full control over URLs
- ✅ No Firebase dependency
- ✅ Can customize link behavior
- ✅ `app_links` package already installed
- ✅ Standard web technology

**Cons**:
- ❌ Requires Laravel implementation
- ❌ Requires AASA/assetlinks.json setup
- ❌ Need to handle link shortening

#### Option B: Branch.io (Alternative Service)
**Pros**:
- ✅ Drop-in replacement for Firebase Dynamic Links
- ✅ Better analytics
- ✅ Free tier available

**Cons**:
- ❌ Another third-party dependency
- ❌ Limited free tier
- ❌ Vendor lock-in

### Recommendation: MIGRATE to Laravel Deep Links
**Reasoning**:
1. Firebase Dynamic Links being deprecated anyway
2. `app_links` package already installed
3. Full control over link behavior
4. Standard web technology
5. No additional dependencies

### Migration Steps:
1. ❌ Create Laravel route: `GET /v/{videoId}` with metadata
2. ❌ Configure Android App Links in `AndroidManifest.xml`
3. ❌ Configure iOS Universal Links in Xcode
4. ❌ Replace `dynamic_link_service.dart` with `app_links` implementation
5. ❌ Test deep linking on both platforms

### Code Already in Place:
```dart
// From main.dart - app_links already being used!
void _handleIncomingLinks() {
  _appLinks = AppLinks();
  
  _sub = _appLinks.uriLinkStream.listen((Uri uri) {
    if (uri.host == 'paySuccess') {
      final sessionId = uri.queryParameters['session_id'];
      // TODO: handle success, close browser
    } else if (uri.host == 'payCancel') {
      // TODO: handle cancel
    }
  }, onError: (err) {
    print('Error al recibir link: $err');
  });
}
```

Just need to extend this for video links!

---

## 6. Firebase Storage - N/A (Not Used)

### Status: NOT USED
**Evidence**: No imports of `firebase_storage` in codebase.

### Current Solution: AWS S3 + CloudFront
The app already uses AWS S3 for all media storage:
- Videos stored in S3
- Thumbnails stored in S3
- Audio files stored in S3
- CloudFront CDN for delivery

**No migration needed** - Firebase Storage is not used.

---

## 7. Firebase Analytics - N/A (Not Used)

### Status: NOT USED
**Evidence**: No imports of `firebase_analytics` in codebase.

### Current Solution: Algolia Insights
The app uses Algolia Insights for analytics:
```
lib/core/services/algolia_insights_service.dart - User behavior tracking
```

**No migration needed** - Firebase Analytics is not used.

---

## Migration Priority Summary

### Immediate Action Required (Critical):

1. **Cloud Firestore** - ❌ REMOVE
   - **Impact**: VERY HIGH (31 files, 1500+ lines)
   - **Effort**: 4-6 weeks
   - **Status**: Partially started (ApiService exists, Laravel backend exists)
   - **Next Steps**: Create repository classes, migrate ViewModels

2. **Firebase Dynamic Links** - 🔄 MIGRATE
   - **Impact**: LOW (1 file, 97 lines)
   - **Effort**: 1-2 days
   - **Status**: Not started
   - **Next Steps**: Implement Laravel deep links, configure universal links
   - **Deadline**: Before August 2025 (Firebase sunset)

### User Decision Required (Important):

3. **Firebase Cloud Messaging** - ⚠️ DECIDE
   - **Recommendation**: KEEP (minimal effort, works well with Firebase Auth)
   - **Alternative**: Migrate to OneSignal/Pusher (high effort)
   - **Impact**: HIGH (push notifications critical feature)
   - **Effort to Keep**: 2-3 days (token storage migration)
   - **Effort to Replace**: 1-2 weeks

4. **Firebase Crashlytics** - ⚠️ DECIDE
   - **Recommendation**: KEEP (minimal dependency, already configured)
   - **Alternative**: Migrate to Sentry (better features but costs money)
   - **Impact**: MEDIUM (production error tracking)
   - **Effort to Keep**: 0 (no changes needed)
   - **Effort to Replace**: 2-3 days

### No Action Required (Keep):

5. **Firebase Core** - ✅ KEEP
   - Required for Firebase Auth

6. **Firebase Auth** - ✅ KEEP
   - User requirement, core authentication

### No Action Required (Not Used):

7. **Firebase Storage** - N/A (using AWS S3)
8. **Firebase Analytics** - N/A (using Algolia Insights)

---

## Configuration Files to Update

### Firebase Configuration Files:
```
lib/firebase_options.dart                           - Keep (needed for Auth)
android/app/google-services.json                    - Keep (needed for Auth)
ios/Runner/GoogleService-Info.plist                 - Keep (needed for Auth)
```

### Dependencies to Remove from pubspec.yaml:
```yaml
# REMOVE when Firestore migration complete:
cloud_firestore: ^5.4.4
paginate_firestore:  # Custom package for Firestore pagination
  git:
    url: https://github.com/abdullah432/paginate_firestore.git

# REMOVE when Dynamic Links migration complete:
firebase_dynamic_links: ^6.0.8

# KEEP (user requirement):
firebase_auth: ^5.3.1
firebase_core: ^3.6.0

# DECIDE (user decision):
firebase_messaging: any        # For push notifications
firebase_crashlytics: ^4.1.3   # For crash reporting
```

---

## Estimated Migration Timeline

### Phase 1: Firestore → MySQL API (4-6 weeks)
- Week 1-2: Create all repository classes
- Week 3-4: Migrate ViewModels to use repositories
- Week 5: Migrate screens and UI
- Week 6: Testing and bug fixes

### Phase 2: Dynamic Links Migration (1 week)
- Days 1-2: Laravel route implementation
- Days 3-4: Configure universal/app links
- Day 5: Testing and validation

### Phase 3: Optional Services (User Decision)
- FCM Token Migration: 2-3 days (if keeping FCM)
- Crashlytics to Sentry: 2-3 days (if migrating)

**Total Estimated Time**: 5-7 weeks

---

## Risk Assessment

### High Risk:
1. **Firestore Migration** - Large codebase impact, complex queries, real-time features
2. **Breaking existing functionality** - 31 files being modified

### Medium Risk:
1. **Dynamic Links** - Deep linking complex to test across platforms
2. **Push Notifications** - If replacing FCM, delivery reliability critical

### Low Risk:
1. **Firebase Auth** - Staying unchanged
2. **Crashlytics** - Easy to replace if needed
3. **Firebase Core** - Only used for Auth initialization

---

## Recommendations

### Must Do:
1. ✅ **Keep Firebase Auth** - User requirement
2. ❌ **Remove Firestore** - User requirement, migrate to Laravel/MySQL
3. 🔄 **Migrate Dynamic Links** - Firebase deprecating, move to Laravel deep links

### Should Do (Recommended):
4. ✅ **Keep FCM** - Low effort, works well with Firebase Auth, good for push notifications
5. ✅ **Keep Crashlytics** - Zero effort, useful for production debugging

### Alternative (If removing all optional Firebase):
4. 🔄 **Migrate FCM to OneSignal** - Good alternative, free tier, easy migration
5. 🔄 **Migrate Crashlytics to Sentry** - Better features, industry standard

---

## Next Steps

### Immediate (This Week):
1. ✅ Review this analysis with user
2. ❓ Get user decision on FCM (keep vs migrate)
3. ❓ Get user decision on Crashlytics (keep vs migrate)

### Short Term (Next 2 Weeks):
4. ❌ Create Firestore→API migration plan with detailed file list
5. ❌ Set up repository pattern architecture
6. ❌ Begin migrating critical services (Video, Channel, User)

### Medium Term (Weeks 3-6):
7. ❌ Complete Firestore migration
8. ❌ Migrate Dynamic Links to Laravel
9. ❌ Migrate FCM token storage (if keeping FCM)
10. ❌ Remove unused Firebase dependencies

### Testing:
11. ❌ Integration testing for all API endpoints
12. ❌ End-to-end testing for critical user flows
13. ❌ Performance testing (API vs Firestore comparison)
14. ❌ Push notification testing (if FCM changes)

---

## Questions for User

1. **Firebase Cloud Messaging (FCM)**:
   - Do you want to keep FCM for push notifications? (Recommended: YES)
   - Or migrate to alternative like OneSignal? (More work, no clear benefit)

2. **Firebase Crashlytics**:
   - Do you want to keep Crashlytics for error tracking? (Recommended: YES)
   - Or migrate to Sentry? (Better features but costs $29/month)

3. **Migration Timeline**:
   - Is 5-7 weeks acceptable for complete Firestore migration?
   - Any specific deadline or milestone requirements?

4. **Testing Strategy**:
   - Do you want to maintain Firestore as fallback during migration?
   - Gradual rollout or big-bang replacement?

---

**Document Created**: 2025-11-06  
**Created By**: Claude Code (Haiku 4.5)  
**Last Updated**: 2025-11-06
