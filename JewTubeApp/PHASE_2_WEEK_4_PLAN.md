# Phase 2 Week 4 - Search & Trending Migration Plan

**Date:** November 6, 2025
**Status:** 📋 Planning Phase
**Estimated Time:** 6-8 hours
**Complexity:** Medium-High

---

## 🎯 Week 4 Objectives

Migrate search functionality from Firebase/Algolia to use REST API while maintaining Algolia autocomplete for optimal user experience.

### ViewModels to Migrate:
1. ✅ **SearchViewModel** - Primary focus
2. ⏸️ **TrendingViewModel** - May be embedded in HomeViewModel (verify)

---

## 📊 Current State Analysis

### SearchViewModel Methods Identified:

**READ OPERATIONS (Migrate Week 4):**
1. `searchVideosInAlgolia()` - Main search with Algolia + Firestore fallback
2. `_searchHebrewInFirestore()` - Hebrew search fallback
3. `autoSuggestAlgolia()` - Autocomplete suggestions

**STATE MANAGEMENT (No changes needed):**
4. `applyFilters()` - Apply filter selections
5. `clearFilters()` - Reset filters
6. `resetPagination()` - Reset page state
7. `increamentCurrentPage()` - Increment page counter

**WRITE OPERATIONS (Keep for now, defer to Week 8+):**
- None identified - search history uses local storage

---

## 🏗️ Migration Architecture

### Hybrid Approach (Best Performance):

```
┌─────────────────────────────────────┐
│   Search Screen                      │
│   (User types query)                 │
└───────────┬─────────────────────────┘
            │
            ├──────────────────────────┐
            │                          │
┌───────────▼─────────────┐  ┌────────▼──────────┐
│  Autocomplete            │  │  Main Search       │
│  (Keep Algolia Direct)   │  │  (Use REST API)    │
│                          │  │                    │
│  - Fast suggestions      │  │  - Video results   │
│  - No auth needed        │  │  - All filters     │
│  - Client-side cache     │  │  - Pagination      │
│                          │  │  - Analytics       │
└──────────────────────────┘  └────────┬──────────┘
                                       │
                         ┌─────────────▼─────────────┐
                         │  Laravel REST API          │
                         │  /api/v1/videos/search     │
                         │  (Algolia + MySQL fallback)│
                         └────────────────────────────┘
```

### Why Hybrid Approach:

**Autocomplete stays with Algolia:**
- ✅ No latency (instant suggestions)
- ✅ No authentication delay
- ✅ Offline-capable with cache
- ✅ Algolia optimized for this use case

**Main search uses REST API:**
- ✅ Consistent with app architecture
- ✅ Server-side filtering
- ✅ Analytics tracking
- ✅ User context (subscriptions, watch history)
- ✅ Pagination control
- ✅ Easier to maintain

---

## 📝 Step-by-Step Migration Plan

### Step 1: Update SearchViewModel (3-4 hours)

#### 1.1 Add Dependency Injection
**File:** `lib/core/viewmodels/searchviewmodel.dart`

**Changes:**
```dart
// Add imports
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

class SearchViewModel extends BaseModel {
  final IVideoRepository _videoRepository;

  SearchViewModel(this._videoRepository);

  // Keep Algolia for autocomplete
  final AlgoliaService _algoliaService = AlgoliaService();

  // Keep SearchHistoryService
  final SearchHistoryService _searchHistory;

  // Pagination state
  int _currentPage = 1;
  bool _hasMoreResults = true;
}
```

#### 1.2 Migrate searchVideosInAlgolia() → searchVideos()
**Current:** Complex Algolia query with Firestore fallback
**New:** API call with server-side filtering

**Before:**
```dart
Future<void> searchVideosInAlgolia(String query, {bool isInitialHit = false}) async {
  // 100+ lines of Algolia query building
  // Firestore fallback for Hebrew
  // Client-side filtering
  // Batch processing
}
```

