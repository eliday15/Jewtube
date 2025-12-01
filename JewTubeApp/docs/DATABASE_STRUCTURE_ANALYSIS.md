# JewTube Firestore Database Structure Analysis

**Date**: 2025-09-30
**Purpose**: Comprehensive analysis of Firestore data models for website views implementation

## Executive Summary

This document provides a complete analysis of the JewTube platform's Firestore database structure, focusing on collections, data models, relationships, and field schemas needed to build website views for channels, subscriptions, videos, and all related functionality.

---

## Firestore Collections Overview

### Primary Collections

1. **channels** - Channel information and metadata
2. **all_videos** - All video content across the platform
3. **users** - User accounts and preferences
4. **Subscriptions** - Subscription relationships (Laravel convention)
5. **categories** - Video categories/topics
6. **comments** - User comments on videos
7. **admin** - Administrative settings and AWS credentials

### Collection Naming Conventions

**Important**: The platform uses inconsistent naming conventions between Flutter and Laravel:
- Flutter uses: `channels`, `all_videos`, `users` (lowercase)
- Laravel Models use: `Channels`, `Subscriptions`, `Comments` (PascalCase in $collection property)
- Both reference the **same Firestore collections** (case-insensitive in Firestore)

---

## 1. Channel Data Model

### Firestore Collection: `channels`

### Flutter Model (Dart)
**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/channel.dart`

#### Fields Schema:
```dart
{
  // Core Fields
  id: String,                    // Document ID (auto-generated)
  channelname: String,           // Channel display name
  profileurl: String,            // Avatar/profile image URL
  owner: String,                 // User ID of channel owner

  // Metrics
  numberofcounts: int,           // Total video count
  fakeSubscribers: int?,         // Manual subscriber count boost
  subscriberlist: Array<String>, // Array of user IDs subscribed

  // Content
  recentvideoslist: Array<Object>, // Last N videos (denormalized)
  recentUploadTime: Timestamp,     // Last upload timestamp

  // Status & Approval
  status: String,                // 'approved' | 'underreview' | 'rejected'
  rejectionReasonList: Array<String>?, // Reasons if rejected
  createdAt: Timestamp,
  approvedAt: Timestamp?
}
```

### Laravel Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Channel.php`

#### Fields Schema:
```php
[
  // Core Fields
  'channelName' => string,
  'channelDescription' => string,
  'channelThumbnail' => string,  // Avatar image
  'channelBanner' => string,     // Banner image
  'ownerId' => string,           // User ID
  'ownerName' => string,

  // Metrics
  'subscribersCount' => integer,
  'videosCount' => integer,
  'totalViews' => integer,

  // Status
  'isApproved' => boolean,
  'isVerified' => boolean,       // Verified badge
  'isSuspended' => boolean,

  // Additional
  'categoryId' => string,
  'socialLinks' => array,
  'about' => string,
  'createdAt' => datetime
]
```

### Field Mapping (Flutter ↔ Laravel)

| Flutter Field | Laravel Field | Notes |
|--------------|---------------|-------|
| `channelname` | `channelName` | Same data, different case |
| `profileurl` | `channelThumbnail` | Avatar image |
| N/A | `channelBanner` | Banner image (Laravel only) |
| `owner` | `ownerId` | User ID reference |
| `subscriberlist.length` | `subscribersCount` | Computed vs stored |
| `numberofcounts` | `videosCount` | Video count |
| `status` | `isApproved` | Different format |

### Relationships:
- **Owner**: `belongsTo` User (via `ownerId` / `owner`)
- **Videos**: `hasMany` Video (via `channelID`)
- **Subscribers**: `hasMany` Subscription (via `channelId`)

### Channel Approval Workflow:
```
1. User creates channel → status: 'underreview'
2. Admin reviews in admin panel
3. Admin approves → status: 'approved', approvedAt: timestamp
4. OR Admin rejects → status: 'rejected', rejectionReasonList: [reasons]
```

---

## 2. Video Data Model

### Firestore Collection: `all_videos`

### Flutter Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart`

