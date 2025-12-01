# Platform Controller Dependency Map

Visual representation of all dependencies and their status.

---

## Controller -> Model Method Calls

```
VideoController.php
├─ Video::find() ✅
├─ Video::visible() ✅
├─ Video::getChannelId() ✅
├─ Video::getChannelName() ✅
├─ Video::getChannelAvatarUrl() ✅
├─ Video::category ✅
├─ Channel::find() ✅
└─ Status: ✅ ALL METHODS EXIST

CategoryController.php
├─ Category::find() ✅
├─ Category::getName() ✅
├─ Video::visible() ✅
├─ Video::category ✅
├─ Video::getUploadTime() ✅
├─ Video::getChannelId() ✅
└─ Channel::find() ✅
└─ Status: ✅ ALL METHODS EXIST

SearchController.php
├─ Video::visible() ✅
├─ Video::getTitle() ✅
├─ Video::getChannelName() ✅
├─ Video::category ✅
├─ Video::description ✅
├─ Video::getChannelId() ✅
└─ Channel::find() ✅
└─ Status: ✅ ALL METHODS EXIST

ChannelController.php
├─ Channel::find() ✅
├─ Video::visible() ✅
├─ Video::getChannelId() ✅
├─ Video::getUploadTime() ✅
└─ Status: ⚠️  MISSING VIEW FILE

CommentController.php
├─ Comment::find() ✅
└─ Status: ✅ PLACEHOLDER ONLY

AuthController.php
├─ Auth::guard('platform')->attempt() ✅
├─ Auth::guard('platform')->logout() ✅
├─ Auth::guard('platform')->user() ✅
└─ Status: ✅ ALL METHODS EXIST

TrendingController.php
├─ Video::visible() ✅
├─ Video::getUploadTime() ✅
├─ Video::getViewCount() ❌ MISSING
└─ Status: ❌ BROKEN - Missing getViewCount()

UploadController.php
├─ Services: S3Service ❌, VideoService ✅
├─ Channel::find() ✅
├─ Channel::getOwnerId() ❌ MISSING
├─ Channel::getChannelName() ❌ MISSING
├─ Channel::getChannelThumbnail() ❌ MISSING
├─ Channel::increment() ✅
├─ Video::save() ✅
├─ S3Service::uploadFile() ❌ WRONG SIGNATURE
└─ Status: ❌ BROKEN - Multiple missing methods + service issue

ProfileController.php
├─ Services: S3Service ❌
├─ Channel::where() ✅
├─ Video::all() ✅
├─ Video::getChannelId() ✅
├─ Video::getViewCount() ❌ MISSING
├─ Channel::getSubscriberCount() ❌ MISSING
├─ Video::getUploadTime() ✅
├─ Channel::getOwnerId() ❌ MISSING
├─ S3Service::uploadFile() ❌ WRONG SIGNATURE
├─ PlatformUser::getDisplayName() ✅
└─ Status: ❌ BROKEN - Multiple missing methods + service issue

SubscriptionController.php
├─ NormalUser::find() ❌ WRONG BASE CLASS
├─ NormalUser::subscribedTo ❌ FIELD MISSING
├─ Channel::all() ✅
├─ Channel::find() ✅
├─ Video::visible() ✅
├─ Video::getChannelId() ✅
└─ Status: ❌ BROKEN - NormalUser model completely wrong

HomeController.php
├─ Video::visible() ✅
├─ Category::find() ✅
├─ Category::getName() ✅
├─ Video::getChannelId() ✅
├─ Channel::find() ✅
├─ Category::orderBy() ✅
└─ Status: ⚠️  MINOR ISSUE - Field name inconsistency
```

---

## Model Completeness Matrix

