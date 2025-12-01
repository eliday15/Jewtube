# Firestore Video Queries - Quick Reference Guide

## All Video Queries in the App

### Public-Facing User Screens (Apply isPublic = true)

#### 1. Explore Screen - Popular Videos
```
File: lib/screens/explore/explore_screen.dart:65
Query: allVideosC.where('isPublic', true).orderBy('views', desc)
Users see: Only public videos, sorted by views
```

#### 2. Explore Screen - Recent Videos
```
File: lib/screens/explore/explore_screen.dart:70
Query: allVideosC.where('isPublic', true).orderBy('uploadTime', desc)
Users see: Only public videos, sorted by date
```

#### 3. Channel Page - Videos from Specific Channel
```
File: lib/core/viewmodels/channelpagemodel.dart:37-40
Query: allVideosC.where('isPublic', true)
           .where('channelID', '==', channelID)
           .orderBy('uploadTime', desc)
Users see: Only public videos from a channel
```

#### 4. Single Category Screen
```
File: lib/screens/explore/single_category_all_videos_screen.dart:40
Query: allVideosC.where('isPublic', true)
             [+ optional category filter]
             [+ optional language filter]
             .orderBy(views or uploadTime)
Users see: Only public videos in category
```

#### 5. Hebrew Search - Firestore Fallback
```
File: lib/core/viewmodels/searchviewmodel.dart:543-547
Query: allVideosC.where('isPublic', true)
           .orderBy('uploadTime', desc)
           .limit(1000)
Users see: Only public videos when searching in Hebrew
```

---

### Background Services (Don't filter by isPublic)

#### 6. Home Feed - Recommendation Service
```
File: lib/core/services/recommendation_service.dart:34-65
Query: allVideosC
         [+ language filter if selected]
         [+ category filter if selected]
         [+ random field for randomization]
Users see: ALL videos (public and private)
```

#### 7. Firestore Service - Load All Videos by Language
```
File: lib/core/services/firestoreservice.dart:84-100
Query: allVideosC
         [+ language filter]
         .orderBy('uploadTime', desc)
Users see: ALL videos in language (no public filter)
```

#### 8. Firestore Service - Load Videos by Channel ID
```
File: lib/core/services/firestoreservice.dart:102-119
Query: allVideosC.where('channelID', '==', channelID)
           .orderBy('uploadTime', desc)
Users see: ALL videos from channel (no public filter)
```

#### 9. Firestore Service - Get Single Video by ID
```
File: lib/core/services/firestoreservice.dart:133-162
Query: allVideosC.where('id', '==', videoId)
           .limit(1)
Users see: Video regardless of isPublic value
```

#### 10. Firestore Service - Filter by Language
```
File: lib/core/services/firestoreservice.dart:84-100
Query: if language == 'ALL':
         allVideosC.orderBy('uploadTime', desc)
       else:
         allVideosC.where('language', '==', language)
           .orderBy('uploadTime', desc)
Users see: ALL videos in language
```

---

### Admin Screens (Inverse filter: isPublic = false)

#### 11. Review Unpublished Videos
```
File: lib/screens/channel_owner/review_videos_list_admin_screen.dart:84
Query: allVideosC.where('isPublic', false)
           .orderBy('uploadTime', desc)
Admins see: Only UNPUBLISHED videos
```

---

### Search & Indexing

#### 12. Algolia Indexing Script
```
File: lib/scripts/reindex_algolia.dart:28
Query: where('isPublic', true)
Algolia indexes: Only public videos
```

#### 13. Algolia Main Search
```
File: lib/core/viewmodels/searchviewmodel.dart
Query: algolia.instance.index('videos').query(searchQuery)
Search sees: Videos indexed in Algolia (public ones)
```

---

## The Core Problem

| Screen | Filter | Sees Private? |
|--------|--------|--------------|
| Explore | `isPublic=true` | NO |
| Channel Page | `isPublic=true` | NO |
| Category | `isPublic=true` | NO |
| Search (Hebrew) | `isPublic=true` | NO |
| Home Feed | None | YES |
| Admin Panel | `isPublic=false` | Only private |

**Result**: Videos appear and disappear based on `isPublic` value

---

## Video Model Defaults (INCONSISTENT)

```dart
class Video {
  // Default value in field declaration
  bool isPublic = true;
  
  // Constructor - defaults to false when creating new
  this.isPublic = false,
  
  // fromJson - defaults to true from Firestore
  isPublic = map['isPublic'] != null ? map['isPublic'] : true;
  
  // copyWith - uses existing value
  isPublic: isPublic ?? this.isPublic,
}
```

**Issue**: Three different default values in different contexts!

---

## Quick Diagnostic

### To find why a video is "missing":

1. **Check isPublic value in Firestore**
   - Go to video document
   - Look for `isPublic` field
   - If `false`, it will be hidden from most screens

2. **Test where video appears**
   - Explore page? (filters by isPublic=true)
   - Channel page? (filters by isPublic=true)
   - Home feed? (no filter)
   - Admin panel? (shows if isPublic=false)

3. **Update isPublic value**
   - Set to `true` for public screens
   - Set to `false` for admin review

---

## Fix Checklist

To make filtering consistent across app:

- [ ] Decide: Should `isPublic` hide videos from users?
- [ ] If YES: Add filter to recommendation_service.dart
- [ ] If NO: Remove filters from explore_screen.dart, channelpagemodel.dart, etc.
- [ ] Fix Video model default values
- [ ] Add documentation to Video.isPublic field
- [ ] Test all screens show/hide videos consistently
- [ ] Update Algolia to match Firestore filtering

---

## File Locations (Quick Links)

```
lib/screens/explore/explore_screen.dart:64-75
lib/core/viewmodels/channelpagemodel.dart:37-40
lib/screens/explore/single_category_all_videos_screen.dart:40
lib/core/viewmodels/searchviewmodel.dart:543-547
lib/core/services/recommendation_service.dart:34-65
lib/core/services/firestoreservice.dart:84-100,102-119,133-162
lib/screens/channel_owner/review_videos_list_admin_screen.dart:83-85
lib/core/model/video.dart:5-45,162
lib/scripts/reindex_algolia.dart:28
```

---

## Testing Videos

Create test videos with:
- Video A: `isPublic = true` (should appear everywhere)
- Video B: `isPublic = false` (should appear only in admin panel)
- Video C: `isPublic = null` (defaults to `true` in fromJson)

Check where each appears:
1. Explore page
2. Channel page
3. Category view
4. Search results
5. Home feed
6. Admin panel

You'll see the inconsistency immediately!