#### Fields Schema:
```dart
{
  // Identity
  id: String,                    // Document ID

  // Channel Reference
  channelID: String,             // Foreign key to channels
  channelName: String,           // Denormalized
  channelImage: String?,         // Denormalized avatar

  // Content
  videoTitle: String,
  category: String,              // Category name
  language: String,              // 'English' | 'Spanish' etc.

  // Media URLs (AWS S3/CloudFront)
  videoURL: String?,             // Full video URL or path
  audioURL: String?,             // Audio-only URL
  thumbNail: String?,            // Thumbnail image

  // Metadata
  videoduration: double?,        // Duration in milliseconds
  uploadTime: Timestamp,
  isMp4: boolean,                // Format flag

  // Metrics
  views: int,                    // View count
  isPublic: boolean,             // Visibility flag

  // Random for shuffling
  random: int                    // Random number for shuffle queries
}
```

### Laravel Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Video.php`

#### Fields Schema:
```php
[
  // Core fields (matches Flutter)
  'videoTitle' => string,
  'videoURL' => string,
  'audioURL' => string,
  'thumbNail' => string,
  'channelID' => string,
  'channelName' => string,
  'channelImage' => string,
  'category' => string,
  'language' => string,
  'videoduration' => float,      // milliseconds
  'views' => integer,
  'uploadTime' => datetime,
  'isPublic' => boolean,
  'isMp4' => boolean,
  'random' => integer,

  // Legacy compatibility fields
  'title' => string,             // Maps to videoTitle
  'description' => string,
  'thumbnailUrl' => string,      // Maps to thumbNail
  'channelId' => string,         // Maps to channelID
  'duration' => float,           // Maps to videoduration
  'uploadTimestamp' => datetime, // Maps to uploadTime
  'isApproved' => boolean,
  'isPrivate' => boolean,
  'isDeleted' => boolean
]
```

### Media URL Structure (AWS S3 + CloudFront):
```
Base URL: https://dpaskz9rj5m2w.cloudfront.net

Video: {baseUrl}/{channelID}/videos/{videoId}.mp4
Thumbnail: {baseUrl}/{channelID}/thumbnails/{videoId}.png
Avatar: {baseUrl}/{channelID}/avatar/{channelID}.png
Audio: {baseUrl}/{channelID}/audio/{videoId}.m4a

Special cases:
- TorahAnytime videos: Start with 'https://ta-lectures'
- YouTube thumbnails: Start with 'https://i.ytimg.com'
```

### Helper Methods (Laravel):
```php
getThumbnailUrl()      // Returns full thumbnail URL
getVideoUrl()          // Returns full video URL
getChannelAvatarUrl()  // Returns channel avatar URL
getFormattedDuration() // Converts ms to HH:MM:SS
getFormattedViews()    // Formats view count (1.2K, 3.5M)
```

### Relationships:
- **Channel**: `belongsTo` Channel (via `channelID`)

---

## 3. User Data Model

### Firestore Collection: `users`

### Flutter Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/user.dart`

#### Fields Schema:
```dart
{
  userId: String,                // Document ID or explicit field
  name: String,                  // First name
  lastname: String?,
  email: String,
  profileurl: String?,           // Avatar URL

  // Permissions
  isadmin: boolean,              // Admin privileges

  // Subscriptions
  subscribedTo: Array<String>,   // Array of channel IDs

  // Watch History
  recent_watch_videos: Array<Object>, // Recent videos watched

  // Channel Ownership
  channelsCount: int             // Number of owned channels
}
```

### Laravel Model (Admin Users)
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/User.php`

This is the **admin panel** user model (separate from Firestore users):
```php
[
  'name' => string,
  'email' => string,
  'password' => string (hashed)
]
```

**Note**: Admin panel users are stored in **MySQL/PostgreSQL**, NOT Firestore!

### NormalUser Model (Firestore reference in Laravel)
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/NormalUser.php`

This references the Firestore `users` collection for API purposes.

---

## 4. Subscription Data Model

### Firestore Collection: `Subscriptions` (or lowercase `subscriptions`)

### Laravel Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Subscription.php`

#### Fields Schema:
```php
[
  'userId' => string,            // Subscriber user ID
  'channelId' => string,         // Channel being subscribed to
  'subscribedAt' => datetime,    // Subscription timestamp
  'notificationsEnabled' => boolean // Push notification preference
]
```

### Flutter Implementation
**Note**: Flutter app does NOT use a separate Subscriptions collection!

