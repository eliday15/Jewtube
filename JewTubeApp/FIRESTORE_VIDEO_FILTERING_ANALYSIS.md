# Firestore Video Filtering Analysis

## Investigation Summary

A very thorough analysis of the Flutter app's Firestore queries reveals **a critical and systematic filtering issue** that is causing videos to appear as "deleted" when they shouldn't be. The problem stems from restrictive `isPublic` filters applied inconsistently across different screens and services.

---

## Critical Finding: The isPublic Filter Problem

### The Core Issue

**Most user-facing screens filter videos by `isPublic: true`**, meaning videos where `isPublic = false` are completely hidden from users.

Key locations enforcing this filter:
1. **Explore Screen** - Popular & Recent videos
2. **Category/Search Results** - All displayed videos
3. **Channel Page** - Subscriber views of channel videos
4. **Hebrew Search in Firestore** - Fallback search
5. **Single Category Screen** - Category-filtered videos

---

## Detailed Query Analysis

### 1. EXPLORE SCREEN
**File**: `/lib/screens/explore/explore_screen.dart` (Lines 64-75)

```dart
// Build the base query for popular videos
Query popularVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- RESTRICTIVE FILTER
    .orderBy('views', descending: true);

// Build the base query for recent videos
Query recentVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- RESTRICTIVE FILTER
    .orderBy('uploadTime', descending: true);
```

**Impact**: Users see only public videos in the explore section
**Status**: FILTERED - Videos with `isPublic=false` are hidden

---

### 2. CHANNEL PAGE VIDEOS
**File**: `/lib/core/viewmodels/channelpagemodel.dart` (Lines 37-40)

```dart
Query baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- RESTRICTIVE FILTER
    .where('channelID', isEqualTo: channelID)
    .orderBy('uploadTime', descending: true);
```

**Impact**: When viewing a channel, users only see public videos
**Status**: FILTERED - Private channel videos are hidden from subscribers

---

### 3. SINGLE CATEGORY SCREEN
**File**: `/lib/screens/explore/single_category_all_videos_screen.dart` (Line 40)

```dart
Query baseQuery = FirebasePath.allVideosC.where('isPublic', isEqualTo: true);
```

**Impact**: Category-filtered videos show only public ones
**Status**: FILTERED - Non-public category content is hidden

---

### 4. HEBREW SEARCH (Firestore Fallback)
**File**: `/lib/core/viewmodels/searchviewmodel.dart` (Lines 543-547)

```dart
final recentVideosQuery = await FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // <-- RESTRICTIVE FILTER
    .orderBy('uploadTime', descending: true)
    .limit(1000)
    .get();
```

**Impact**: Hebrew search only looks through public videos
**Status**: FILTERED - Cannot find unpublished content via Hebrew search

---

### 5. RECOMMENDATION SERVICE (Home Feed)
**File**: `/lib/core/services/recommendation_service.dart` (Lines 34-65)

```dart
Query baseQuery = FirebasePath.allVideosC;

// Filters for language and category BUT NO isPublic FILTER
if (!selectedLanguages.contains('All') && selectedLanguages.isNotEmpty) {
    baseQuery = baseQuery.where('language', whereIn: selectedLanguages);
}

if (category != null) {
    baseQuery = baseQuery.where('category', isEqualTo: category);
}

// No isPublic filter here - recommends ALL videos regardless of public status
```

**Impact**: Recommendation service returns both public and private videos
**Status**: NOT FILTERED - Returns all videos

---

### 6. ALGOLIA SCRIPT
**File**: `/lib/scripts/reindex_algolia.dart` (Line 28)

```dart
.where('isPublic', isEqualTo: true)  // <-- RESTRICTIVE FILTER
```

**Status**: Algolia only indexes public videos

---

### 7. FIRESTORE SERVICE METHODS

