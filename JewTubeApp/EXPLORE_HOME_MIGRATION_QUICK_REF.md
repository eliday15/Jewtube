# Explore & Home Screen Migration - Quick Reference

## 🎯 Migration Priority

### ✅ Priority 1: MIGRATE NOW
1. **Explore Screen** (`explore_screen.dart`) - Popular & Recent queries
2. **Single Category Screen** (`single_category_all_videos_screen.dart`) - Category & Type queries

### ⏸️ Priority 3: LOW (Optional)
3. **Home ViewModel** (`homeviewmodel.dart`) - No direct queries (uses RecommendationService)

---

## 📋 Quick Migration Guide

### Explore Screen Migration

**File**: `lib/screens/explore/explore_screen.dart`

#### Step 1: Add Import
```dart
import 'package:jewtubefiestore/core/services/video_query_helper.dart';
```

#### Step 2: Replace Popular Query
**BEFORE** (Lines 64-66, 74):
```dart
Query popularVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('views', descending: true);
final popularVideosQuery = _buildQueryForLanguages(popularVideosBaseQuery, selectedLanguages);
```

**AFTER**:
```dart
final popularVideosQuery = VideoQueryHelper.buildByTypeQuery(
  videosType: 'popular',
  includePublicFilter: true,
  includeLanguageFilter: true,
);
```

#### Step 3: Replace Recent Query
**BEFORE** (Lines 69-71, 75):
```dart
Query recentVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy('uploadTime', descending: true);
final recentVideosQuery = _buildQueryForLanguages(recentVideosBaseQuery, selectedLanguages);
```

**AFTER**:
```dart
final recentVideosQuery = VideoQueryHelper.buildByTypeQuery(
  videosType: 'recent',
  includePublicFilter: true,
  includeLanguageFilter: true,
);
```

#### Step 4: Remove Helper Function
**DELETE** (Lines 53-58):
```dart
Query _buildQueryForLanguages(Query baseQuery, List<String> languages) {
  if (languages.isEmpty || (languages.length == 1 && languages.contains('All'))) {
    return baseQuery;
  }
  return baseQuery.where('language', whereIn: languages);
}
```

---

### Single Category Screen Migration

**File**: `lib/screens/explore/single_category_all_videos_screen.dart`

#### Step 1: Add Import
```dart
import 'package:jewtubefiestore/core/services/video_query_helper.dart';
```

#### Step 2: Replace Query Building
**BEFORE** (Lines 39-54):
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

**AFTER**:
```dart
Query query;

if (widget.isCategorySelected && widget.categoryName != null) {
  // Category view
  final String sortField = widget.videosType == 'popular' ? 'views' : 'uploadTime';

  query = VideoQueryHelper.buildCategoryQuery(
    category: widget.categoryName!,
    includePublicFilter: true,
    includeLanguageFilter: true,
    orderBy: sortField,
    descending: true,
  );
} else {
  // Popular/Recent view
  query = VideoQueryHelper.buildByTypeQuery(
    videosType: widget.videosType ?? 'recent',
    includePublicFilter: true,
    includeLanguageFilter: true,
  );
}
```

---

## 🧪 Testing Checklist

### Explore Screen Tests
- [ ] Categories section loads
- [ ] Popular videos sorted by views (highest first)
- [ ] Recent videos sorted by uploadTime (newest first)
- [ ] Language filter applies to popular
- [ ] Language filter applies to recent
- [ ] "View All Popular" navigation works
- [ ] "View All Recent" navigation works

### Single Category Screen Tests
- [ ] Category filter from Explore works
- [ ] Popular sorting (views) works
- [ ] Recent sorting (uploadTime) works
- [ ] Language filter works in category view
- [ ] Language filter works in popular view
- [ ] Language filter works in recent view
- [ ] Pagination works correctly
- [ ] "All" language shows all videos
- [ ] Navigation from Explore popular works
- [ ] Navigation from Explore recent works

---

## 📊 Expected Results

### Code Metrics
| Metric | Before | After | Change |
|--------|--------|-------|--------|
| Total Lines | 31 | 25 | -19% ✅ |
| Helper Functions | 1 | 0 | Removed ✅ |
| Duplicate Logic | 2 | 0 | Eliminated ✅ |

