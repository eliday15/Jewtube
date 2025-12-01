# Algolia Search Implementation Analysis - JewTube Flutter App

## Executive Summary

The JewTube Flutter application implements a comprehensive Algolia search system with support for:
- Full-text video search with typo tolerance and plural handling
- Multi-facet filtering (category, language, duration, upload time)
- Search suggestions/autocomplete
- Search analytics and personalization
- Hebrew language search with fallback to Firestore
- Pagination support with infinite scroll
- Click and conversion tracking for AI-powered re-ranking

---

## 1. Algolia Configuration & Credentials

### Application Credentials
```dart
// File: lib/utils/appdata.dart
static final Algolia algolia = Algolia.init(
  applicationId: '8VY198OYNW',
  apiKey: '2bbb583c6beca229053f5f9a5f287864',
);
```

### Insights API Configuration
```dart
// File: lib/core/services/algolia_insights_service.dart
static const String APP_ID = '8VY198OYNW';
static const String API_KEY = '2bbb583c6beca229053f5f9a5f287864';
static const String INSIGHTS_API_URL = 'https://insights.algolia.io/1/events';
```

---

## 2. Algolia Indices

### Primary Indices Used

#### 2.1 `all_videos` Index
- **Purpose**: Main search index for all public videos
- **Document Structure**: Video objects with searchable and filterable fields
- **Key Fields**:
  - `id`: Unique video identifier
  - `videoTitle`: Full-text searchable video title
  - `channelID`: Channel identifier
  - `channelName`: Channel name (searchable)
  - `category`: Video category (facetable)
  - `language`: Video language (facetable)
  - `videoduration`: Duration in milliseconds (numeric)
  - `uploadTime`: Upload timestamp (searchable)
  - `uploadTimestamp`: Upload time in seconds (numeric, for filtering)
  - `videoURL`: Video streaming URL
  - `audioURL`: Audio-only content URL
  - `thumbNail`: Thumbnail URL
  - `isPublic`: Boolean indicating public videos
  - `channelImage`: Channel avatar URL
  - `views`: View count
  - `isMp4`: Video format indicator
  - `customThumb`: Custom thumbnail field

**Firestore Collection**: `all_videos` (backend mirrors Algolia data)

#### 2.2 `videos_query_suggestions` Index
- **Purpose**: Autocomplete suggestions for search queries
- **Document Structure**: Query suggestion objects
- **Key Fields**:
  - `query`: The search suggestion text
  - `popularity`: Numeric indicator of suggestion popularity

**Usage**: Real-time autocomplete as user types in search field

---

## 3. Search Implementation Architecture

### 3.1 SearchViewModel Flow

**File**: `lib/core/viewmodels/searchviewmodel.dart`

```
User Input (SearchPage)
    ↓
SearchViewModel.searchVideosInAlgolia() or autoSuggestAlgolia()
    ↓
Algolia Query Builder (with filters, pagination, AI features)
    ↓
Algolia Query Execution (with timeout)
    ↓
Batch Video Fetching from Firebase
    ↓
Video Model Creation (Video.fromAlgoliaMap or Video.fromFirebase)
    ↓
State Update (notifyListeners())
    ↓
UI Render (SearchPage displays results)
```

### 3.2 Key Components

#### SearchViewModel State Management
- Uses Provider pattern for state management
- Manages search results, pagination, filters, and loading states
- Supports both autocomplete and search result view modes

#### Key State Variables
```dart
List<Video>? searchResultList = null;          // Search results
List<AutocompleteModel> autosuggestionList = []; // Suggestions
SearchMode searchMode = SearchMode.AUTOCOMPLETE; // Current mode
Map<String, List<String>> activeFilters = {};    // Active filters
bool isHebrewSearch = false;                      // Hebrew text detection
bool isLoading = false;                           // Loading indicator
int currentPage = 0;                              // Pagination page
bool hasMore = true;                              // More results available
String? lastSearchQuery;                          // Last query for filters
String? lastQueryID;                              // Unique query ID for tracking
```

---

## 4. Search Query Implementation

### 4.1 Video Search Method: `searchVideosInAlgolia()`

**Location**: `lib/core/viewmodels/searchviewmodel.dart` (lines 130-529)