#### loadVideosByChannelID() (Lines 102-119)
```dart
var snapshot = await ref
    .where('channelID', isEqualTo: channelID)
    .orderBy('uploadTime', descending: true)
    .get();
```
**Status**: NOT FILTERED - Returns all channel videos

#### filterVideosByLanguage() (Lines 84-100)
```dart
if (language.toUpperCase() == 'ALL') {
    ref = FirebasePath.allVideosC.orderBy('uploadTime', descending: true);
} else {
    ref = FirebasePath.allVideosC
        .where('language', isEqualTo: language)
        .orderBy('uploadTime', descending: true);
}
```
**Status**: NOT FILTERED - Returns all videos regardless of isPublic

#### getVideo(String videoId) (Lines 133-162)
```dart
var snapshot = await ref
    .where('id', isEqualTo: videoId)
    .orderBy('uploadTime', descending: true)
    .limit(1)
    .get();
```
**Status**: NOT FILTERED - Direct video access bypasses filters

---

### 8. ADMIN PANEL - Review Videos
**File**: `/lib/screens/channel_owner/review_videos_list_admin_screen.dart` (Lines 83-85)

```dart
query: FirebasePath.allVideosC
    .where('isPublic', isEqualTo: false)  // <-- Inverse filter for admins
    .orderBy('uploadTime', descending: true)
```

**Status**: INVERTED FILTER - Shows only unpublished videos to admins

---

### 9. VIDEO MODEL DEFAULT
**File**: `/lib/core/model/video.dart` (Lines 23, 44, 162)

```dart
class Video {
  bool isPublic = true;  // Default is public
  
  // Constructor
  this.isPublic = false,  // Default to private when creating
  
  // fromJson
  isPublic = map['isPublic'] != null ? map['isPublic'] : true;  // Default to true from Firestore
}
```

**Issue**: Constructor defaults to `false`, but fromJson defaults to `true` - INCONSISTENT DEFAULTS

---

## Summary of Query Patterns

| Component | Location | Filter Applied | Behavior |
|-----------|----------|-----------------|----------|
| Explore Screen | explore_screen.dart | `isPublic = true` | Hides unpublished videos |
| Channel Page | channelpagemodel.dart | `isPublic = true` | Hides private channel videos |
| Single Category | single_category_all_videos_screen.dart | `isPublic = true` | Hides unpublished category content |
| Hebrew Search | searchviewmodel.dart | `isPublic = true` | Cannot find unpublished content |
| Home Feed | recommendation_service.dart | None | Shows all videos |
| Firestore Service | firestoreservice.dart | Varies | Depends on method |
| Admin Review | review_videos_list_admin_screen.dart | `isPublic = false` | Shows only unpublished |
| Algolia | reindex_algolia.dart | `isPublic = true` | Only indexes public |

---

## Why Videos Appear as "Deleted"

### Scenario 1: Video isPublic = false
- Video exists in Firestore
- Video was created with `isPublic = false` (default in constructor)
- OR Admin marked video as non-public
- User navigates to Explore/Channel/Category screens
- All queries filter by `isPublic = true`
- Video doesn't appear in results
- **User thinks video is deleted**

### Scenario 2: Inconsistent Filter Application
- Some screens apply `isPublic = true` filter
- Other screens don't apply the filter
- User sees video on Home but not on Explore
- **User thinks video is deleted from some areas**

### Scenario 3: Video marked private in admin panel
- Admin marks video as private (`isPublic = false`)
- Most screens stop showing it immediately
- Recommendation service might still return it
- **Inconsistent visibility causes confusion**

---

## Root Causes

### 1. Inconsistent Filter Application
The same data is queried differently across the app:
- Some queries filter by `isPublic: true`
- Some queries don't filter at all
- Some queries filter by `isPublic: false` (admin)

### 2. Missing Global Filter Strategy
There's no centralized approach to filtering. Each screen implements its own logic.

### 3. Confusing Default Values
```dart
// Constructor: defaults to false
this.isPublic = false

// fromJson: defaults to true  
isPublic = map['isPublic'] != null ? map['isPublic'] : true
```