| Model         | Base Class      | Collection/Table | Status |
|---------------|-----------------|------------------|--------|
| Video         | FirebaseModel   | all_videos       | ✅ Good (missing 1 method) |
| Channel       | FirebaseModel   | Channels         | ❌ Missing 4 methods |
| Category      | FirebaseModel   | categories       | ✅ Complete |
| Comment       | FirebaseModel   | Comments         | ✅ Complete |
| NormalUser    | Eloquent Model ❌ | normal_users ❌ | ❌ Wrong architecture |
| PlatformUser  | Authenticatable | N/A (Firebase Auth) | ✅ Complete |

---

## Service Completeness Matrix

| Service       | Methods | Status | Issues |
|---------------|---------|--------|--------|
| S3Service     | 3       | ❌ Broken | Wrong uploadFile signature |
| VideoService  | 1       | ⚠️ Works | Depends on ffmpeg |

---

## View File Completeness

| Controller | View | Status |
|------------|------|--------|
| VideoController | platform.watch | ✅ Exists |
| CategoryController | platform.category | ✅ Exists |
| CategoryController | platform.partials.video-list | ✅ Exists |
| SearchController | platform.search | ✅ Exists |
| ChannelController | platform.channel | ✅ Exists |
| ChannelController | platform.partials.channel-videos | ❌ Missing |
| AuthController | platform.auth.login | ✅ Exists |
| AuthController | platform.auth.register | ✅ Exists |
| TrendingController | platform.trending | ✅ Exists |
| UploadController | platform.upload | ✅ Exists |
| ProfileController | platform.profile.index | ✅ Exists |
| ProfileController | platform.profile.edit | ✅ Exists |
| ProfileController | platform.profile.videos | ✅ Exists |
| ProfileController | platform.profile.channel | ✅ Exists |
| SubscriptionController | platform.subscriptions | ✅ Exists |
| HomeController | platform.home | ✅ Exists |

**View Files**: 15/16 exist (93.75%)

---

## Route -> Controller -> Status Map

```
✅ GET  /                          → HomeController@index
✅ GET  /watch/{id}                → VideoController@watch
✅ GET  /search                    → SearchController@index
✅ GET  /category/{id}             → CategoryController@show
⚠️  GET  /channel/{id}             → ChannelController@show (AJAX broken)

✅ GET  /auth/login                → AuthController@showLogin
✅ GET  /auth/register             → AuthController@showRegister
✅ POST /auth/login                → AuthController@login
✅ POST /auth/logout               → AuthController@logout
✅ GET  /auth/user                 → AuthController@user

❌ GET  /trending                  → TrendingController@index
❌ GET  /upload                    → UploadController@index
❌ POST /upload                    → UploadController@store

❌ GET  /profile                   → ProfileController@index
✅ GET  /profile/edit              → ProfileController@edit
❌ PUT  /profile                   → ProfileController@update
❌ DELETE /profile                 → ProfileController@delete
❌ GET  /profile/videos            → ProfileController@videos
❌ GET  /profile/channel           → ProfileController@channel
❌ POST /profile/channel           → ProfileController@createChannel
❌ PUT  /profile/channel           → ProfileController@updateChannel
❌ DELETE /videos/{id}             → ProfileController@deleteVideo

❌ GET  /subscriptions             → SubscriptionController@index
❌ POST /subscribe/{channelId}     → SubscriptionController@subscribe
❌ POST /unsubscribe/{channelId}   → SubscriptionController@unsubscribe

✅ POST /like/{videoId}            → VideoController@like (stub)
✅ POST /dislike/{videoId}         → VideoController@dislike (stub)
✅ POST /comment                   → CommentController@store (stub)
✅ DELETE /comment/{id}            → CommentController@destroy (stub)
```

**Route Status**:
- ✅ Working: 11/29 (38%)
- ⚠️ Partially Working: 1/29 (3%)
- ❌ Broken: 17/29 (59%)

---

## Dependency Injection Analysis

