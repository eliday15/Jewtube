# VideoQueryHelper - Centralized Video Query Logic

## Overview

The `VideoQueryHelper` class provides centralized, reusable video query building logic while **preserving each screen's existing behavior**. Screens can opt-in to using this helper without breaking their current functionality.

## Location

```
lib/core/services/video_query_helper.dart
```

## Key Features

✅ **Non-Breaking**: Existing screens continue to work as-is
✅ **Opt-In**: Screens can gradually migrate to the helper
✅ **Flexible**: Supports all current filtering patterns
✅ **Consistent**: Ensures uniform behavior across screens
✅ **Maintainable**: Single source of truth for query logic

## Usage Examples

### Example 1: Basic Query (No Filters)

**Old Way:**
```dart
Query query = FirebasePath.allVideosC;
```

**New Way (Optional):**
```dart
import 'package:jewtubefiestore/core/services/video_query_helper.dart';

Query query = VideoQueryHelper.buildBaseQuery();
```

### Example 2: Query with isPublic Filter

**Old Way:**
```dart
Query query = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('uploadTime', descending: true);
```

**New Way (Optional):**
```dart
Query query = VideoQueryHelper.buildBaseQuery(
  includePublicFilter: true,
  orderBy: 'uploadTime',
  descending: true,
);
```

### Example 3: Category Query with Language Filter

**Old Way:**
```dart
Query baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('category', isEqualTo: categoryName);

// Add language filter
final selectedLanguages = SharedPreferencesService.instance.languageFilter;
if (selectedLanguages.isNotEmpty && !selectedLanguages.contains('All')) {
  baseQuery = baseQuery.where('language', whereIn: selectedLanguages);
}

Query query = baseQuery.orderBy('uploadTime', descending: true);
```

**New Way (Optional):**
```dart
Query query = VideoQueryHelper.buildCategoryQuery(
  category: categoryName,
  includePublicFilter: true,
  includeLanguageFilter: true,
  orderBy: 'uploadTime',
  descending: true,
);
```

### Example 4: Channel Videos Query

**Old Way:**
```dart
Query query = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('channelID', isEqualTo: channelId)
    .orderBy('uploadTime', descending: true);
```

**New Way (Optional):**
```dart
Query query = VideoQueryHelper.buildChannelQuery(
  channelId: channelId,
  includePublicFilter: true,
  orderBy: 'uploadTime',
  descending: true,
);
```

### Example 5: Recent/Popular Videos

**Old Way:**
```dart
final sortField = videosType == 'popular' ? 'views' : 'uploadTime';
Query query = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy(sortField, descending: true);
```

**New Way (Optional):**
```dart
Query query = VideoQueryHelper.buildByTypeQuery(
  videosType: videosType, // 'recent' or 'popular'
  includePublicFilter: true,
);
```

### Example 6: Add Language Filter to Existing Query

If you have a partially built query and want to add language filtering:

```dart
Query baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('category', isEqualTo: 'Torah');

// Add language filter
Query finalQuery = VideoQueryHelper.addLanguageFilter(baseQuery);
```

## Migration Strategy

### Phase 1: No Changes Required ✅

- VideoQueryHelper is available but **not used**
- All screens continue working as before
- No risk of breaking existing functionality

### Phase 2: Opt-In Migration (Gradual)

Migrate screens one at a time, testing after each:

1. **Start with simple screens** (fewer filters)
2. **Replace query building code** with helper methods
3. **Test thoroughly** to ensure identical behavior
4. **Keep both approaches** during transition

### Phase 3: Full Adoption (Future)

Once all screens are migrated:
- Remove duplicate query building code
- Update helper if new patterns emerge
- Maintain single source of truth

## Screen-by-Screen Migration Guide

### Screen 1: Explore Screen

**File**: `lib/screens/explore/explore_screen.dart`

**Current Code** (lines 64-75):
```dart
baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('uploadTime', descending: true);

if (!selectedLanguages.contains('All') && selectedLanguages.isNotEmpty) {
  if (selectedLanguages.length > 10) {
    selectedLanguages = selectedLanguages.sublist(0, 10);
  }
  baseQuery = baseQuery.where('language', whereIn: selectedLanguages);
}
```

**Optional New Code**:
```dart
baseQuery = VideoQueryHelper.buildBaseQuery(
  includePublicFilter: true,
  includeLanguageFilter: true,
  orderBy: 'uploadTime',
  descending: true,
);
```

### Screen 2: Single Category Screen

**File**: `lib/screens/explore/single_category_all_videos_screen.dart`

**Current Code** (lines 40-54):
```dart
Query baseQuery = FirebasePath.allVideosC.where('isPublic', isEqualTo: true);

if (widget.isCategorySelected && widget.categoryName != null) {
  baseQuery = baseQuery.where('category', isEqualTo: widget.categoryName);
}

if (selectedLanguages.isNotEmpty && !selectedLanguages.contains('All')) {
  baseQuery = baseQuery.where('language', whereIn: selectedLanguages);
}

final String sortField = widget.videosType == 'popular' ? 'views' : 'uploadTime';
final query = baseQuery.orderBy(sortField, descending: true);
```

**Optional New Code**:
```dart
Query query;

if (widget.isCategorySelected && widget.categoryName != null) {
  query = VideoQueryHelper.buildCategoryQuery(
    category: widget.categoryName!,
    includePublicFilter: true,
    includeLanguageFilter: true,
    orderBy: widget.videosType == 'popular' ? 'views' : 'uploadTime',
    descending: true,
  );
} else {
  query = VideoQueryHelper.buildByTypeQuery(
    videosType: widget.videosType ?? 'recent',
    includePublicFilter: true,
    includeLanguageFilter: true,
  );
}
```

