# Video Query Migration - Quick Reference

## All Files Needing Migration (Sorted by Priority)

### MUST MIGRATE - Priority 1 (User-Facing Impact)

| # | File | Query Type | Helper Method | Lines | Notes |
|---|------|-----------|----------------|-------|-------|
| 1 | explore_screen.dart | Popular/Recent | buildByTypeQuery() | 64-75 | MAIN LANDING SCREEN |
| 2 | single_category_all_videos_screen.dart | Category | buildCategoryQuery() | 40-54 | Complex conditional |
| 3 | categoryviewmodel.dart | Category | buildCategoryQuery() | 36-47 | With pagination |
| 4 | channelpagemodel.dart | Channel | buildChannelQuery() | 37-44 | With language filter |

### SHOULD MIGRATE - Priority 2 (Core Features)

| # | File | Query Type | Helper Method | Lines | Notes |
|---|------|-----------|----------------|-------|-------|
| 5 | channel_owner_view_model.dart | Channel | buildBaseQuery() | 400-413 | Shows all videos (no public filter) |
| 6 | my_channel_screen.dart | Channel | buildChannelQuery() | 352-356 | Shows all videos (no public filter) |
| 7 | recommendation_service.dart | Category/Base | buildCategoryQuery() | 34-65 | KEEP random logic separate |
| 8 | loadVideosByChannelID() | Channel | buildChannelQuery() | 102-114 | Service method |

### CAN MIGRATE - Priority 3 (Utilities)

| # | File | Query Type | Helper Method | Lines | Notes |
|---|------|-----------|----------------|-------|-------|
| 9 | filterVideosByLanguage() | Language | buildBaseQuery() | 88-94 | Utility method |
| 10 | searchviewmodel.dart (Hebrew) | Base+Language | buildBaseQuery() | 543-547 | Fallback search |

### DO NOT MIGRATE - Skip These

| # | File | Reason |
|---|------|--------|
| - | review_videos_list_admin_screen.dart | Admin-only (isPublic: false) |
| - | carousel_slider_view_model.dart | Manages ads, not videos |
| - | reindex_algolia.dart | One-time setup script |
| - | *_review_*_view_model.dart | Admin/moderation queries |
| - | recent_watch_history_screen.dart | User watch history, not video queries |

---

## Migration Command Template

For each file, follow this pattern:

### Step 1: Import Helper
```dart
import 'package:jewtubefirestore/core/services/video_query_helper.dart';
```

### Step 2: Replace Query Building
```dart
// BEFORE
Query query = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('category', isEqualTo: category)
    .orderBy('uploadTime', descending: true);

// AFTER
Query query = VideoQueryHelper.buildCategoryQuery(
  category: category,
  includePublicFilter: true,
  orderBy: 'uploadTime',
  descending: true,
);
```

### Step 3: Test
- [ ] Videos load
- [ ] Filters work
- [ ] Sorting correct
- [ ] Pagination works (if applicable)
- [ ] No performance issues

---

## Helper Methods Quick Lookup

### buildBaseQuery()
**Use When**: Simple queries with optional filters
**Parameters**:
- `includePublicFilter`: bool = false
- `includeLanguageFilter`: bool = false
- `orderBy`: String? = null
- `descending`: bool = true
- `customLanguages`: List<String>? = null

### buildCategoryQuery()
**Use When**: Filtering by category
**Parameters**:
- `category`: String (required)
- `includePublicFilter`: bool = false
- `includeLanguageFilter`: bool = false
- `orderBy`: String = 'uploadTime'
- `descending`: bool = true

### buildChannelQuery()
**Use When**: Filtering by channel (only public videos)
**Parameters**:
- `channelId`: String (required)
- `includePublicFilter`: bool = false
- `orderBy`: String = 'uploadTime'
- `descending`: bool = true

### buildByTypeQuery()
**Use When**: Popular or Recent videos
**Parameters**:
- `videosType`: String (required: 'recent' or 'popular')
- `includePublicFilter`: bool = false
- `includeLanguageFilter`: bool = false

### addLanguageFilter()
**Use When**: Adding language filter to existing query
**Parameters**:
- `baseQuery`: Query (required)
- `customLanguages`: List<String>? = null

---

## Special Cases

### Case 1: Channel Owner View (No Public Filter)
**Problem**: Channel owners need to see all videos (public + private)

**Solution Option A**: Use conditional
```dart
Query query = widget.isOwner 
  ? FirebasePath.allVideosC.where('channelID', isEqualTo: channelId)
  : VideoQueryHelper.buildChannelQuery(channelId: channelId);
```