#### Query Building with AI Features
```dart
AlgoliaQuery query = algolia.instance
    .index('all_videos')
    .query(searchQuery)
    .setHitsPerPage(totalHitsPerPage)           // 10 hits per page
    .setPage(currentPage)
    .setTypoTolerance(true)                     // Fix spelling mistakes
    .setIgnorePlurals(true)                     // Handle singular/plural
    .setRemoveStopWords(['the', 'a', 'an', 'of', 'in']) // Ignore common words
    .setAnalyticsTags(['search', 'mobile', 'user_$userId']) // Analytics
    .setAttributesToRetrieve(['*'])             // Get all attributes
    .setAttributesToHighlight(['videoTitle', 'channelName']) // Highlight matches
    .setHighlightPreTag('<mark>')
    .setHighlightPostTag('</mark>');

// Add user personalization if logged in
if (userId != 'anonymous') {
  query = query.setUserToken(userId);
}
```

#### Hebrew Language Detection and Fallback
```dart
// Detects Hebrew script (U+0590-U+05FF range)
final isHebrew = _containsHebrew(searchQuery);

if (isHebrew && searchQuery.isNotEmpty) {
  // Use Firestore search for Hebrew content
  await _searchHebrewInFirestore(searchQuery);
  return;
}

// Regular Algolia search for English/romanized text
```

#### Contextual Rules (Jewish Calendar-Based)
```dart
// Time-based context
- Friday afternoon → 'friday_afternoon' (Shabbat preparation)
- Saturday → 'shabbat_day'
- Morning prayers → 'morning_prayers'
- Evening prayers → 'evening_prayers'
- Holiday seasons → 'pesach_season', 'high_holidays', 'chanukah_season'

// These can be used for custom ranking in Algolia dashboard
```

### 4.2 Autocomplete Method: `autoSuggestAlgolia()`

**Location**: `lib/core/viewmodels/searchviewmodel.dart` (lines 632-649)

```dart
Future<void> autoSuggestAlgolia(String searchQuery) async {
  searchMode = SearchMode.AUTOCOMPLETE;
  if (searchQuery.isNotEmpty) {
    Algolia algolia = AppData.algolia;
    AlgoliaQuery query = algolia.instance
        .index('videos_query_suggestions')  // Separate suggestions index
        .query(searchQuery);

    AlgoliaQuerySnapshot snap = await query.getObjects();
    
    autosuggestionList = snap.hits
        .map((snapshot) => AutocompleteModel.fromMap(snapshot.data))
        .toList();
    notifyListeners();
  }
}
```

---

## 5. Advanced Filtering System

### 5.1 Supported Filter Types

**File**: `lib/widgets/search_filters_widget.dart`

#### Category Filters
- Loaded dynamically from Firebase `categories` collection
- Multiple categories can be selected (OR logic)
- Default categories: Daily Dose, Torah Classes, Movies, Music

#### Duration Filters
- `short`: < 5 minutes (< 300,000 ms)
- `medium`: 5-20 minutes (300,000 - 1,200,000 ms)
- `long`: 20-60 minutes (1,200,000 - 3,600,000 ms)
- `very_long`: > 60 minutes (> 3,600,000 ms)
- **Note**: Duration stored in milliseconds in Algolia
- Single selection only (replaces previous)

#### Language Filters
- English, Hebrew, Spanish
- Multiple languages supported (OR logic)
- Field name: `language`

#### Upload Time Filters
- `today`: Since today 00:00
- `week`: Last 7 days
- `month`: Last 30 days
- `year`: Last 365 days
- **Field**: Uses `uploadTimestamp` (seconds since epoch)
- Single selection only

### 5.2 Filter Application Flow

```dart
void applyFilters(Map<String, List<String>> filters) {
  activeFilters = filters;
  final queryToRun = lastSearchQuery ?? '';
  searchVideosInAlgolia(queryToRun, isInitialHit: true);
}
```

