# SearchViewModel Analysis - Flutter App

## Overview
The SearchViewModel is a comprehensive search implementation using Algolia for primary search, with Firestore fallback for Hebrew content. This analysis categorizes all methods for the Week 4 migration planning.

**File Location**: `lib/core/viewmodels/searchviewmodel.dart`

---

## Method Classification

### 🟢 READ OPERATIONS (Week 4 Migration)

#### 1. `searchVideosInAlgolia(String searchQuery, {bool isInitialHit = false})`
**Type**: Read operation  
**Lines**: 130-529  
**Migration Priority**: HIGH - Core search functionality

**What it does**:
- Searches videos using Algolia's `all_videos` index
- Supports empty queries when filters are applied
- Handles Hebrew text detection and routes to Firestore fallback
- Implements pagination with `currentPage` and `hasMore` flags
- Applies complex filters: category, language, duration, upload time
- Uses batch processing (5 videos at a time) to avoid timeouts
- Falls back to Algolia data if Firestore fetch fails
- Tracks search analytics via `AlgoliaService.trackSearchQuery()`

**Dependencies**:
- Algolia SDK for search queries
- `FirestoreService.getVideo()` - fetches full video data from Firestore
- `AlgoliaService.trackSearchQuery()` - analytics tracking
- `_containsHebrew()` - Hebrew detection
- `_searchHebrewInFirestore()` - Hebrew search fallback

**Filter Support**:
```dart
// Category filters (OR logic for multiple)
'category:Torah', 'category:Halacha'

// Language filters (OR logic for multiple)
'language:English', 'language:Hebrew'

// Duration filters (numeric, in milliseconds)
'videoduration < 300000' // Short (<5 min)
'videoduration >= 300000 AND < 1200000' // Medium (5-20 min)
'videoduration >= 1200000 AND < 3600000' // Long (20-60 min)
'videoduration >= 3600000' // Very long (>60 min)

// Upload time filters (numeric, in seconds)
'uploadTimestamp > [timestamp]' // Today, Week, Month, Year

// Base filter (always applied)
'isPublic:true'
```

**AI Features Enabled**:
- Typo tolerance (auto-corrects spelling)
- Plurals handling (singular/plural forms)
- Stop words removal (the, a, an, of, in)
- Analytics tags for insights
- User personalization (when logged in)
- Contextual rules (Shabbat, holidays, time-based)
- Attribute highlighting (videoTitle, channelName)

**Pagination**:
- Uses `currentPage` (starts at 0)
- `totalHitsPerPage` = 10 videos per page
- `hasMore` flag to control infinite scroll

---

#### 2. `_searchHebrewInFirestore(String searchQuery)`
**Type**: Read operation  
**Lines**: 538-625  
**Migration Priority**: HIGH - Hebrew content support

