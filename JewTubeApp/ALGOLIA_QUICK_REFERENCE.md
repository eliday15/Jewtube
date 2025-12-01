# Algolia Search Implementation - Quick Reference

## Key Information at a Glance

### Algolia Account Credentials
- **App ID**: `8VY198OYNW`
- **API Key**: `2bbb583c6beca229053f5f9a5f287864`
- **Insights API URL**: `https://insights.algolia.io/1/events`

### Indices
| Index | Purpose | Key Fields |
|-------|---------|-----------|
| `all_videos` | Main video search | videoTitle, channelName, category, language, videoduration, uploadTimestamp |
| `videos_query_suggestions` | Search autocomplete | query, popularity |

---

## Core File Locations

| Purpose | File Path |
|---------|-----------|
| Configuration | `jewtubefiestore-abdullah_work/lib/utils/appdata.dart` |
| Search Logic | `jewtubefiestore-abdullah_work/lib/core/viewmodels/searchviewmodel.dart` |
| Analytics | `jewtubefiestore-abdullah_work/lib/core/services/algolia_insights_service.dart` |
| Search Service | `jewtubefiestore-abdullah_work/lib/core/services/algolia_service.dart` |
| Filters Widget | `jewtubefiestore-abdullah_work/lib/widgets/search_filters_widget.dart` |
| Search Page UI | `jewtubefiestore-abdullah_work/lib/screens/searchpage/searchpage.dart` |
| Video Model | `jewtubefiestore-abdullah_work/lib/core/model/video.dart` |
| Custom Package | `../algolia/lib/` |

---

## Search Flow Diagram

```
User Input
    ↓
SearchViewModel.searchVideosInAlgolia()
    ↓
Detect Hebrew? → YES → Firestore Search
    ↓ NO
Build Algolia Query (filters, pagination, AI features)
    ↓
Execute Query (10 second timeout)
    ↓
Batch Fetch Videos from Firebase (5 at a time)
    ↓
Create Video Objects (Video.fromAlgoliaMap or fromFirebase)
    ↓
Update State & Notify Listeners
    ↓
Display Results (SearchPage)
```

---

## Supported Filters

### Category
- Dynamic from Firebase collection
- Multiple selection allowed (OR logic)
- Examples: Torah Classes, Daily Dose, Movies, Music

### Duration (Milliseconds)
- `short`: < 300,000 ms (5 min)
- `medium`: 300,000 - 1,200,000 ms (5-20 min)
- `long`: 1,200,000 - 3,600,000 ms (20-60 min)
- `very_long`: > 3,600,000 ms (60+ min)
- Single selection only

### Language
- English, Hebrew, Spanish
- Multiple selection allowed (OR logic)

### Upload Time
- `today`: Since today 00:00
- `week`: Last 7 days
- `month`: Last 30 days
- `year`: Last 365 days
- Single selection only
- Uses `uploadTimestamp` field (seconds)

---

## Query Parameters

### AI Features Enabled
- **Typo Tolerance**: Automatically fixes misspellings
- **Ignore Plurals**: Handles singular/plural forms
- **Remove Stop Words**: Filters out common words (the, a, an, of, in)
- **Highlighting**: Marks matches in `videoTitle` and `channelName`

### Pagination
- **Hits per page**: 10 results
- **Max page**: Determined by total results
- **Load more**: Increments page and appends results

### Analytics
- **Tags**: ['search', 'mobile', 'user_id']
- **User Token**: User ID for personalization
- **Query ID**: Unique per search for tracking

---

## Hebrew Language Detection

```dart
// Unicode range U+0590 to U+05FF
RegExp: r'[\u0590-\u05FF]'

if (isHebrew) {
  // Fallback to Firestore search
  // Searches title and channel name
  // Limits to 1000 most recent videos
  // No pagination
}
```

---

## Analytics Events

### Click Event
When user selects a search result:
```
eventType: "click"
index: "all_videos"
objectIDs: ["video_id"]
positions: [0]
queryID: "unique_query_id"
userToken: "user_xxx or anon_xxx"
```

### Conversion Event
When user watches a video from search:
```
eventType: "conversion"
index: "all_videos"
objectIDs: ["video_id"]
queryID: "unique_query_id"
userToken: "user_xxx or anon_xxx"
```

### View Event
When search results are displayed:
```
eventType: "view"
index: "all_videos"
objectIDs: ["id1", "id2", ...] (max 20)
queryID: "unique_query_id"
userToken: "user_xxx or anon_xxx"
```

---

## Pagination Logic

```dart
// Initial search
searchVideosInAlgolia(query, isInitialHit: true)
  → currentPage = 0
  → Fetch hits 0-9

// Load more
searchVideosInAlgolia(query, isInitialHit: false)
  → currentPage++
  → Fetch hits 10-19
  → Append to searchResultList
```

---

## Filter Application