#### Filter Query Construction
```dart
List<dynamic> facetFilters = ['isPublic:true']; // Base filter

// Category filters (OR'd together if multiple)
if (activeFilters.containsKey('category')) {
  final categoryFilters = activeFilters['category']!
      .map((cat) => 'category:$cat')
      .toList();
  if (categoryFilters.length == 1) {
    facetFilters.add(categoryFilters.first);
  } else {
    facetFilters.add(categoryFilters); // List = OR logic
  }
}

// Language filters (OR'd together if multiple)
if (activeFilters.containsKey('language')) {
  final langFilters = activeFilters['language']!
      .map((lang) => 'language:$lang')
      .toList();
  // Similar OR logic
}

// Numeric filters for duration/upload time
if (activeFilters.containsKey('duration')) {
  switch (durationFilter) {
    case 'short':
      query = query.setNumericFilter('videoduration < 300000');
      break;
    case 'medium':
      query = query.setNumericFilter('videoduration >= 300000');
      query = query.setNumericFilter('videoduration < 1200000');
      break;
    // ... other cases
  }
}
```

### 5.3 Filter Management

```dart
// Apply filters
searchViewModel.applyFilters({
  'category': ['Torah Classes', 'Daily Dose'],
  'language': ['Hebrew', 'English'],
  'duration': ['long'],
  'uploadTime': ['week']
});

// Clear all filters
searchViewModel.clearFilters();
```

---

## 6. Search Results Processing

### 6.1 Batch Video Fetching

Results are fetched from Algolia, then enhanced with Firebase data:

```dart
// Process videos in batches of 5
const batchSize = 5;

for (int i = 0; i < snap.hits.length; i += batchSize) {
  List<Video?> batchResults = await Future.wait(
    batch.map((snapshot) async {
      try {
        final videoId = snapshot.data['id'];
        final video = await database.getVideo(videoId);
        if (video == null) {
          // Fallback: create from Algolia data
          return Video.fromAlgoliaMap(snapshot.data);
        }
        return video;
      } catch (e) {
        // Error: fallback to Algolia data
        return Video.fromAlgoliaMap(snapshot.data);
      }
    }).toList(),
  ).timeout(const Duration(seconds: 5));
}
```

### 6.2 Video Model Creation from Algolia

**File**: `lib/core/model/video.dart` (line 228)

```dart
Video.fromAlgoliaMap(map)
  : id = map['id'],
    channelID = map['channelID'],
    channelName = map['channelName'],
    channelImage = map['channelImage'],
    videoTitle = map['videoTitle'],
    videoURL = map['videoURL'],
    audioURL = map['audioURL'],
    category = map['category'],
    language = map['language'],
    videoduration = map['videoduration']?.toDouble(),
    isMp4 = map['isMp4'] ?? true,
    thumbNail = map['customThumb'] ?? map['thumbNail'];
```

---

## 7. Pagination Implementation

### 7.1 Pagination State

```dart
int currentPage = 0;
bool hasMore = true;
final int totalHitsPerPage = 10;

void increamentCurrentPage() {
  currentPage = currentPage + 1;
}

void resetPagination() {
  currentPage = 0;
  hasMore = true;
}
```

### 7.2 Pagination Flow

```
Initial Search (isInitialHit = true)
  → Reset pagination (page = 0)
  → Fetch first 10 results
  
Load More (isInitialHit = false)
  → Increment page number
  → Fetch next 10 results
  → Append to searchResultList
```

---

## 8. Search Analytics & Insights

### 8.1 Algolia Insights Service

**File**: `lib/core/services/algolia_insights_service.dart`

#### Event Types Tracked

1. **Click Events** - When user selects a search result
```dart
static Future<void> trackSearchClick({
  required String indexName,
  required String objectID,
  required int position,
  required String queryID,
})
```

2. **Conversion Events** - When user watches a video
```dart
static Future<void> trackVideoWatch({
  required String indexName,
  required String objectID,
  String? queryID,
})
```

3. **View Events** - When search results are displayed
```dart
static Future<void> trackSearchView({
  required String indexName,
  required List<String> objectIDs,
  required String queryID,
})
```

4. **Filter Events** - When user applies a filter
```dart
static Future<void> trackFilterClick({
  required String indexName,
  required String filterType,
  required String filterValue,
})
```

#### User Token Management
```dart
// For authenticated users
return 'user_${user.uid}';

// For anonymous users
return 'anon_${timestamp}'; // Persisted in SharedPreferences
```