```
UploadController
├─ Constructor: __construct(S3Service, VideoService)
├─ S3Service: ❌ BROKEN (wrong method signature)
├─ VideoService: ✅ WORKS (but needs ffmpeg)
└─ Middleware: auth:platform ✅

ProfileController
├─ Constructor: __construct(S3Service)
├─ S3Service: ❌ BROKEN (wrong method signature)
└─ Middleware: auth:platform ✅

All Other Controllers
├─ Constructor: __construct()
├─ No service dependencies ✅
└─ Middleware: varies
```

---

## Critical Path Analysis

### User Journey 1: Browse Videos (Public)
```
Home → Watch Video → Related Videos
  ✅      ✅            ✅
Status: WORKS
```

### User Journey 2: Search & Filter
```
Search → Results → Watch
  ✅       ✅        ✅
Status: WORKS
```

### User Journey 3: Browse by Category
```
Category → Videos → Watch
   ✅        ✅       ✅
Status: WORKS
```

### User Journey 4: Channel Exploration
```
Channel → Videos → Load More (AJAX)
  ✅        ✅         ❌
Status: MOSTLY WORKS (AJAX pagination broken)
```

### User Journey 5: Upload Video
```
Login → Upload Page → Select File → Submit
  ✅        ❌           ❌           ❌
Status: COMPLETELY BROKEN
```

### User Journey 6: Subscribe to Channel
```
Login → Channel → Subscribe Button → Subscriptions Feed
  ✅       ✅           ❌                  ❌
Status: COMPLETELY BROKEN
```

### User Journey 7: Manage Profile
```
Login → Profile Dashboard → Edit Profile → Save
  ✅          ❌                ✅           ❌
Status: MOSTLY BROKEN
```

### User Journey 8: View Trending
```
Trending Page → Sort by Period → Watch Video
     ❌              ❌               ✅
Status: BROKEN
```

---

## Impact Analysis by User Type

### Anonymous Users (Not Logged In)
- ✅ Can browse home page
- ✅ Can watch videos
- ✅ Can search videos
- ✅ Can browse categories
- ✅ Can view channels
- ✅ Can register/login
- ❌ Cannot view trending (page crashes)

**Impact**: LOW - Core viewing functionality works

---

### Authenticated Users (Logged In)
- ✅ Everything anonymous users can do
- ❌ Cannot upload videos
- ❌ Cannot subscribe to channels
- ❌ Cannot view subscriptions feed
- ❌ Cannot view profile dashboard
- ❌ Cannot manage channel
- ❌ Cannot view trending

**Impact**: HIGH - Most authenticated features broken

---

### Content Creators (Channel Owners)
- ✅ Everything authenticated users can do
- ❌ Cannot upload videos
- ❌ Cannot create channel
- ❌ Cannot edit channel
- ❌ Cannot view analytics
- ❌ Cannot delete videos

**Impact**: CRITICAL - Core creator features completely broken

---

## Fix Priority by Impact

### Priority 1: Blocking All Authenticated Users
1. ❌ NormalUser model (breaks subscriptions, profiles)
2. ❌ Channel getter methods (breaks uploads, profiles)
3. ❌ Video::getViewCount() (breaks trending, profiles)

**Fixes**: 3 files, ~30 lines of code

---

### Priority 2: Blocking Content Creators
4. ❌ S3Service (breaks all uploads)
5. ❌ Channel::getOwnerId() (already in Priority 1)

**Fixes**: 1 file, ~15 lines of code

---

### Priority 3: UX Improvements
6. ❌ Missing channel-videos.blade.php (breaks AJAX pagination)

**Fixes**: 1 file (copy existing)

---

## Summary Statistics

- **Total Controllers**: 11
- **Total Models**: 6
- **Total Services**: 2
- **Total View Files**: 16 (1 missing)
- **Total Routes**: 29

**Working Routes**: 11/29 (38%)
**Broken Routes**: 17/29 (59%)
**Partially Working**: 1/29 (3%)

**Critical Issues**: 5
**High Priority Issues**: 3
**Medium Priority Issues**: 2

**Estimated Fix Time**: 2-3 hours
**Code Changes Required**: ~50-70 lines across 5 files
