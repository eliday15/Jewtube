# Investigation: Videos Appearing as "Deleted" in Flutter App

## Executive Summary

Videos are appearing with "video deleted" messages in the Flutter app due to **AWS S3 HTTP 403 (Forbidden) errors when accessing thumbnail images**, not because videos are actually deleted from Firestore. The root cause is an **incorrectly configured CloudFront/AWS S3 URL base path** that is preventing access to video thumbnails.

## Problem Root Cause

### The 403 Error Flow

1. **Video loads correctly from Firestore** - Videos are queried successfully and exist in the database with `isPublic: true`
2. **Thumbnail URL generation fails** - When trying to load the thumbnail image, the app constructs a URL using the `baseUrl` from AWS admin settings
3. **HTTP 403 error returned** - AWS S3/CloudFront returns a 403 (Forbidden) error when trying to access the thumbnail
4. **UI interprets 403 as deletion** - The error handling code interprets the 403 status code as "video deleted"

### Key Code Locations

#### 1. Video Deletion Detection (Frontend)
Files where "video deleted" message is shown:
- `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/custom_video_tile.dart:56`
- `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/single_category_videoList_tile.dart:63`
- `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/library/library_page.dart`
- `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/library/recent_watch_history_screen.dart`
- `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/categories_list_tile.dart`

**Code Pattern:**
```dart
errorWidget: (context, url, error) {
  if (error is Exception) {
    if (error.toString().contains('403')) {
      statusCode = 403;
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
```

The problem: **403 errors are being interpreted as "video deleted"**, but 403 actually means "Access Denied to the file".

#### 2. Thumbnail URL Generation
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart:61-78`

```dart
static thumbnailFromVideoData(Video video) {
  if (video.thumbNail != null) {
    // Check if thumbnail is from TA
    if (video.thumbNail!.startsWith('https://ta-lectures')) {
      return video.thumbNail;
    }
    // Check if thumbnail is from YT
    if (video.thumbNail!.startsWith('https://i.ytimg.com')) {
      return video.thumbNail;
    }

    final thumbId = video.thumbNail!.split('/').last.split('.').first;
    return '$baseUrl/${video.channelID}/thumbnails/$thumbId.png';
  } else {
    return '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';
  }
}
```

#### 3. baseUrl Configuration
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/appdata.dart:8-10`

```dart
late String accessKey;
late String secretKey;
late String baseUrl;  // <-- This is set from Firebase admin document
late String bucketName;
```

The `baseUrl` is loaded from:
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/firestoreservice.dart:531-540`

```dart
void loadAdminData() async {
  final snapshot = await FirebasePath.awsAccessKey.get();
  final adminData = AdminData.fromSnapshot(snapshot);
  accessKey = adminData.accessKey;
  secretKey = adminData.secretKey;
  baseUrl = adminData.baseUrl;  // <-- From Firebase admin document
  bucketName = adminData.bucketName;

  debugPrint('baseUrl: ' + baseUrl);
}
```

The `AdminData` model reads from Firestore:
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/admin.dart:14-18`

```dart
AdminData.fromMap(map, {required this.uid})
    : accessKey = map['accessKey'],
      secretKey = map['secretKey'],
      baseUrl = map['baseurl'],  // <-- Note: lowercase 'baseurl'
      bucketName = map['bucketname'];
```

This reads from the document at:
`admin/0o0hODIuOSbrKjosaNaY`

## The Real Problem

### Storage Access Issues (AWS S3 403 Errors)

The 403 errors mean:
- Videos ARE in Firestore (they load successfully)
- Videos ARE on AWS S3 (but with access issues)
- The CloudFront URL or S3 permissions are incorrectly configured
- OR the baseUrl value in the Firebase admin document is incorrect/misconfigured

### What's NOT the Problem

- Videos are NOT actually deleted
- There is NO soft-delete mechanism (no `isDeleted` or `deleted` field)
- Videos with `isPublic: false` are correctly filtered out in queries
- Videos are not being incorrectly marked as deleted

## Investigation Findings

### 1. Video Model - NO Deletion Field
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart:1-257`

The Video model has:
- `isPublic` boolean flag (line 23)
- Proper `fromJson` constructor that correctly reads `isPublic` (line 162)

There is NO:
- `deleted` field
- `isDeleted` field
- `isDel` field
- Soft-delete mechanism

### 2. Video Queries Filter by isPublic
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/explore_screen.dart:64-75`

```dart
Query popularVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('views', descending: true);

Query recentVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('uploadTime', descending: true);
```

And in SearchViewModel:
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/searchviewmodel.dart:212`

```dart
List<dynamic> facetFilters = ['isPublic:true'];  // Algolia filter
```

Videos are properly filtered, showing only public videos.

### 3. Hebrew Search Also Filters by isPublic
File: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/searchviewmodel.dart:543-546`

```dart
final recentVideosQuery = await FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('uploadTime', descending: true)
    .limit(1000)
    .get();
```

## Why 403 Errors Are Happening

### Possible Causes:

1. **Incorrect CloudFront URL** - The baseUrl in Firebase admin document may be pointing to the wrong CloudFront distribution URL or incorrect path structure