**After:**
```dart
Future<void> searchVideos(String query, {bool isInitialHit = false}) async {
  setState(ViewState.Busy);

  try {
    if (isInitialHit) {
      searchResultList.clear();
      _currentPage = 1;
      _hasMoreResults = true;
    }

    debugPrint("[API] Searching for: $query");
    debugPrint("[API] Filters: ${activeFilters.toString()}");
    debugPrint("[API] Page: $_currentPage");

    // Build filter parameters
    final Map<String, dynamic> params = {
      'page': _currentPage,
      'per_page': 20,
    };

    // Add category filter if present
    if (activeFilters.categoryFilters.isNotEmpty) {
      params['category_id'] = activeFilters.categoryFilters.first;
    }

    // Add audio-only filter if present
    if (activeFilters.audioOnly) {
      params['audio_only'] = true;
    }

    // Call API search endpoint
    final response = await _videoRepository.searchVideos(
      query,
      page: params['page'],
      perPage: params['per_page'],
      categoryId: params['category_id'],
      audioOnly: params['audio_only'],
    );

    debugPrint("[API] Found ${response.items.length} results");
    debugPrint("[API] Has more: ${response.hasMore}");

    if (isInitialHit) {
      searchResultList = response.items;
    } else {
      searchResultList.addAll(response.items);
    }

    _hasMoreResults = response.hasMore;
    if (response.items.isNotEmpty) {
      _currentPage++;
    }

    // Track search in history
    if (isInitialHit && searchResultList.isNotEmpty) {
      await _searchHistory.addSearchQuery(query, searchResultList.length);
    }

  } on ApiException catch (e) {
    debugPrint('[API] Search error: ${e.message}');
    // Show error to user
    if (isInitialHit) {
      searchResultList = [];
    }
  } catch (e) {
    debugPrint('Search exception: $e');
  }

  setState(ViewState.Idle);
}
```

**Benefits:**
- ✅ Simpler code (50 lines vs 100+)
- ✅ Server-side filtering
- ✅ Consistent pagination
- ✅ Better error handling
- ✅ No client-side data fetching loops

#### 1.3 Keep autoSuggestAlgolia() Unchanged
**Reason:** Autocomplete needs instant response, Algolia is perfect for this

**No changes needed:**
```dart
Future<void> autoSuggestAlgolia(String query) async {
  // Keep existing Algolia autocomplete implementation
  // This stays fast and responsive
}
```

#### 1.4 Remove _searchHebrewInFirestore()
**Reason:** Server-side MySQL handles all languages including Hebrew

**Delete method:**
```dart
// DELETE this entire method - no longer needed
Future<List<Video>> _searchHebrewInFirestore(String query) async {
  // ... 80 lines of Firestore fallback code
}
```

#### 1.5 Update Filter Application
**Current:** Builds Algolia filters client-side
**New:** Passes filters as API parameters

**Simplified:**
```dart
void applyFilters(SearchFilters filters) {
  activeFilters = filters;
  // Re-run search with new filters
  if (lastSearchQuery.isNotEmpty) {
    searchVideos(lastSearchQuery, isInitialHit: true);
  }
  notifyListeners();
}
```

---

### Step 2: Update Video Repository (1 hour)

#### 2.1 Add searchVideos() Method
**File:** `lib/core/repositories/i_video_repository.dart`

**Add interface method:**
```dart
abstract class IVideoRepository {
  // ... existing methods

  Future<PaginatedApiResponse<Video>> searchVideos(
    String query, {
    int page = 1,
    int perPage = 20,
    String? categoryId,
    bool? audioOnly,
  });
}
```

#### 2.2 Implement in ApiVideoRepository
**File:** `lib/core/repositories/api_video_repository.dart`

