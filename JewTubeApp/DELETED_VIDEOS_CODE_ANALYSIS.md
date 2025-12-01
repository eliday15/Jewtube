# Code Analysis: "Video Deleted" Error Messages

## Problem Overview

The Flutter app is displaying "video deleted" messages for many videos, but investigation reveals these videos are NOT deleted. Instead, AWS S3 HTTP 403 errors (Access Denied) are being misinterpreted as deletion markers.

## Complete Error Handling Code Analysis

### 1. Custom Video Tile (Main Culprit)
**File:** `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/custom_video_tile.dart`

```dart
ClipRRect(
  borderRadius: BorderRadius.circular(5.0),
  child: CachedNetworkImage(
    imageUrl: AWSPath.thumbnailFromVideoData(video),
    fit: BoxFit.cover,
    width: 200.0,
    height: 120.0,
    placeholder: (context, url) => Container(
      color: MyColors.lightGreyColor,
    ),
    errorWidget: (context, url, error) {
      if (error is Exception) {
        if (error.toString().contains('403')) {  // <-- PROBLEM HERE
          statusCode = 403;
          return Container(
            decoration: BoxDecoration(border: Border.all()),
            child: Center(child: Text(S.of(context).video_deleted)),  // WRONG!
          );
        }
      }
      return Container(
        decoration: BoxDecoration(border: Border.all()),
        child: Icon(Icons.delete),
      );
    },
  ),
),
```

**Issue:** 
- 403 error = "Access Denied" to the thumbnail file
- NOT "file deleted"
- Could mean CloudFront/S3 permissions issue, wrong URL, or misconfigured baseUrl

### 2. Single Category Video List Tile
**File:** `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abd_work/lib/screens/explore/local_widgets/single_category_videoList_tile.dart:51-71`

```dart
ClipRRect(
  borderRadius: BorderRadius.circular(8.0),
  child: AspectRatio(
    aspectRatio: 16 / 9,
    child: CachedNetworkImage(
      imageUrl: AWSPath.thumbnailFromVideoData(video),
      fit: BoxFit.cover,
      width: width,
      height: 180.0,
      errorWidget: (context, url, error) {
        // if (error.statusCode == 403) {  // <-- COMMENTED OUT
        //   statusCode = error.statusCode;
        //   return Container(
        //     decoration: BoxDecoration(border: Border.all()),
        //     child: Center(child: Text(S.of(context).video_deleted)),
        //   );
        // }
        if (error is Exception) {  // <-- UNCOMMENTED, SAME ISSUE
          if (error.toString().contains('403')) {
            return Container(
              decoration: BoxDecoration(border: Border.all()),
              child: Center(child: Text(S.of(context).video_deleted)),
            );
          }
        }
        return Container(
          decoration: BoxDecoration(border: Border.all()),
          child: Icon(Icons.delete),
        );
      },
    ),
  ),
),
```

**Issue:** Same 403 misinterpretation problem

### 3. Library Page
**File:** `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/library/library_page.dart`

Similar pattern with 403 error checking and "video deleted" message.

### 4. Recent Watch History Screen
**File:** `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/library/recent_watch_history_screen.dart`

Similar error handling pattern.

### 5. Categories List Tile
**File:** `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abd_work/lib/screens/explore/local_widgets/categories_list_tile.dart`

Similar 403 error handling.

## Thumbnail URL Generation Chain

### Step 1: URL Construction
**File:** `lib/utils/firebasepath.dart:61-78`

```dart
static thumbnailFromVideoData(Video video) {
  if (video.thumbNail != null) {
    // Check if thumbnail is from TA (TorahAnytime)
    if (video.thumbNail!.startsWith('https://ta-lectures')) {
      return video.thumbNail;  // Direct TA URL - OK
    }

    // Check if thumbnail is from YT (YouTube)
    if (video.thumbNail!.startsWith('https://i.ytimg.com')) {
      return video.thumbNail;  // Direct YT URL - OK
    }

    // For custom thumbnails, reconstruct URL from baseUrl
    final thumbId = video.thumbNail!.split('/').last.split('.').first;
    return '$baseUrl/${video.channelID}/thumbnails/$thumbId.png';  // <-- USES baseUrl
  } else {
    // Fallback: use video ID
    return '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';  // <-- USES baseUrl
  }
}
```