**Solution Option B**: Extend helper
```dart
Query query = VideoQueryHelper.buildChannelQuery(
  channelId: channelId,
  includePublicFilter: false,  // If helper supports this param
);
```

### Case 2: Random Ordering (Recommendation Service)
**Problem**: Custom random field used for diversity

**Solution**: Keep separate
```dart
// Keep existing random logic
if (orderByDate) {
  baseQuery = baseQuery.orderBy('uploadTime', descending: true);
} else {
  baseQuery = baseQuery.where('random', isGreaterThan: randomStart);
}
```

### Case 3: Multiple Language Filters
**Problem**: Languages limited to 10 for Firestore

**Solution**: VideoQueryHelper handles this internally (in `getUserLanguages()`)

---

## Checklist - File by File

### explore_screen.dart
- [ ] Import VideoQueryHelper
- [ ] Replace popularVideosBaseQuery
- [ ] Replace recentVideosBaseQuery
- [ ] Remove _buildQueryForLanguages() helper if not used elsewhere
- [ ] Test Popular/Recent sections load
- [ ] Verify language filtering still works

### single_category_all_videos_screen.dart
- [ ] Import VideoQueryHelper
- [ ] Handle conditional: if category selected → buildCategoryQuery()
- [ ] Handle conditional: if no category → buildByTypeQuery()
- [ ] Test category videos load
- [ ] Test popular/recent toggle works
- [ ] Test language filtering

### channelpagemodel.dart
- [ ] Import VideoQueryHelper
- [ ] Replace baseQuery with buildChannelQuery()
- [ ] Test channel videos load
- [ ] Verify pagination works
- [ ] Check language filtering applies

### categoryviewmodel.dart
- [ ] Import VideoQueryHelper
- [ ] Extract query to variable
- [ ] Apply buildCategoryQuery()
- [ ] Keep pagination logic (.limit(), .startAfterDocument())
- [ ] Test lazy loading

### channel_owner_view_model.dart
- [ ] Import VideoQueryHelper
- [ ] Note: Query shows all videos (public + private)
- [ ] Keep manual query OR use buildBaseQuery without public filter
- [ ] Test pagination
- [ ] Verify owner sees both published and draft videos

### my_channel_screen.dart
- [ ] Import VideoQueryHelper
- [ ] Note: Query shows all videos (public + private)
- [ ] Either keep as-is OR migrate carefully
- [ ] Test query results

### recommendation_service.dart
- [ ] Import VideoQueryHelper
- [ ] Replace baseQuery building with helper
- [ ] KEEP random ordering logic unchanged
- [ ] Test recommendations show randomized results

### firestoreservice.dart (loadVideosByChannelID)
- [ ] Import VideoQueryHelper
- [ ] Replace with buildChannelQuery()
- [ ] Check for other callers
- [ ] Test service method

### firestoreservice.dart (filterVideosByLanguage)
- [ ] Import VideoQueryHelper
- [ ] Use buildBaseQuery() with language param
- [ ] Test method (may be unused)

### searchviewmodel.dart (Hebrew fallback)
- [ ] Import VideoQueryHelper
- [ ] Use buildBaseQuery() with custom language list
- [ ] Test fallback works

---

## Post-Migration

1. **Remove Duplicate Code**
   - Delete old query building helpers like `_buildQueryForLanguages()`
   - Check for other duplicate patterns

2. **Update Documentation**
   - Comment which VideoQueryHelper method is used
   - Note any special handling

3. **Performance Check**
   - Profile before/after
   - Ensure no regressions

4. **Update Tests**
   - Add tests for query helper usage
   - Verify filters still work

---

## Files to Delete After Migration

Once all migrations complete, consider removing:
- `explore_screen.dart`: `_buildQueryForLanguages()` helper function
- Any other duplicate query-building helpers

---

## Quick Stats

- **Total files to migrate**: 8 primary + 2 utilities = 10 files
- **Estimated time per file**: 15-30 minutes (test included)
- **Total estimated time**: 2.5-5 hours for all files
- **Testing time**: 1-2 hours per phase
- **Total project time**: 2-3 weeks (including thorough testing)

---

## Success Criteria

Migration is successful when:
1. All queries use VideoQueryHelper
2. All screens load videos correctly
3. All filters (language, category, channel) work as before
4. All sorting (by views, uploadTime, random) works as before
5. All pagination works
6. No performance regression
7. No duplicate query-building code remains
8. Code is cleaner and more maintainable