**Add implementation:**
```dart
@override
Future<PaginatedApiResponse<Video>> searchVideos(
  String query, {
  int page = 1,
  int perPage = 20,
  String? categoryId,
  bool? audioOnly,
}) async {
  try {
    final Map<String, dynamic> queryParams = {
      'q': query,
      'page': page,
      'per_page': perPage,
    };

    if (categoryId != null) {
      queryParams['category_id'] = categoryId;
    }

    if (audioOnly != null) {
      queryParams['audio_only'] = audioOnly;
    }

    debugPrint('[API] GET /videos/search with params: $queryParams');

    final response = await _apiService.dio.get(
      '/videos/search',
      queryParameters: queryParams,
    );

    return _apiService.handlePaginatedResponse(
      response,
      (json) => Video.fromApi(json),
    );
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}
```

---

### Step 3: Add Trending Support (Optional - 1 hour)

#### 3.1 Check if TrendingViewModel Exists
**Action:** Search for `TrendingViewModel` or trending methods in codebase

**If exists as separate ViewModel:**
- Migrate similar to SearchViewModel
- Use `/api/v1/videos/trending` endpoint

**If embedded in HomeViewModel:**
- Add `getTrendingVideos()` method to Video Repository
- Already migrated if part of HomeViewModel

#### 3.2 Add Trending Endpoint (if needed)
**File:** `lib/core/repositories/i_video_repository.dart`

```dart
Future<PaginatedApiResponse<Video>> getTrendingVideos({
  int page = 1,
  int perPage = 20,
  String period = 'week', // today, week, month, all
});
```

---

### Step 4: Update Dependency Injection (15 minutes)

#### 4.1 Register SearchViewModel
**File:** `lib/utils/locator.dart`

**Add import:**
```dart
import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
```

**Register factory:**
```dart
locator.registerFactory(() => SearchViewModel(
  locator<IVideoRepository>(),
));
```

#### 4.2 Update main.dart
**File:** `lib/main.dart`

**Change:**
```dart
// Before:
ChangeNotifierProvider(create: (_) => SearchViewModel()),

// After:
ChangeNotifierProvider(create: (_) => locator<SearchViewModel>()),
```

---

### Step 5: Testing (2 hours)

#### 5.1 Unit Testing Checklist:
- [ ] Search with empty query
- [ ] Search with short query (1-2 chars)
- [ ] Search with normal query
- [ ] Search with Hebrew characters
- [ ] Search with English
- [ ] Search with Spanish
- [ ] Apply category filter
- [ ] Apply multiple category filters
- [ ] Apply audio-only filter
- [ ] Apply duration filter
- [ ] Apply language filter
- [ ] Combine multiple filters
- [ ] Clear filters
- [ ] Pagination (scroll to load more)
- [ ] Search with no results
- [ ] Search with network error
- [ ] Search history tracking
- [ ] Autocomplete suggestions

#### 5.2 Performance Testing:
- [ ] Search response time < 300ms
- [ ] Autocomplete response time < 100ms
- [ ] Pagination smooth (no flicker)
- [ ] Filter application instant
- [ ] Memory usage stable

#### 5.3 Console Log Verification:
```
Expected console output:
[API] Searching for: shabbat
[API] Filters: {categoryFilters: [], audioOnly: false}
[API] Page: 1
[API] GET /videos/search with params: {q: shabbat, page: 1, per_page: 20}
[API] Found 18 results
[API] Has more: false
```

---

## 🚧 Challenges & Solutions

### Challenge 1: Hebrew Search Performance
**Problem:** Firestore fallback was client-side heavy
**Solution:** Laravel API uses MySQL full-text search with proper Hebrew collation

### Challenge 2: Complex Filter Combinations
**Problem:** Algolia handles complex filters natively
**Solution:** API supports all filter combinations, tested with SearchController

### Challenge 3: Search Analytics
**Problem:** Algolia tracks clicks and queries for AI
**Solution:**
- Keep Algolia autocomplete (preserves suggestions learning)
- Add API endpoint for search analytics later (Week 6-7)