```dart
// Build filters map
Map<String, List<String>> filters = {
  'category': ['Torah Classes'],
  'language': ['Hebrew'],
  'duration': ['long'],
  'uploadTime': ['week']
};

// Apply filters
searchViewModel.applyFilters(filters);

// This triggers new search with:
// - facetFilter('category:Torah Classes')
// - facetFilter('language:Hebrew')
// - setNumericFilter('videoduration >= 1200000')
// - setNumericFilter('videoduration < 3600000')
// - setNumericFilter('uploadTimestamp > timestamp')
```

---

## Video Model Fields

```dart
String id;                      // Unique ID
String channelID;               // Channel ID
String channelName;             // Channel name
String? channelImage;           // Channel avatar
String videoTitle;              // Video title (searchable)
String category;                // Category (filterable)
String language;                // Language (filterable)
String? videoURL;               // Video streaming URL
String? audioURL;               // Audio-only URL
String? thumbNail;              // Thumbnail URL
double? videoduration;          // Duration (milliseconds)
DateTime? uploadTime;           // Upload timestamp
bool isPublic;                  // Public flag
bool isMp4;                     // Format indicator
int? views;                     // View count
DateTime? recentWatchTime;      // Last watched
```

---

## Custom Algolia Package Methods

```dart
// Query building
.query(searchQuery)
.setHitsPerPage(10)
.setPage(0)

// AI features
.setTypoTolerance(true)
.setIgnorePlurals(true)
.setRemoveStopWords(['the', 'a', 'an', 'of', 'in'])

// Filtering
.facetFilter('category:Torah')
.facetFilter(['cat1', 'cat2'])  // OR logic
.setNumericFilter('duration < 300000')

// Highlighting
.setAttributesToHighlight(['videoTitle', 'channelName'])
.setHighlightPreTag('<mark>')
.setHighlightPostTag('</mark>')

// Analytics
.setAnalyticsTags(['search', 'mobile'])
.setUserToken('user_123')

// Attributes
.setAttributesToRetrieve(['*'])
```

---

## Timeout Values

- **Query timeout**: 10 seconds
- **Batch fetch timeout**: 5 seconds
- **Analytics API timeout**: 5 seconds

---

## Testing Scripts

Located in project root:
- `test_algolia_filters.dart` - Test filter combinations
- `test_duration_unit.dart` - Validate duration filters
- `test_upload_time.dart` - Test time-based filters
- `verify_reindex.dart` - Verify index integrity
- `test_upload_final.dart` - Comprehensive testing

---

## Debugging Tips

### Enable Debug Output
The SearchViewModel includes extensive logging:
```
=============== SEARCH DEBUG ===============
Searching for: 'torah'
Active filters: {category: [Torah Classes]}
Contains Hebrew: false
Is initial hit: true
Current page: 0
=============== FILTER DEBUG ===============
Active filters map: {category: [Torah Classes]}
Category filters applied: [category:Torah Classes] (AND logic)
All facet filters to apply: [isPublic:true, category:Torah Classes]
============================================
```

### Check Query Parameters
```dart
debugPrint("Final query parameters: ${query.parameters}");
```

### Monitor Network Requests
Analytics requests to `insights.algolia.io` should receive 200/201 response.

---

## Common Integration Points

### In SearchPage Widget
```dart
// Trigger search
searchViewModel.searchVideosInAlgolia(value, isInitialHit: true)

// Get suggestions while typing
searchViewModel.autoSuggestAlgolia(value)

// Apply filters
searchViewModel.applyFilters(filterMap)
```

### Track User Actions
```dart
// When user clicks result
AlgoliaService.trackSearchClick(
  query: searchQuery,
  objectID: videoId,
  position: resultPosition,
  queryID: lastQueryID
);

// When user watches video
AlgoliaService.trackVideoWatch(
  objectID: videoId,
  source: 'search',
  queryID: lastQueryID
);
```

---

## Performance Notes

1. **Batch Processing**: Videos fetched 5 at a time to prevent timeouts
2. **Pagination**: 10 results per page to balance UI and performance
3. **Caching**: Search results kept in state; filters preserved
4. **Fallbacks**: Algolia data used if Firebase fails
5. **Hebrew Search**: Optimized separate path for Hebrew content

---

## Known Limitations

1. **Synonyms**: Must be configured via Algolia Dashboard (not in code)
2. **Hebrew Search**: Limited to 1000 recent videos, no pagination
3. **Real-time Sync**: No live sync between Firebase and Algolia
4. **Context Rules**: Partially implemented, needs Dashboard setup
5. **Personalization**: Requires Algolia dashboard configuration

---

## Next Steps for Implementation

To add Algolia search to the Laravel Admin Panel:

1. Install Algolia PHP SDK
2. Create same indices with same settings
3. Implement sync when videos are uploaded/updated
4. Create search API endpoint
5. Build search UI component
6. Add analytics tracking
7. Test filter combinations
8. Monitor search performance

---

**Version**: 1.0  
**Last Updated**: November 4, 2025  
**Document**: Algolia Quick Reference