#### Analytics Request Format
```dart
POST https://insights.algolia.io/1/events

Headers:
  X-Algolia-Application-Id: 8VY198OYNW
  X-Algolia-API-Key: 2bbb583c6beca229053f5f9a5f287864
  Content-Type: application/json

Body:
{
  "events": [
    {
      "eventType": "click|conversion|view",
      "eventName": "Search Result Clicked|Video Watched|...",
      "index": "all_videos",
      "objectIDs": ["video_id_1", ...],
      "positions": [0, 1, 2, ...],
      "queryID": "unique_query_id",
      "userToken": "user_xxx or anon_xxx",
      "timestamp": 1699123456789
    }
  ]
}
```

---

## 9. Custom Algolia Package

### 9.1 Package Location and Structure

**Path**: `../algolia/` (custom local package)

**Main Files**:
- `lib/algolia.dart` - Library entry point
- `lib/src/query.dart` - Query builder (~118KB, comprehensive)
- `lib/src/index_reference.dart` - Index operations
- `lib/src/query_snapshot.dart` - Query results
- `lib/src/synonyms_reference.dart` - Synonym handling

### 9.2 Query Builder Capabilities

The custom Algolia package supports:

```dart
// Text search and typo tolerance
setTypoTolerance(bool) - Auto-fix spelling mistakes
setIgnorePlurals(bool) - Handle singular/plural forms
setRemoveStopWords(List<String>) - Ignore common words

// Filtering
facetFilter(String|List) - Apply faceted filters
setNumericFilter(String) - Numeric range filters
setOptionalWords(List<String>) - Optional search terms

// Highlighting
setAttributesToHighlight(List<String>) - Fields to highlight
setHighlightPreTag(String) - Opening highlight tag
setHighlightPostTag(String) - Closing highlight tag

// Pagination
setHitsPerPage(int) - Results per page
setPage(int) - Page number

// Analytics
setAnalyticsTags(List<String>) - Track search tags
setUserToken(String) - Associate with user
```

### 9.3 Custom Synonyms for Hebrew/Jewish Content

**File**: `lib/core/services/algolia_service.dart`

The app includes Jewish term synonyms configuration:

```dart
// Shabbat synonyms: shabbat, shabbos, sabbath, שבת, shabbes
// Torah synonyms: torah, תורה, chumash, five books, pentateuch, תורת משה
// Prayer synonyms: tefillah, prayer, תפילה, davening, praying, tefilah
// Chanukah synonyms: chanukah, hanukkah, chanuka, חנוכה, hanukah, festival of lights
// Pesach synonyms: pesach, passover, פסח, pesah, chag hamatzot
// Rosh Hashanah synonyms: rosh hashanah, rosh hashana, ראש השנה, new year, yom teruah
// Yom Kippur synonyms: yom kippur, יום כיפור, day of atonement, yom hakippurim
// Sukkot synonyms: sukkot, sukkos, סוכות, feast of tabernacles, chag hasukkot
// Talmud synonyms: talmud, תלמוד, gemara, גמרא, shas, ש״ס
// Halacha synonyms: halacha, halachah, הלכה, jewish law, din, דין
// Rabbi synonyms: rabbi, rav, רב, רבי, rebbe, רבה
// Synagogue synonyms: synagogue, shul, בית כנסת, beit knesset, temple, בית מדרש
// Kosher synonyms: kosher, כשר, kasher, kashrut, כשרות
// Mitzvah synonyms: mitzvah, מצווה, mitzvot, מצוות, commandment, good deed
// Shema synonyms: shema, שמע, sh'ma, shema yisrael, שמע ישראל
```

**Note**: These must be configured in the Algolia Dashboard, not via code.

---

## 10. Search Page UI Implementation

### 10.1 SearchPage Widget

**File**: `lib/screens/searchpage/searchpage.dart`

#### Key Features
- Real-time autocomplete suggestions
- Search filters panel
- Infinite scroll pagination
- Easy refresh pull-to-refresh
- Search history management
- Dark/light theme support

#### Autocomplete Flow
```
User types in TextField
  ↓
onChanged callback
  ↓
SearchViewModel.autoSuggestAlgolia(value)
  ↓
Query 'videos_query_suggestions' index
  ↓
Display AutocompleteModel suggestions
  ↓
User taps suggestion
  ↓
Execute full search (SearchViewModel.searchVideosInAlgolia)
```

#### Search Result Display
```
Search Results (ListView with infinite scroll)
  ↓
VideoItemWidget (per video)
  ↓
On tap: Track search click
  ↓
Navigate to VideoPlayerPage
  ↓
Track video watch conversion
```