### 4. No Documentation
The `isPublic` field has no documentation explaining:
- What "public" means
- When videos should be `true` vs `false`
- How filters should be applied globally

### 5. Algolia vs Firestore Mismatch
- Algolia only indexes `isPublic = true` videos
- But some Firestore queries return all videos
- Creates data inconsistency between search and direct browsing

---

## Data Inconsistency Evidence

### What exists in Firestore
```
Video A: isPublic = true   ✓ Appears everywhere
Video B: isPublic = false  ✗ Appears only in:
                             - Home feed (recommendation_service.dart)
                             - Direct video lookup (getVideo)
                             - Channel owner's admin panel
                           ✓ Hidden on:
                             - Explore page
                             - Channel view (as subscriber)
                             - Category browse
                             - Search results
Video C: isPublic = null   ? Defaults to true in fromJson()
```

---

## Impact Analysis

### For Regular Users
- Videos disappear from Explore when marked non-public
- Videos disappear from channel view when marked non-public
- Videos disappear from category when marked non-public
- But videos persist in Home feed (inconsistent)

### For Admins
- Can view unpublished videos in admin panel
- See opposite query: `isPublic = false`
- Cannot easily browse mix of public/private

### For Developers
- No clear contract about which queries should be public/private
- Difficult to maintain consistent filtering
- Easy to miss a screen when changing filtering logic
- Multiple sources of truth for visibility

---

## Recommendations for Fixes

### Option 1: Remove isPublic Filter (Most Permissive)
Remove the `where('isPublic', isEqualTo: true)` from:
- explore_screen.dart
- channelpagemodel.dart  
- single_category_all_videos_screen.dart
- searchviewmodel.dart

**Pros**: All videos visible to all users
**Cons**: Completely ignores the intent of `isPublic` field

### Option 2: Enforce isPublic = true Everywhere (Most Restrictive)
Add `where('isPublic', isEqualTo: true)` to:
- recommendation_service.dart (home feed)
- filterVideosByLanguage() in firestoreservice.dart
- getVideo() method in firestoreservice.dart

**Pros**: Consistent filtering everywhere
**Cons**: Some videos may genuinely need to be hidden

### Option 3: Clarify Intent & Implement Consistently (Recommended)
1. Define what `isPublic` actually means
2. Apply same logic everywhere (except admin panel)
3. Fix default values in Video model
4. Add documentation
5. Create helper method: `buildPublicVideosQuery()`

### Option 4: Replace with Status Field (Future Improvement)
Instead of boolean `isPublic`, use enum:
```dart
enum VideoStatus { draft, published, archived, deleted }
```
More expressive and handles multiple states

---

## Key Files to Review

1. `/lib/screens/explore/explore_screen.dart` - Lines 64-75
2. `/lib/core/viewmodels/channelpagemodel.dart` - Lines 37-40
3. `/lib/screens/explore/single_category_all_videos_screen.dart` - Line 40
4. `/lib/core/viewmodels/searchviewmodel.dart` - Lines 543-547
5. `/lib/core/services/recommendation_service.dart` - Lines 34-65
6. `/lib/core/model/video.dart` - Lines 23, 44, 162
7. `/lib/screens/channel_owner/review_videos_list_admin_screen.dart` - Lines 83-85

---

## Conclusion

Videos are showing as "deleted" because **most user-facing screens apply a restrictive `isPublic: true` filter, while some background services don't apply this filter at all**. This creates an inconsistent user experience where videos appear and disappear depending on which screen you're on.

The solution requires:
1. **Decision**: What should `isPublic` mean for your platform?
2. **Consistency**: Apply the same filter everywhere (or nowhere)
3. **Clarity**: Document the intent and defaults
4. **Centralization**: Create a single method for building video queries

The issue is not with Firestore data, but with **how the app queries and filters that data**.