Instead, it uses **denormalized arrays**:
1. User document: `subscribedTo` array (list of channel IDs)
2. Channel document: `subscriberlist` array (list of user IDs)

#### Subscribe Process (Flutter):
```dart
// In firestoreservice.dart line 467-490
subscribeToChannel({channelid, userid, subscriptionstatus}) {
  if (subscriptionstatus) {
    // UNSUBSCRIBE
    userDoc(userid).update({
      'subscribedTo': FieldValue.arrayRemove([channelid])
    });
    channelDoc(channelid).update({
      'subscriberlist': FieldValue.arrayRemove([userid])
    });
  } else {
    // SUBSCRIBE
    userDoc(userid).update({
      'subscribedTo': FieldValue.arrayUnion([channelid])
    });
    channelDoc(channelid).update({
      'subscriberlist': FieldValue.arrayUnion([userid])
    });
  }
}
```

### Subscription Mechanism Discrepancy

**CRITICAL FINDING**: There are TWO different subscription systems:

1. **Flutter App**: Uses denormalized arrays in `users` and `channels` collections
2. **Laravel Panel**: Expects a separate `Subscriptions` collection

**Recommendation**: For website views, you should:
- Option A: Mirror Flutter's approach (use arrays in user/channel docs)
- Option B: Create `Subscriptions` collection and sync both systems
- Option C: Query users/channels collections to compute subscriptions dynamically

---

## 5. Category Data Model

### Firestore Collection: `categories`

### Laravel Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Category.php`

#### Fields Schema:
```php
[
  'categoryName' => string,      // Display name
  'imageUrl' => string?,         // Category image
  'totalVideos' => integer,      // Video count

  // Legacy fields
  'name' => string,              // Alternative name field
  'enabled' => boolean,
  'order' => integer,            // Sort order
  'icon' => string              // Icon class (e.g., 'fas fa-torah')
]
```

### Category Icons (Hard-coded in model):
```php
'Torah Study' => 'fas fa-torah',
'Jewish History' => 'fas fa-history',
'Kosher Cooking' => 'fas fa-utensils',
'Hebrew Language' => 'fas fa-language',
'Jewish Music' => 'fas fa-music',
'Philosophy' => 'fas fa-brain',
'Holidays' => 'fas fa-calendar-alt',
'Kids Content' => 'fas fa-child',
'Talmud' => 'fas fa-book',
'Education' => 'fas fa-graduation-cap',
'Shabbat' => 'fas fa-star-of-david',
'Prayer' => 'fas fa-pray',
Default => 'fas fa-video'
```

### Relationships:
- **Videos**: Videos filtered by `category` field (string match)

---

## 6. Comment Data Model

### Firestore Collection: `comments`

### Laravel Model
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Comment.php`

#### Fields Schema:
```php
[
  'videoId' => string,           // Foreign key to video
  'userId' => string,            // Commenter user ID
  'userName' => string,          // Denormalized name
  'userAvatar' => string?,       // Denormalized avatar
  'content' => string,           // Comment text
  'likes' => integer,
  'dislikes' => integer,
  'timestamp' => datetime,
  'parentCommentId' => string?,  // For threaded replies
  'isDeleted' => boolean
]
```

### Relationships:
- **Video**: `belongsTo` Video
- **User**: `belongsTo` User
- **Parent**: `belongsTo` Comment (self-referencing)
- **Replies**: `hasMany` Comment

---

## 7. Data Relationships Diagram

```
┌─────────────┐
│   User      │
│  (users)    │
└──────┬──────┘
       │
       │ subscribedTo[]
       │ (denormalized)
       ├───────────────────┐
       │                   │
       ▼                   ▼
┌─────────────┐      ┌─────────────┐
│   Channel   │      │Subscription │
│ (channels)  │◄─────│             │
└──────┬──────┘      └─────────────┘
       │                   │
       │ owner             │ userId
       │                   │ channelId
       │                   │
       │ subscriberlist[]  │
       │ (denormalized)    │
       │                   │
       ├───────────────────┘
       │
       │ channelID (FK)
       │
       ▼
┌─────────────┐
│    Video    │
│(all_videos) │
└──────┬──────┘
       │
       │ category (string)
       │
       ▼