---

## 11. Search History Service

### 11.1 Local Search History

**File**: `lib/core/services/search_history_service.dart`

- Stores recent searches in SharedPreferences
- Includes result count for each search
- Allows quick re-search
- Persists across app sessions

### 11.2 History Usage
```dart
SearchHistoryService(context, listen: false)
    .addSearch(query, resultCount: searchViewModel.searchResultList?.length ?? 0);
```

---

## 12. Hebrew Language Support

### 12.1 Hebrew Search Strategy

**Location**: `lib/core/viewmodels/searchviewmodel.dart` (lines 531-625)

For queries containing Hebrew characters (U+0590-U+05FF):

```dart
bool _containsHebrew(String text) {
  final hebrewRegex = RegExp(r'[\u0590-\u05FF]');
  return hebrewRegex.hasMatch(text);
}
```

#### Firestore Fallback Search
1. Fetch recently uploaded public videos (top 1000)
2. Normalize search query (trim, lowercase, split into words)
3. Search by:
   - Exact phrase match in title or channel name
   - All words present (AND logic)
   - Any word present for single-word queries (OR logic)
4. Sort by relevance:
   - Exact title match first
   - Title contains term second
   - Upload time (newest first)
5. Limit results to top 50

---

## 13. Data Synchronization: Algolia ↔ Firestore ↔ Firebase

### 13.1 Data Flow Architecture

```
Backend (Laravel Panel)
  ↓
Firebase Firestore (all_videos collection)
  ↓
Algolia Indices (all_videos, videos_query_suggestions)
  ↓
Flutter App Search
  ↓
Firestore (for video details)
  ↓
Display to User
```

### 13.2 Backend Video Indexing

**Laravel Model**: `JewTubePanel/app/Models/Video.php`

```php
protected $collection = 'all_videos';
protected $fillable = [
  'videoTitle', 'videoURL', 'audioURL', 'thumbNail',
  'channelID', 'channelName', 'channelImage',
  'category', 'language', 'videoduration',
  'views', 'uploadTime', 'isPublic', 'isMp4', 'random',
  'uploadTimestamp' // Added for timestamp filtering
];
```

### 13.3 Reindexing Strategy

Custom Algolia library provides batch operations:
- `batch()` - Bulk indexing
- `deleteObject()` - Remove from index
- `saveObject()` - Update single record

**Testing Scripts** (root directory):
- `test_algolia_filters.dart` - Filter validation
- `test_duration_unit.dart` - Duration filter testing
- `test_upload_time.dart` - Time filter testing
- `verify_reindex.dart` - Index verification

---

## 14. Performance Optimizations

### 14.1 Batch Processing
- Results fetched in batches of 5 from Firebase
- Prevents timeout on large result sets
- Fallback to Algolia data on failure

### 14.2 Timeout Handling
```dart
// Query timeout: 10 seconds
const Duration(seconds: 10)

// Batch fetch timeout: 5 seconds
const Duration(seconds: 5)
```

### 14.3 Memory Optimization
- Pagination limits results to 10 per page
- Batch processing for video fetching
- Graceful fallback to Algolia data

### 14.4 Caching Strategy
- Search results cached in state
- Pagination state maintained across scrolls
- Filter state preserved for user context

---

## 15. Debugging & Testing

### 15.1 Debug Output

The implementation includes extensive debugging:

```dart
debugPrint('=============== SEARCH DEBUG ===============');
debugPrint("Searching for: '$searchQuery'");
debugPrint("Active filters: $activeFilters");
debugPrint("Contains Hebrew: $isHebrew");
debugPrint("Current page: $currentPage");
debugPrint("Final query parameters: ${query.parameters}");
debugPrint("✅ Algolia query completed successfully");
debugPrint("❌ Algolia error: $error");
```

### 15.2 Testing Query Generation

Run test files to verify:
- Filter combinations
- Duration filter values (milliseconds)
- Time-based filters
- Multi-facet filtering

```bash
# Example test file
dart test_algolia_filters.dart
```

---

## 16. Integration Points

### 16.1 Dependency Injection

**File**: `lib/utils/locator.dart`

```dart
// Setup search service
getIt.registerSingleton<SearchViewModel>(
  SearchViewModel(),
);
```

### 16.2 Provider Integration