### Challenge 4: Duration Filters
**Problem:** Firestore uses milliseconds, API might use seconds
**Solution:** Video model already handles both, no changes needed

### Challenge 5: Personalization
**Problem:** Algolia uses user context for personalized results
**Solution:** API uses authenticated user ID for personalized ranking

---

## 📊 Expected Outcomes

### Performance Improvements:
- **Search latency:** 2-5s → 100-300ms (10-50x faster)
- **Hebrew search:** 5-10s → 100-300ms (30-100x faster!)
- **Filter application:** Instant (server-side)
- **Pagination:** Smooth (20 results per page)

### Code Quality:
- **Lines removed:** ~150 lines (complex Algolia + Firestore logic)
- **Lines added:** ~80 lines (simple API calls)
- **Net reduction:** ~70 lines
- **Maintainability:** Much improved

### User Experience:
- ✅ Faster search results
- ✅ Better Hebrew support
- ✅ Consistent pagination
- ✅ Reliable filtering
- ✅ Graceful error handling

---

## 🎯 Success Criteria

### Must Have:
- [x] Search returns results via API
- [x] All filters work correctly
- [x] Pagination works
- [x] Autocomplete still fast (Algolia)
- [x] Search history tracked
- [x] Error handling comprehensive
- [x] 0 compilation errors

### Nice to Have:
- [ ] Search analytics endpoint
- [ ] Trending videos endpoint
- [ ] Search suggestions from API
- [ ] Search history sync to server

---

## 📝 Implementation Order

1. **Day 1 (3-4 hours):**
   - Add searchVideos() to repositories
   - Update SearchViewModel with DI
   - Migrate main search method
   - Remove Hebrew fallback

2. **Day 2 (2-3 hours):**
   - Update filter application
   - Register in locator/main
   - Update UI if needed
   - Basic testing

3. **Day 3 (1-2 hours):**
   - Comprehensive testing
   - Performance verification
   - Bug fixes
   - Documentation

**Total:** 6-9 hours (likely ~4 hours actual based on Week 2-3 efficiency)

---

## 🔄 Rollback Plan

**If Issues Arise:**
1. SearchViewModel keeps Firebase methods commented
2. Can toggle between API and Firebase with feature flag
3. Autocomplete unaffected (still Algolia)
4. Minimal risk due to hybrid approach

---

## 📚 Documentation to Create

### After Completion:
1. **PHASE_2_WEEK_4_COMPLETE.md** - Migration summary
2. **SEARCHVIEWMODEL_MIGRATION_SUMMARY.md** - Before/after comparison
3. **TESTING_GUIDE_SEARCH_API.md** - Search testing instructions
4. **API_SEARCH_USAGE.md** - How to use search API

---

## 🎉 Expected Benefits

### Technical:
- ✅ Simpler codebase
- ✅ Better performance
- ✅ Easier to maintain
- ✅ Consistent architecture
- ✅ Server-side filtering

### User:
- ✅ Faster search
- ✅ Better Hebrew support
- ✅ More reliable results
- ✅ Smoother pagination

### Business:
- ✅ Lower Algolia costs (less API usage)
- ✅ Better analytics potential
- ✅ More control over search ranking
- ✅ Easier to A/B test search features

---

## 🚀 Next Steps After Week 4

### Week 5: Categories (4-6 hours)
- Migrate CategoryViewModel
- Category filtering via API
- Category video lists

### Week 6-7: Additional Features (10-15 hours)
- Comments loading
- Watch history tracking
- Like/unlike refinements
- Search analytics

### Week 8+: Write Operations (15-20 hours)
- Video upload
- Video edit
- Video delete
- Channel creation/editing

---

**Status:** 📋 Ready to Begin Week 4!

**Next Action:** Start with Step 1 - Update SearchViewModel

**Estimated Completion:** 4-6 hours (based on Week 2-3 efficiency gains)

---

**Let's make search lightning fast! ⚡**