### Query Behavior
| Feature | Before | After | Status |
|---------|--------|-------|--------|
| Popular videos | ✅ Works | ✅ Works | No change |
| Recent videos | ✅ Works | ✅ Works | No change |
| Language filter | ✅ Works | ✅ Works (enforces 10 limit) | Improved |
| Category filter | ✅ Works | ✅ Works | No change |

---

## ⚠️ Known Issues & Solutions

### Issue 1: Language List Limit
**Problem**: Old code doesn't limit language list to 10 items
**Solution**: VideoQueryHelper enforces 10-item limit (Firestore requirement)
**Impact**: Low - Most users have <10 languages selected

### Issue 2: Firestore Indexes
**Problem**: May need composite indexes
**Solution**: Verify these indexes exist:
- `isPublic + language + uploadTime`
- `isPublic + language + views`
- `isPublic + category + language + uploadTime`
- `isPublic + category + language + views`

---

## 🔍 Debugging Guide

### Popular Videos Not Loading
```dart
// Check query in Firebase console:
VideoQueryHelper.buildByTypeQuery(
  videosType: 'popular',
  includePublicFilter: true,
  includeLanguageFilter: true,
);
```

**Expected Query**:
```
allVideos
  .where('isPublic', '==', true)
  .where('language', 'in', [...selectedLanguages...])
  .orderBy('views', 'desc')
```

### Recent Videos Not Loading
```dart
VideoQueryHelper.buildByTypeQuery(
  videosType: 'recent',
  includePublicFilter: true,
  includeLanguageFilter: true,
);
```

**Expected Query**:
```
allVideos
  .where('isPublic', '==', true)
  .where('language', 'in', [...selectedLanguages...])
  .orderBy('uploadTime', 'desc')
```

### Category View Not Filtering
```dart
VideoQueryHelper.buildCategoryQuery(
  category: 'Torah',
  includePublicFilter: true,
  includeLanguageFilter: true,
  orderBy: 'uploadTime',
);
```

**Expected Query**:
```
allVideos
  .where('isPublic', '==', true)
  .where('category', '==', 'Torah')
  .where('language', 'in', [...selectedLanguages...])
  .orderBy('uploadTime', 'desc')
```

---

## 📈 Performance Impact

### Before Migration
- ❌ Duplicate query building logic
- ❌ Inconsistent language filtering
- ❌ No centralized optimization

### After Migration
- ✅ Single source of truth
- ✅ Consistent language limit (10 items)
- ✅ Easier to optimize globally
- ✅ Better maintainability

---

## 🚀 Rollout Plan

### Phase 1: Explore Screen (Day 1)
1. Create feature branch
2. Apply migration
3. Test locally
4. Deploy to staging
5. Verify all sections work

### Phase 2: Single Category Screen (Day 2)
1. Apply migration
2. Test all navigation patterns
3. Deploy to staging
4. Verify sorting and filtering

### Phase 3: Production (Day 3)
1. Monitor error logs
2. Check analytics for query performance
3. Verify user language filters work
4. Full production rollout

---

## 🆘 Rollback Plan

If issues arise:

### Step 1: Identify Issue
```bash
# Check Firebase console for query errors
# Check app logs for exceptions
# Review user reports
```

### Step 2: Quick Fix
```bash
# Revert commits
git revert <commit-hash>

# Or temporarily disable language filter
VideoQueryHelper.buildByTypeQuery(
  videosType: 'popular',
  includePublicFilter: true,
  includeLanguageFilter: false, // ← Disable if causing issues
);
```

### Step 3: Full Rollback
```bash
# Revert to previous working version
git checkout <previous-commit>

# Rebuild and deploy
flutter build apk
# Deploy to production
```

---

## 📞 Support & Resources

### Documentation
- **Full Analysis**: `EXPLORE_HOME_QUERY_ANALYSIS.md`
- **VideoQueryHelper Guide**: `VIDEO_QUERY_HELPER_GUIDE.md`
- **Implementation**: `lib/core/services/video_query_helper.dart`

### Key Files
- **Explore Screen**: `lib/screens/explore/explore_screen.dart`
- **Single Category**: `lib/screens/explore/single_category_all_videos_screen.dart`
- **Home ViewModel**: `lib/core/viewmodels/homeviewmodel.dart`

---

**Last Updated**: 2025-10-27
**Version**: 1.0
**Status**: Ready for Implementation ✅