```dart
ChangeNotifierProvider(
  create: (_) => SearchViewModel(),
)
```

### 16.3 Route Integration

Search accessible via:
- Bottom navigation (search tab)
- Algolia QuerySuggestion tapping
- Direct SearchPage navigation

---

## 17. Known Limitations & Notes

1. **Algolia Configuration**:
   - Synonyms must be configured via Algolia Dashboard
   - Context rules not yet fully implemented
   - Personalization requires Algolia dashboard setup

2. **Hebrew Search**:
   - Falls back to Firestore for Hebrew queries
   - Limited to 1000 most recent videos
   - No pagination support
   - Slower than Algolia search

3. **Filter Constraints**:
   - Duration filters: timestamps must be in milliseconds
   - Upload time filters: requires uploadTimestamp field (seconds)
   - Category filters must exist in Firestore categories collection

4. **Data Consistency**:
   - Algolia index must be kept in sync with Firestore
   - No real-time sync implemented
   - Manual reindexing required after bulk updates

5. **API Key Security**:
   - Search-only API key exposed in client code (secure)
   - But can only query, not modify data
   - No sensitive operations available to client

---

## 18. Implementation Checklist for Feature Parity

To implement Algolia search in the Laravel Admin Panel with same capabilities:

### Backend Setup
- [ ] Setup Algolia account and get credentials
- [ ] Create `all_videos` index with proper settings
- [ ] Create `videos_query_suggestions` index
- [ ] Configure faceted attributes: category, language, isPublic
- [ ] Configure numeric attributes: videoduration, uploadTimestamp
- [ ] Configure searchable attributes: videoTitle, channelName
- [ ] Add Hebrew synonyms configuration
- [ ] Setup ranking rules (custom ranking by popularity/views)

### Laravel Integration
- [ ] Install Algolia SDK: `composer require algolia/algoliasearch-client-php`
- [ ] Configure Algolia credentials in `.env`
- [ ] Create Algolia sync service in `app/Services/`
- [ ] Add search endpoint in `routes/api.php`
- [ ] Create search validation request
- [ ] Implement batch indexing command
- [ ] Add web search interface/page

### Frontend Integration
- [ ] Create search component (similar to SearchPage)
- [ ] Implement filter widget
- [ ] Add autocomplete input
- [ ] Setup pagination
- [ ] Add analytics tracking (optional)

### Testing
- [ ] Test filter combinations
- [ ] Verify pagination
- [ ] Test autocomplete
- [ ] Check Hebrew language handling
- [ ] Validate analytics events

---

## 19. References & Resources

### Official Documentation
- Algolia REST API: https://www.algolia.com/doc/rest-api/
- Algolia Query Parameters: https://www.algolia.com/doc/api-reference/api-parameters/
- Algolia Insights API: https://www.algolia.com/doc/rest-api/insights/

### Custom Package
- **Location**: `/Users/ech/Documents/Programacion/Jewtube/algolia/`
- **Main Query Builder**: `lib/src/query.dart` (~118KB)
- **Supports**: Facet filters, numeric filters, typo tolerance, highlighting, pagination

### Test Files
- `test_algolia_filters.dart` - Basic filter testing
- `test_duration_unit.dart` - Duration filter validation  
- `test_upload_time.dart` - Time-based filter testing
- `verify_reindex.dart` - Index verification
- `test_upload_final.dart` - Comprehensive testing

---

## 20. Quick Reference: Common Tasks

### Search with Filters
```dart
searchViewModel.applyFilters({
  'category': ['Torah Classes'],
  'language': ['Hebrew'],
  'duration': ['long'],
  'uploadTime': ['week']
});
```

### Clear All Filters
```dart
searchViewModel.clearFilters();
```

### Track Search Click
```dart
AlgoliaService.trackSearchClick(
  query: "torah",
  objectID: "video_id_123",
  position: 0,
);
```

### Track Video Watch
```dart
AlgoliaService.trackVideoWatch(
  objectID: "video_id_123",
  source: "search",
);
```

### Hebrew Query Detection
```dart
final isHebrew = _containsHebrew(userQuery);
if (isHebrew) {
  // Firestore search will be used automatically
}
```

---

**Document Last Updated**: November 4, 2025  
**Analyzed by**: Claude Code Analysis System  
**Scope**: JewTube Flutter App - Algolia Search Implementation