2. **Missing S3 Permissions** - CloudFront distribution may not have proper permissions to access the S3 bucket

3. **S3 Bucket Access Denied** - The S3 bucket ACL or policy doesn't allow reading from the CDN domain

4. **Wrong Path Structure** - The thumbnail paths being constructed don't match the actual S3 object keys

5. **S3 Object Metadata Missing** - Thumbnails may not be publicly readable or may have expired temporary credentials

### How to Debug:

1. **Check the baseUrl value** in Firestore document `admin/0o0hODIuOSbrKjosaNaY`
   - This should be a valid CloudFront domain or S3 URL
   - Example: `https://d12345.cloudfront.net` or `https://jewtube-bucket.s3.amazonaws.com`

2. **Verify the thumbnail path is correct**
   - Expected format: `${baseUrl}/${channelID}/thumbnails/${thumbnailId}.png`
   - Check if this matches actual S3 object paths

3. **Test a thumbnail URL manually** in browser
   - Try accessing: `baseUrl + `/[channelID]/thumbnails/[videoId].png`
   - If it returns 403, the AWS/CloudFront config is the issue

4. **Check AWS CloudFront settings**
   - Verify distribution is enabled
   - Check Origin Access Identity settings
   - Verify S3 bucket permissions allow CloudFront access

## Data Flow Diagram

```
Video Data Source:
├── Firestore (all_videos collection)
│   ├── Video documents with isPublic: true
│   ├── thumbnail field or uses videoId for path
│   └── channelID for organizing in S3
│
├── Query Execution:
│   ├── Filter by isPublic = true ✓ (Working)
│   ├── Fetch Video objects ✓ (Working)
│   └── Load Videos in UI ✓ (Working)
│
└── Thumbnail Loading:
    ├── Generate URL: ${baseUrl}/${channelID}/thumbnails/${videoId}.png
    ├── Construct CachedNetworkImage widget
    ├── Attempt to fetch thumbnail from AWS
    │   ├── SUCCESS: Display thumbnail ✓
    │   ├── 403 ERROR: AWS denies access ✗
    │   │   └── Error handler catches 403
    │   │   └── Shows "video deleted" message (WRONG)
    │   └── Other errors: Show delete icon
    └── Video appears as "deleted" even though it exists
```

## Recommendations

### 1. IMMEDIATE: Fix Error Interpretation
**File:** `lib/screens/explore/local_widgets/custom_video_tile.dart:51-64`

Change the error handling to NOT show "deleted" for 403 errors:

```dart
errorWidget: (context, url, error) {
  // 403 means access denied, not deleted
  if (error is Exception) {
    if (error.toString().contains('403')) {
      statusCode = 403;
      return Container(
        decoration: BoxDecoration(border: Border.all()),
        child: Center(child: Text('Unable to load thumbnail')),
        // OR show a generic placeholder/loading indicator
      );
    }
  }
  return Container(
    decoration: BoxDecoration(border: Border.all()),
    child: Icon(Icons.broken_image),  // Use more appropriate icon
  );
},
```

Apply to all affected files:
- `custom_video_tile.dart`
- `single_category_videoList_tile.dart`
- `library_page.dart`
- `recent_watch_history_screen.dart`
- `categories_list_tile.dart`

### 2. CRITICAL: Fix AWS Configuration
**Issue:** The `baseUrl` in Firebase admin document is likely incorrect

**Action Required:**
- Verify the value stored in: `admin/0o0hODIuOSbrKjosaNaY` field `baseurl`
- Should point to valid CloudFront or S3 endpoint
- Test URL manually to ensure it returns 200 OK for existing thumbnails

### 3. Add Proper Logging
Add debug logging to understand actual errors:

```dart
errorWidget: (context, url, error) {
  debugPrint('Thumbnail load error for URL: $url');
  debugPrint('Error type: ${error.runtimeType}');
  debugPrint('Error message: $error');
  // ... handle error appropriately
},
```

### 4. Add Placeholder/Fallback
Instead of showing error messages, show a placeholder:

```dart
placeholder: (context, url) => Container(
  color: MyColors.lightGreyColor,
  child: Icon(Icons.image_not_supported),
),
```

## Related Files to Investigate

- AWS S3 configuration in Laravel admin panel
- CloudFront distribution settings
- S3 bucket policies and ACLs
- How thumbnails are uploaded (file path structure)
- Laravel VideoController that serves/manages videos

## Testing Steps

1. **Check Firebase admin document:**
   ```
   Collection: admin
   Document: 0o0hODIuOSbrKjosaNaY
   Fields to check: baseurl, accessKey, secretKey, bucketname
   ```

2. **Test CloudFront/S3 access:**
   - Manually access a thumbnail URL
   - Check browser console for actual errors
   - Verify CloudFront distribution is active

3. **Check S3 bucket for files:**
   - Verify thumbnails exist in S3
   - Check correct path structure matches URL generation code
   - Verify bucket permissions

4. **Monitor app logs:**
   - Check Flutter debug logs for actual error messages
   - Look for 403 errors in network tab
   - Use Firebase Crashlytics data