┌─────────────┐
│  Category   │
│(categories) │
└─────────────┘
       │
       │ videoId (FK)
       │
       ▼
┌─────────────┐
│   Comment   │
│ (comments)  │
└─────────────┘
```

---

## 8. Data Structure Issues & Recommendations

### Issue 1: Dual Subscription Systems
**Problem**: Flutter uses arrays, Laravel expects a collection.

**Solutions**:
1. **Short-term**: Use `subscribedTo` array in user docs for website
2. **Long-term**: Create sync mechanism to maintain both systems
3. **Best**: Migrate to single `Subscriptions` collection across platform

### Issue 2: Inconsistent Field Naming
**Problem**: `channelname` vs `channelName`, `channelID` vs `channelId`

**Solution**:
- Create field mapping layer in Laravel models
- Use getter methods to handle both conventions

### Issue 3: Denormalized Data
**Problem**: Channel names/images stored in video documents.

**Impact**: When channel updates profile, videos don't auto-update.

**Solutions**:
- Accept eventual consistency
- Implement background job to sync on channel updates
- OR query channel data on-demand (slower but always accurate)

### Issue 4: No Direct Subscription Collection
**Problem**: Can't efficiently query "all subscribers of a channel" or "all subscriptions of a user"

**Current Workaround**:
- For user's subscriptions: Read `subscribedTo` array from user doc
- For channel's subscribers: Read `subscriberlist` array from channel doc

**Limitation**: Array fields limited to ~1MB (about 20,000+ IDs)

### Issue 5: Missing Subscriber Count in Firestore
**Problem**: `subscribersCount` field may not exist in all channel documents.

**Solution**: Compute from `subscriberlist.length` or migrate data.

---

## 9. Available Fields for Website Views

### Channel View Page
**Available Data**:
```
✓ channelName / channelname
✓ channelThumbnail / profileurl (avatar)
✓ channelBanner (Laravel only, may not exist in Firestore)
✓ subscribersCount / subscriberlist.length
✓ videosCount / numberofcounts
✓ isVerified (verification badge)
✓ channelDescription / about
✓ createdAt
✓ Videos (query all_videos where channelID == id)
```

**Missing Data**:
- Total views (need to aggregate from videos)
- Join date display (use createdAt)
- Social links (may be in socialLinks array)

### Subscription Feed
**Available Data**:
```
✓ User's subscribedTo array (channel IDs)
✓ For each channel: fetch channel document
✓ For each channel: query latest videos
✓ Sort by uploadTime desc
```

**Query Strategy**:
```php
1. Get user document
2. Extract subscribedTo[] array
3. For each channel ID:
   - Fetch channel document
   - Query videos where channelID == id
4. Merge and sort by uploadTime
5. Paginate
```

### Video List Views
**Available Data**:
```
✓ videoTitle
✓ thumbNail (with helper to generate full URL)
✓ channelName (denormalized)
✓ channelImage (denormalized)
✓ views (formatted)
✓ videoduration (formatted as MM:SS)
✓ uploadTime (relative time: "2 days ago")
✓ category
```

### Search & Discovery
**Available via Algolia**:
- Index: `all_videos`
- Searchable fields: videoTitle, channelName, category
- Facets: category, language
- Filters: isPublic == true

---

## 10. Visibility & Approval Logic

### Video Visibility
```php
// From FirebaseModel line 123-127
visible() {
  isApproved === true || !isset(isApproved)
  AND isPrivate === false || !isset(isPrivate)
  AND isDeleted === false || !isset(isDeleted)
}
```

**For videos**: `isPublic` field (not isPrivate!)

### Channel Visibility
```php
// From Channel model
scopeApproved() {
  isApproved === true
}

scopeActive() {
  isSuspended === false
}
```

**Flutter uses**: `status` field ('approved', 'underreview', 'rejected')

---

## 11. Firebase Path Constants

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`

```dart
Static Collections:
- usersC = db.collection("users")
- allVideosC = db.collection("all_videos")
- channelC = db.collection("channels")
- categoryC = db.collection("categories")
- reportC = db.collection("report")
- adminC = db.collection("admin")
- commentsC = db.collection("comments")
```

**No `subscriptions` collection referenced in Flutter!**

---