### Screen 3: Channel Page

**File**: `lib/core/viewmodels/channelpagemodel.dart`

**Current Code** (lines 37-40):
```dart
QuerySnapshot _videoSnapshot = await FirebasePath.allVideosC
    .where("isPublic", isEqualTo: true)
    .where('channelID', isEqualTo: channelId)
    .get();
```

**Optional New Code**:
```dart
Query query = VideoQueryHelper.buildChannelQuery(
  channelId: channelId,
  includePublicFilter: true,
  orderBy: 'uploadTime', // Optional: add sorting
  descending: true,
);

QuerySnapshot _videoSnapshot = await query.get();
```

### Screen 4: Hebrew Search

**File**: `lib/core/viewmodels/searchviewmodel.dart`

**Current Code** (lines 543-547):
```dart
QuerySnapshot _videoSnapshot = await FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('language', whereIn: hebrewLanguages)
    .get();
```

**Optional New Code**:
```dart
Query query = VideoQueryHelper.buildBaseQuery(
  includePublicFilter: true,
  includeLanguageFilter: true,
  customLanguages: hebrewLanguages,
);

QuerySnapshot _videoSnapshot = await query.get();
```

## Helper Methods Reference

### buildBaseQuery()

Builds a basic video query with optional filters.

**Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `includePublicFilter` | bool | false | Adds `isPublic == true` filter |
| `includeLanguageFilter` | bool | false | Adds language filter from user prefs |
| `orderBy` | String? | null | Field to sort by |
| `descending` | bool | true | Sort direction |
| `customLanguages` | List<String>? | null | Override language filter |

**Returns**: `Query` object

**Example**:
```dart
Query q = VideoQueryHelper.buildBaseQuery(
  includePublicFilter: true,
  orderBy: 'uploadTime',
);
```

### buildCategoryQuery()

Builds a query for a specific category.

**Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `category` | String | required | Category name |
| `includePublicFilter` | bool | false | Adds `isPublic == true` filter |
| `includeLanguageFilter` | bool | false | Adds language filter |
| `orderBy` | String | 'uploadTime' | Field to sort by |
| `descending` | bool | true | Sort direction |

**Returns**: `Query` object

**Example**:
```dart
Query q = VideoQueryHelper.buildCategoryQuery(
  category: 'Torah',
  includePublicFilter: true,
  includeLanguageFilter: true,
);
```

### buildChannelQuery()

Builds a query for a specific channel's videos.

**Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `channelId` | String | required | Channel ID |
| `includePublicFilter` | bool | false | Adds `isPublic == true` filter |
| `orderBy` | String | 'uploadTime' | Field to sort by |
| `descending` | bool | true | Sort direction |

**Returns**: `Query` object

**Example**:
```dart
Query q = VideoQueryHelper.buildChannelQuery(
  channelId: 'abc123',
  includePublicFilter: true,
);
```

### buildByTypeQuery()

Builds a query for recent or popular videos.

**Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `videosType` | String | required | 'recent' or 'popular' |
| `includePublicFilter` | bool | false | Adds `isPublic == true` filter |
| `includeLanguageFilter` | bool | false | Adds language filter |

**Returns**: `Query` object (sorted by uploadTime or views)

**Example**:
```dart
Query q = VideoQueryHelper.buildByTypeQuery(
  videosType: 'popular',
  includePublicFilter: true,
);
```

### addLanguageFilter()

Adds language filter to an existing query.

**Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `baseQuery` | Query | required | Existing query |
| `customLanguages` | List<String>? | null | Override languages |

**Returns**: `Query` object with language filter applied

**Example**:
```dart
Query base = FirebasePath.allVideosC.where('isPublic', isEqualTo: true);
Query filtered = VideoQueryHelper.addLanguageFilter(base);
```

### Utility Methods

**getUserLanguages()**: Returns user's language preferences
**shouldApplyLanguageFilter()**: Checks if language filter should be applied (not "All")

## Benefits

### 1. Consistency

All screens using the helper will have identical filtering logic.

### 2. Maintainability

One place to update if query logic needs to change.

### 3. Reduced Duplication

Eliminates repeated query building code across 10+ screens.

### 4. Flexibility

Each screen can still customize queries as needed.

### 5. Testability

Centralized logic is easier to unit test.

## Testing Checklist

When migrating a screen to use VideoQueryHelper:

- [ ] Videos load correctly
- [ ] Filters work as before (language, category, etc.)
- [ ] Sorting works correctly
- [ ] Pagination works
- [ ] Real-time updates work
- [ ] No performance degradation
- [ ] Error handling unchanged
- [ ] User preferences respected

## Backwards Compatibility

✅ **100% Backwards Compatible**

- Existing screens continue to work without any changes
- No breaking changes to existing code
- Opt-in migration at your own pace
- Both old and new approaches can coexist

## Future Enhancements

Potential additions to VideoQueryHelper:

1. **Caching**: Cache frequently used queries
2. **Analytics**: Track query performance
3. **Validation**: Validate query parameters
4. **Presets**: Common query configurations
5. **Composite Filters**: Complex multi-condition filters

## Summary

✅ **Created**: `VideoQueryHelper` class with 5 main methods
✅ **Non-Breaking**: All existing screens continue working
✅ **Opt-In**: Screens can migrate gradually
✅ **Flexible**: Supports all current filtering patterns
✅ **Documented**: Complete migration guide provided

The helper is ready to use but **not required**. Migrate screens at your own pace without breaking existing functionality!