**What it does**:
- Fallback search for Hebrew queries (Algolia doesn't handle RTL well)
- Fetches up to 1000 recent public videos from Firestore
- Performs client-side search with multiple matching strategies:
  - Exact phrase match
  - All words present (AND search)
  - Any word present (OR search for single-word queries)
- Searches in: videoTitle, channelName, category
- Sorts results by relevance and upload time
- Limits to top 50 results

**Dependencies**:
- `FirebasePath.allVideosC` - Firestore collection reference
- `Video.fromSnapshot()` - model conversion

**Search Algorithm**:
1. Normalize query (lowercase, trim spaces)
2. Split into words
3. Check exact phrase match first (highest priority)
4. Check all words present (medium priority)
5. Check any word present (lowest priority)
6. Sort: exact title → contains in title → newest first

---

#### 3. `autoSuggestAlgolia(String searchQuery)`
**Type**: Read operation  
**Lines**: 632-649  
**Migration Priority**: MEDIUM - Search suggestions

**What it does**:
- Queries Algolia's `videos_query_suggestions` index
- Returns autocomplete suggestions as user types
- Converts results to `AutocompleteModel` list
- Only runs for non-empty queries

**Dependencies**:
- Algolia SDK
- `AutocompleteModel.fromMap()` - model conversion

**Data Structure**:
```dart
class AutocompleteModel {
  String query;
  int popularity;
}
```

---

### 🟡 STATE MANAGEMENT (No Database Operations)

#### 4. `applyFilters(Map<String, List<String>> filters)`
**Type**: State management  
**Lines**: 100-110  
**Migration Impact**: None (UI state only)

**What it does**:
- Updates `activeFilters` state variable
- Re-runs last search with new filters
- Uses empty string if no search query exists

---

#### 5. `clearFilters()`
**Type**: State management  
**Lines**: 113-128  
**Migration Impact**: None (UI state only)

**What it does**:
- Clears all active filters
- Re-runs last search without filters
- Resets to AUTOCOMPLETE mode if no search query

---

#### 6. `resetPagination()`
**Type**: State management  
**Lines**: 90-95  
**Migration Impact**: None (in-memory only)

**What it does**:
- Resets `currentPage` to 0
- Sets `hasMore` to true
- Resets `isHebrewSearch` flag

---

#### 7. `increamentCurrentPage()`
**Type**: State management  
**Lines**: 628-630  
**Migration Impact**: None (in-memory only)

**What it does**:
- Increments `currentPage` by 1
- Used for pagination

---

### 🔵 HELPER METHODS

#### 8. `_containsHebrew(String text)`
**Type**: Helper method  
**Lines**: 532-535  
**Migration Impact**: None (pure function)

**What it does**:
- Uses regex to detect Hebrew characters (Unicode range \u0590-\u05FF)
- Returns boolean

---

## State Variables

```dart
// Search results
List<Video>? searchResultList = null;
List<AutocompleteModel> autosuggestionList = [];

// Search mode (AUTOCOMPLETE vs SEARCHRESULTVIEW)
SearchMode searchMode = SearchMode.AUTOCOMPLETE;

// Hebrew search flag
bool isHebrewSearch = false;

// Loading state
bool isLoading = false;

// Filter state
Map<String, List<String>> activeFilters = {};

// Last search tracking (for filter re-runs and analytics)
String? lastSearchQuery;
String? lastQueryID; // Unique ID for analytics

// Pagination
int currentPage = 0;
bool hasMore = true;
final int totalHitsPerPage = 10;

// UI controller
EasyRefreshController easyRefreshController = EasyRefreshController();

// Algolia instance
Algolia algolia = AppData.algolia;
```

---

## External Service Dependencies

### 1. AlgoliaService (lib/core/services/algolia_service.dart)
**Methods used**:
- `trackSearchQuery()` - Analytics tracking
- `trackSearchClick()` - Click tracking for AI learning
- `getContextualRules()` - Jewish calendar/time context
- `isShabbatTime()` - Shabbat detection

**Features**:
- Jewish synonyms (shabbat/shabbos, torah/תורה, etc.)
- Contextual rules (Friday afternoon, Shabbat day, holidays)
- Search analytics
- Click tracking for AI personalization

---

### 2. AlgoliaInsightsService (lib/core/services/algolia_insights_service.dart)
**Used by AlgoliaService for**:
- Tracking search clicks (position, queryID)
- Tracking video watch conversions
- Tracking search result views
- Tracking filter applications

**API Integration**:
- Sends events to Algolia Insights API
- Uses HTTP POST to `https://insights.algolia.io/1/events`
- Persistent user tokens (logged in or anonymous)

---

### 3. FirestoreService (lib/core/services/firestoreservice.dart)
**Methods used**:
- `getVideo(String videoId)` - Fetches single video by ID

**Implementation**:
```dart
Future<Video?> getVideo(String videoId) async {
  final ref = FirebasePath.allVideosC;
  var snapshot = await ref
      .where('id', isEqualTo: videoId)
      .orderBy('uploadTime', descending: true)
      .limit(1)
      .get()
      .timeout(const Duration(seconds: 5));
  
  return snapshot.docs.isNotEmpty 
      ? Video.fromSnapshot(snapshot.docs.first) 
      : null;
}
```

---

### 4. SearchHistoryService (lib/core/services/search_history_service.dart)
**Not directly used in ViewModel**, but used in SearchPage UI

**Features**:
- Stores search history in SharedPreferences
- Tracks result count per search
- Provides suggestions based on history
- Max 20 recent searches
- Can clear individual or all history

---

## UI Integration (SearchPage)

**File**: `lib/screens/searchpage/searchpage.dart`

**Key Features**:
1. **Search TextField**: 
   - Calls `autoSuggestAlgolia()` on text change
   - Calls `searchVideosInAlgolia()` on submit
   - Adds to search history after search completes

2. **Filter Button**:
   - Shows/hides `SearchFiltersWidget`
   - Icon highlights when filters are active
   - Calls `applyFilters()` or `clearFilters()`

3. **Results Display**:
   - AUTOCOMPLETE mode: Shows suggestions or search history
   - SEARCHRESULTVIEW mode: Shows video results with infinite scroll
   - Empty state: "No Results Found"
   - Loading state: Spinner with "Searching..." text

4. **Click Tracking**:
   - Tracks every video click with position and queryID
   - Sends to `AlgoliaService.trackSearchClick()`

---

## Algolia Index Structure

### Primary Index: `all_videos`
**Attributes**:
- `id` - Video ID
- `videoTitle` - Title (searchable, highlighted)
- `channelName` - Channel name (searchable, highlighted)
- `category` - Category (faceted filter)
- `language` - Language (faceted filter)
- `videoduration` - Duration in milliseconds (numeric filter)
- `uploadTimestamp` - Upload time in seconds (numeric filter)
- `isPublic` - Boolean (faceted filter, always true in searches)
- `uploadTime` - DateTime (for sorting)

### Suggestions Index: `videos_query_suggestions`
**Attributes**:
- `query` - Search query string
- `popularity` - Popularity score (for ranking)

---

## Migration Strategy for Week 4

### Phase 1: Backend Preparation
1. **Create Laravel Algolia Search Endpoint**
   ```php
   POST /api/search
   - Query: string
   - Page: int
   - Filters: array (category, language, duration, uploadTime)
   - Returns: paginated video results
   ```

2. **Create Autocomplete Endpoint**
   ```php
   GET /api/search/suggestions?q={query}
   - Returns: list of search suggestions
   ```

3. **Hebrew Search Endpoint**
   ```php
   POST /api/search/hebrew
   - Query: string
   - Returns: Hebrew search results from MySQL
   ```

### Phase 2: Flutter Migration
1. **Create SearchApiService**
   - Replace Algolia SDK calls with HTTP requests
   - Maintain same method signatures
   - Handle timeouts and errors

2. **Update SearchViewModel**
   - Inject `SearchApiService` instead of Algolia SDK
   - Keep pagination logic identical
   - Keep filter structure identical
   - Keep Hebrew detection and routing

3. **Keep Unchanged**
   - All state management methods
   - Filter application logic
   - Pagination variables
   - Search mode switching
   - UI integration code

### Phase 3: Analytics Migration
1. **Create Analytics Endpoint**
   ```php
   POST /api/analytics/search-click
   - Query, objectID, position, queryID
   ```

2. **Update AlgoliaService**
   - Route analytics to Laravel instead of Algolia Insights
   - Laravel can then forward to Algolia or store locally

---

## Complexity Assessment

### Overall Complexity: **MEDIUM-HIGH**

**Factors**:
1. ✅ **Pros for Migration**:
   - Clear read-only operations
   - No write operations to migrate
   - Well-structured with dependency injection
   - Good error handling already in place
   - Fallback mechanisms exist

2. ⚠️ **Challenges**:
   - Complex filter logic with multiple types
   - Algolia-specific features (typo tolerance, synonyms, contextual rules)
   - Analytics tracking needs new endpoint
   - Hebrew search fallback needs MySQL implementation
   - Batch processing for performance needs to be preserved

3. 🔧 **Migration Work Required**:
   - Create 3-4 new Laravel endpoints
   - Build SearchApiService in Flutter (replace Algolia SDK)
   - Migrate analytics tracking
   - Test filter combinations thoroughly
   - Ensure Hebrew search works with MySQL
   - Preserve pagination behavior

---

## Key Code Snippets

### 1. Main Search Method Structure
```dart
searchVideosInAlgolia(String searchQuery, {bool isInitialHit = false}) async {
  // 1. Set search mode and loading state
  searchMode = SearchMode.SEARCHRESULTVIEW;
  lastSearchQuery = searchQuery;
  
  // 2. Handle pagination
  if (isInitialHit) {
    resetPagination();
    searchResultList = null;
    isLoading = true;
  } else {
    increamentCurrentPage();
  }
  
  // 3. Hebrew detection and routing
  if (_containsHebrew(searchQuery)) {
    await _searchHebrewInFirestore(searchQuery);
    return;
  }
  
  // 4. Build Algolia query with filters
  AlgoliaQuery query = algolia.instance
      .index('all_videos')
      .query(searchQuery)
      .setHitsPerPage(10)
      .setPage(currentPage)
      .facetFilter('isPublic:true');
  
  // 5. Apply user filters (category, language, duration, uploadTime)
  // [Complex filter logic here - see lines 212-320]
  
  // 6. Execute query with timeout
  AlgoliaQuerySnapshot snap = await query.getObjects()
      .timeout(Duration(seconds: 10));
  
  // 7. Batch fetch from Firestore (5 at a time)
  List<Video> validResults = [];
  for (int i = 0; i < snap.hits.length; i += 5) {
    final batch = snap.hits.sublist(i, min(i + 5, snap.hits.length));
    List<Video?> batchResults = await Future.wait(
      batch.map((snapshot) => 
        database.getVideo(snapshot.data['id'])
      )
    ).timeout(Duration(seconds: 5));
    validResults.addAll(batchResults.where((v) => v != null));
  }
  
  // 8. Update state and notify listeners
  searchResultList = validResults;
  isLoading = false;
  notifyListeners();
}
```

### 2. Hebrew Search Algorithm
```dart
Future<void> _searchHebrewInFirestore(String searchQuery) async {
  // Fetch recent videos
  final recentVideosQuery = await FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .orderBy('uploadTime', descending: true)
      .limit(1000)
      .get();
  
  final allVideos = recentVideosQuery.docs
      .map((doc) => Video.fromSnapshot(doc))
      .toList();
  
  // Normalize search
  final searchNormalized = searchQuery.trim().toLowerCase();
  final searchWords = searchNormalized.split(' ');
  
  // Search with multiple strategies
  final searchResults = allVideos.where((video) {
    final title = video.videoTitle.toLowerCase();
    final channel = video.channelName.toLowerCase();
    
    // 1. Exact phrase match
    bool exactMatch = title.contains(searchNormalized) || 
                     channel.contains(searchNormalized);
    
    // 2. All words present (AND)
    bool allWordsMatch = searchWords.every((word) => 
        title.contains(word) || channel.contains(word));
    
    // 3. Any word present (OR, for single words)
    bool anyWordMatch = searchWords.any((word) => 
        title.contains(word) || channel.contains(word));
    
    return exactMatch || allWordsMatch || 
           (searchWords.length == 1 && anyWordMatch);
  }).toList();
  
  // Sort by relevance
  searchResults.sort((a, b) {
    // Exact title match first
    if (a.videoTitle.toLowerCase() == searchNormalized) return -1;
    if (b.videoTitle.toLowerCase() == searchNormalized) return 1;
    
    // Contains in title next
    if (a.videoTitle.toLowerCase().contains(searchNormalized)) return -1;
    if (b.videoTitle.toLowerCase().contains(searchNormalized)) return 1;
    
    // Then by upload time
    return (b.uploadTime ?? DateTime(2000))
        .compareTo(a.uploadTime ?? DateTime(2000));
  });
  
  searchResultList = searchResults.take(50).toList();
}
```

### 3. Filter Application Logic
```dart
// Category filters (OR logic)
if (activeFilters.containsKey('category')) {
  final categoryFilters = activeFilters['category']!
      .map((cat) => 'category:$cat')
      .toList();
  
  if (categoryFilters.length == 1) {
    facetFilters.add(categoryFilters.first); // AND with other filters
  } else {
    facetFilters.add(categoryFilters); // OR within categories
  }
}

// Duration filters (numeric, in milliseconds)
if (activeFilters.containsKey('duration')) {
  final durationFilter = activeFilters['duration']!.first;
  switch(durationFilter) {
    case 'short':
      query = query.setNumericFilter('videoduration < 300000');
      break;
    case 'medium':
      query = query.setNumericFilter('videoduration >= 300000');
      query = query.setNumericFilter('videoduration < 1200000');
      break;
    // ... more cases
  }
}

// Apply all facet filters
for (final filter in facetFilters) {
  query = query.facetFilter(filter);
}
```

---

## Testing Checklist

### Unit Tests Needed:
- [ ] `_containsHebrew()` - various Hebrew/English combinations
- [ ] `applyFilters()` - different filter combinations
- [ ] `clearFilters()` - state reset verification
- [ ] `resetPagination()` - pagination state reset

### Integration Tests Needed:
- [ ] Empty query with filters
- [ ] Hebrew query routing to Firestore
- [ ] English query to Algolia
- [ ] Pagination (load more)
- [ ] Filter combinations (category + language, duration + uploadTime)
- [ ] Timeout handling
- [ ] Batch processing with failures

### E2E Tests Needed:
- [ ] Search flow: type → suggest → search → results
- [ ] Filter flow: search → apply filter → update results
- [ ] Hebrew search flow
- [ ] Infinite scroll (10+ pages)
- [ ] Click tracking analytics
- [ ] Search history integration

---

## Related Files

1. **ViewModel**: `lib/core/viewmodels/searchviewmodel.dart`
2. **UI Screen**: `lib/screens/searchpage/searchpage.dart`
3. **Services**:
   - `lib/core/services/algolia_service.dart`
   - `lib/core/services/algolia_insights_service.dart`
   - `lib/core/services/search_history_service.dart`
   - `lib/core/services/firestoreservice.dart`
4. **Models**:
   - `lib/core/model/video.dart`
   - `lib/core/model/search_autocomplete.dart`
5. **Widgets**: `lib/widgets/search_filters_widget.dart`

---

## Recommendations for Week 4 Migration

### High Priority:
1. ✅ Migrate `searchVideosInAlgolia()` - core functionality
2. ✅ Migrate Hebrew search to MySQL full-text search
3. ✅ Preserve filter logic exactly (category, language, duration, uploadTime)
4. ✅ Keep pagination behavior identical

### Medium Priority:
1. 🔶 Migrate `autoSuggestAlgolia()` - user experience
2. 🔶 Setup analytics endpoints
3. 🔶 Implement search history sync

### Low Priority (Can defer):
1. 🔻 Algolia AI features (typo tolerance, synonyms) - can approximate
2. 🔻 Contextual rules - can simplify initially
3. 🔻 Insights API integration - can use local analytics first

### Technical Considerations:
- **Performance**: Current implementation uses batching (5 videos) and timeouts (5-10s). Preserve these.
- **Caching**: Consider caching search results in Laravel Redis for faster subsequent queries
- **Hebrew Support**: MySQL full-text search with Hebrew requires proper collation
- **Analytics**: Can store analytics locally and sync to Algolia periodically
- **Filters**: Test extensively - filter logic is complex with AND/OR combinations

---

## Conclusion

The SearchViewModel is well-structured for migration with clear read-only operations. The main challenges are:
1. Replicating Algolia's filter logic in Laravel
2. Implementing Hebrew search in MySQL
3. Preserving performance with batch processing
4. Migrating analytics to new endpoints

**Estimated Effort**: 2-3 days for backend + 1-2 days for Flutter updates + 1 day for testing

**Risk Level**: Medium (complex filter logic and Hebrew search)

**Migration Path**: Laravel Algolia + MySQL → Flutter HTTP client → Gradual rollout