## 12. Implementation Recommendations for Website Views

### Channel Page
```php
Route: /channel/{id}

Data needed:
1. Channel::find($id)
2. Video::where('channelID', $id)->visible()->orderBy('uploadTime', 'desc')
3. Subscriber count: channel->subscribersCount ?? count(channel->subscriberlist)
4. Check if current user subscribed: in_array($channelId, $user->subscribedTo)
```

### Subscriptions Page
```php
Route: /subscriptions

Data needed:
1. $user = Auth::user() (Firestore user)
2. $channelIds = $user->subscribedTo
3. $channels = Channel::whereIn('id', $channelIds)
4. For each channel: get latest videos
5. Merge and sort by uploadTime
```

### Subscribe/Unsubscribe Action
```php
// Option 1: Use arrays (match Flutter)
$user->update([
  'subscribedTo' => FieldValue::arrayUnion([$channelId])
]);
$channel->update([
  'subscriberlist' => FieldValue::arrayUnion([$userId])
]);

// Option 2: Use Subscription collection (current Laravel model)
Subscription::create([
  'userId' => $userId,
  'channelId' => $channelId,
  'subscribedAt' => now(),
  'notificationsEnabled' => true
]);
$channel->incrementSubscribers();
```

### Video Player Page
```php
Route: /watch/{videoId}

Data needed:
1. Video::find($videoId)
2. Channel::find($video->channelID)
3. Related videos: Video::where('category', $video->category)->limit(10)
4. Comments: Comment::where('videoId', $videoId)
5. Increment views: $video->increment('views')
```

---

## 13. Data Migration Needs

### Missing Fields to Add:
1. **Channel Banner**: Add `channelBanner` field to existing channels
2. **Subscriber Count**: Ensure `subscribersCount` populated (or compute)
3. **Total Views**: Aggregate from videos or add field
4. **Social Links**: Populate `socialLinks` array

### Field Standardization:
1. Decide on `channelID` vs `channelId` (recommend: use getChannelId() method)
2. Standardize `isPublic` vs `isPrivate` (videos currently use `isPublic`)
3. Add `isApproved` to videos if using approval workflow

---

## 14. Performance Considerations

### Query Optimization:
```
✓ Channel page: Single doc + filtered video query
✓ Video page: Single doc + channel doc + category filter
✗ Subscriptions: N+1 queries (fetch each channel separately)
✗ Category page: Full collection scan
```

### Recommendations:
1. **Cache channel data** in Redis/Memcached
2. **Paginate video queries** (currently implemented)
3. **Use Algolia** for search and category browsing
4. **Denormalize subscriber counts** in channel docs (already done)
5. **Create composite indexes** for common queries

### Firestore Indexes Needed:
```
all_videos:
  - channelID ASC, uploadTime DESC
  - category ASC, uploadTime DESC
  - isPublic ASC, uploadTime DESC

channels:
  - status ASC, createdAt DESC
  - isApproved ASC, isSuspended ASC
```

---

## 15. Summary: Data Available for Website Views

### ✅ Fully Available:
- Channel details (name, avatar, description, metrics)
- Video details (title, thumbnail, URL, duration, views)
- User subscription lists (subscribedTo array)
- Category information
- Comments on videos
- Channel approval status

### ⚠️ Partially Available:
- Subscriber counts (may need computation)
- Channel banners (may not exist in Firestore)
- Total channel views (need aggregation)
- Subscription timestamps (if using array method)

### ❌ Not Available / Needs Implementation:
- Separate Subscriptions collection (if required)
- Notification preferences per subscription
- Watch history with timestamps (exists in subcollection)
- Like/dislike on videos (not in schema)

---

## Conclusion

The Firestore database structure is **functional but has inconsistencies** between the Flutter app and Laravel expectations. The main challenge for building website views is the **dual subscription system** (arrays vs collection).

**Recommended Approach**:
1. Use the existing denormalized arrays (`subscribedTo`, `subscriberlist`) for initial implementation
2. Create helper methods in Laravel models to abstract the differences
3. Plan a migration to a unified subscription system for scalability
4. Implement proper caching for frequently accessed data
5. Use Algolia for search and discovery features

All necessary data IS available in Firestore to build complete website views for channels, subscriptions, video browsing, and playback.