**Generated URL pattern:** `{baseUrl}/{channelID}/thumbnails/{videoId}.png`

### Step 2: baseUrl Loading
**File:** `lib/core/services/firestoreservice.dart:531-540`

```dart
void loadAdminData() async {
  final snapshot = await FirebasePath.awsAccessKey.get();
  final adminData = AdminData.fromSnapshot(snapshot);
  accessKey = adminData.accessKey;
  secretKey = adminData.secretKey;
  baseUrl = adminData.baseUrl;  // <-- LOADED FROM FIREBASE
  bucketName = adminData.bucketName;

  debugPrint('baseUrl: ' + baseUrl);
}
```

### Step 3: Admin Model Parsing
**File:** `lib/core/model/admin.dart:14-18`

```dart
AdminData.fromMap(map, {required this.uid})
    : accessKey = map['accessKey'],
      secretKey = map['secretKey'],
      baseUrl = map['baseurl'],  // <-- NOTE: LOWERCASE 'baseurl'
      bucketName = map['bucketname'];
```

### Step 4: Firebase Source
**Firestore Location:** `admin/0o0hODIuOSbrKjosaNaY`

**Fields stored:**
- `baseurl` (lowercase) - CloudFront or S3 base URL
- `accessKey` - AWS Access Key
- `secretKey` - AWS Secret Key
- `bucketname` - S3 bucket name

## Why 403 Errors Occur

### Possible Scenarios:

1. **Wrong baseUrl Value**
   - Firebase admin doc has incorrect CloudFront domain
   - Example: `https://old-distribution.cloudfront.net` (disabled/deleted)
   - CloudFront returns 403 for all requests to disabled distribution

2. **S3 Bucket Permissions**
   - CloudFront Origin Access Identity (OAI) not configured correctly
   - S3 bucket policy doesn't allow CloudFront to read objects
   - Result: CloudFront can't access S3, returns 403 to clients

3. **Wrong Path Structure**
   - Generated path doesn't match S3 object layout
   - Example: URL generates `{baseUrl}/channel123/thumbnails/video.png`
   - But S3 actually has files at `{baseUrl}/channels/channel123/thumbs/video.png`
   - S3 returns 404 or 403

4. **Expired Signed URLs**
   - If using signed S3 URLs, signature may have expired
   - AWS returns 403 for expired signatures

5. **CloudFront Disabled**
   - Distribution disabled in AWS console
   - CloudFront returns 403 for all requests

## Data Validation

### Video Model (NO Deletion Field)
**File:** `lib/core/model/video.dart:1-257`

```dart
class Video {
  String? id;
  String channelID;
  String channelName;
  String? channelImage;
  String videoTitle;
  String category;
  String language;
  String? videoURL;
  String? audioURL;
  String? thumbNail;
  double? videoduration;
  DateTime? uploadTime;
  DocumentReference<Object?>? reference;
  bool? isMp4 = true;

  int? views = 0;
  DateTime? recentWatchTime;
  bool isPublic = true;  // <-- ONLY visibility control

  // NO:
  // bool? deleted;
  // bool? isDeleted;
  // String? status;  // (that indicates deletion)
}
```

**Conclusion:** Videos have no "deleted" or "isDeleted" field. They can only be hidden using `isPublic: false`.

### Video Queries
**File:** `lib/screens/explore/explore_screen.dart:64-75`

```dart
Query popularVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- FILTERS CORRECTLY
    .orderBy('views', descending: true);

Query recentVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- FILTERS CORRECTLY
    .orderBy('uploadTime', descending: true);
```

**Conclusion:** Queries correctly filter by `isPublic`. Videos with `isPublic: false` are properly hidden.

### Search Filtering
**File:** `lib/core/viewmodels/searchviewmodel.dart:212`

```dart
List<dynamic> facetFilters = ['isPublic:true'];  // <-- ALGOLIA FILTER

// Later applied:
query = query.facetFilter(facetFilters);
```

**Conclusion:** Algolia search also filters correctly.

## Error Interpretation Logic (THE REAL PROBLEM)

### Current Logic:
```
IF 403 error THEN show "video deleted"
```

### Why This Is Wrong:
- 403 = HTTP Forbidden
- Means: "You don't have permission to access this resource"
- Does NOT mean: "This resource was deleted"
- Could also mean: "Wrong URL", "Expired credentials", "Service misconfigured"

### Correct Interpretation:
```
403 error → "Unable to load thumbnail" or "Thumbnail unavailable"
404 error → Could mean "Not found" (possibly deleted)
500 error → "Server error"
Other errors → "Failed to load image"
```

## Flow Diagram: From Data to UI

```
[Firestore Query]
    ↓ (Filter: isPublic = true)
    ↓
[Video objects loaded successfully] ✓
    ↓
[URL Generation: AWSPath.thumbnailFromVideoData()]
    ↓
[CachedNetworkImage requests: {baseUrl}/{channelID}/thumbnails/{videoId}.png]
    ↓
[AWS CloudFront/S3 handles request]
    ↓
    ├─ 200 OK: Thumbnail displays normally ✓
    │
    ├─ 403 Forbidden: 
    │   └─ Current code shows: "video deleted" ✗ (WRONG)
    │   └─ Should show: "Unable to load thumbnail" or placeholder ✓
    │
    ├─ 404 Not Found:
    │   └─ Could indicate deleted thumbnail (but not video)
    │   └─ Show: "Image not found"
    │
    └─ Other errors:
        └─ Show: Generic "Failed to load image"
```

## Summary Table

| Aspect | Status | File | Issue |
|--------|--------|------|-------|
| **Video Deletion Field** | Exists | `video.dart:23` | NO - uses `isPublic` only |
| **Soft-Delete Mechanism** | Present | `video.dart` | NO - no soft-delete |
| **Firestore Queries** | Working | `explore_screen.dart:64-75` | NO - filters correctly |
| **Algolia Filtering** | Working | `searchviewmodel.dart:212` | NO - filters correctly |
| **Video Loading** | Working | Various screens | NO - videos load OK |
| **Thumbnail Loading** | BROKEN | Multiple screens | YES - 403 errors |
| **Error Interpretation** | WRONG | multiple files | YES - 403 ≠ "deleted" |
| **AWS Config** | SUSPECT | Firebase admin doc | YES - baseUrl likely wrong |

## Files Requiring Changes

### For Error Handling Fix:
1. `lib/screens/explore/local_widgets/custom_video_tile.dart`
2. `lib/screens/explore/local_widgets/single_category_videoList_tile.dart`
3. `lib/screens/library/library_page.dart`
4. `lib/screens/library/recent_watch_history_screen.dart`
5. `lib/screens/explore/local_widgets/categories_list_tile.dart`

### For AWS Configuration:
1. Firebase Firestore document: `admin/0o0hODIuOSbrKjosaNaY`
   - Field: `baseurl`
   - Verify it's a valid CloudFront or S3 URL

### For URL Generation (Optional Improvements):
1. `lib/utils/firebasepath.dart:61-78` - Add logging
2. `lib/core/services/firestoreservice.dart:531-540` - Add logging

## Conclusion

**This is NOT a deletion problem.** It's an AWS S3/CloudFront access problem being misreported as deletion. The fix requires:

1. **Short term:** Update error messages to not say "deleted" for 403 errors
2. **Long term:** Fix AWS CloudFront/S3 configuration and verify `baseUrl`
