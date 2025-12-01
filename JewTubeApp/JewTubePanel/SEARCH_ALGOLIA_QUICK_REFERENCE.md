# Algolia Search Migration - Quick Reference

## Current vs Target Comparison

### Current Search (MySQL)
- Basic text matching with LIKE queries
- No typo tolerance
- Limited to: title, description, channel name
- 3-minute cache on results
- 12 results per page
- Sorted by relevance then view count

### Target Search (Algolia)
- Advanced full-text search with typo tolerance
- Synonym support for Hebrew/Jewish terms
- Filters: category, language, duration, upload time
- Real-time search results
- 12 results per page
- Autocomplete suggestions
- Analytics tracking

---

## Implementation Checklist

### Phase 1: Setup (1-2 hours)
- [ ] Install `algolia/algoliasearch-client-php` package
- [ ] Add to `.env`: ALGOLIA_APP_ID, ALGOLIA_ADMIN_KEY, ALGOLIA_SEARCH_KEY
- [ ] Update `config/services.php` with Algolia config
- [ ] Create `app/Services/AlgoliaService.php`

### Phase 2: Migration (4-6 hours)
- [ ] Update `SearchController::index()` to use Algolia API
- [ ] Implement filter handling (category, language, duration, uploadTime)
- [ ] Test full search flow
- [ ] Keep pagination with 12 items per page

### Phase 3: Features (4-6 hours)
- [ ] Add autocomplete endpoint
- [ ] Add AJAX autocomplete to search form
- [ ] Create filter sidebar UI
- [ ] Implement Hebrew search fallback

### Phase 4: Polish (2-4 hours)
- [ ] Setup Hebrew synonyms in Algolia Dashboard
- [ ] Configure ranking rules
- [ ] Test all search scenarios
- [ ] Performance optimization

---

## Key Configuration Values

```
Application ID: 8VY198OYNW
Search Key: 2bbb583c6beca229053f5f9a5f287864
Indexes:
  - all_videos (main search)
  - videos_query_suggestions (autocomplete)
```

---

## Searchable Attributes

Should exist in `all_videos` index:
- videoTitle / title
- description
- channelName
- category
- language
- videoduration (milliseconds)
- uploadTimestamp (seconds)
- viewCount / views
- isPublic (filter only)

---

## Filters to Implement

```php
// Base filter (always applied)
'isPublic:true'

// Category filter (multiple = OR logic)
'category:Torah Classes'
'category:Movies'

// Language filter (multiple = OR logic)
'language:Hebrew'
'language:English'

// Duration filter (numeric, milliseconds)
videoduration < 300000       // short (< 5 min)
videoduration >= 300000 AND videoduration < 1200000    // medium (5-20 min)
videoduration >= 1200000 AND videoduration < 3600000   // long (20-60 min)
videoduration >= 3600000     // very_long (> 60 min)

// Upload time filter (numeric, seconds since epoch)
uploadTimestamp > {timestamp} // today, week, month, year
```

---

## File Locations

### Current Implementation
- Controller: `app/Http/Controllers/Platform/SearchController.php`
- View: `resources/views/platform/search.blade.php`
- Route: `routes/web.php` line 176

### To Create/Modify
```
app/
  Services/
    AlgoliaService.php          (NEW)
  Http/
    Controllers/
      Platform/
        SearchController.php     (MODIFY)
config/
  services.php                  (MODIFY)
resources/
  views/
    platform/
      search.blade.php          (MODIFY)
      partials/
        search-filters.blade.php (NEW)
.env                            (MODIFY)
```

---

## Code Snippets

### Initialize Algolia Client
```php
use Algolia\AlgoliaSearch\SearchClient;

$client = SearchClient::create(
    config('services.algolia.id'),
    config('services.algolia.search_key')
);
$index = $client->initIndex('all_videos');
```

### Search with Filters
```php
$options = [
    'facetFilters' => ['isPublic:true'],
    'numericFilters' => [
        'videoduration < 300000'
    ],
    'page' => $page - 1, // Algolia uses 0-based pages
    'hitsPerPage' => 12,
    'typoTolerance' => true,
    'ignorePlurals' => true,
];

$results = $index->search($query, $options);
```

### Detect Hebrew Text
```php
public static function containsHebrew($text)
{
    return (bool) preg_match('/[\u{0590}-\u{05FF}]/u', $text);
}
```

---

## Migration Steps

1. **Install Package**
   ```bash
   composer require algolia/algoliasearch-client-php
   ```

2. **Add Environment Variables** to `.env`
   ```
   ALGOLIA_APP_ID=8VY198OYNW
   ALGOLIA_ADMIN_KEY=***
   ALGOLIA_SEARCH_KEY=2bbb583c6beca229053f5f9a5f287864
   ```

3. **Update Config** in `config/services.php`
   ```php
   'algolia' => [
       'id' => env('ALGOLIA_APP_ID'),
       'secret' => env('ALGOLIA_ADMIN_KEY'),
       'search_key' => env('ALGOLIA_SEARCH_KEY'),
   ],
   ```

4. **Create Service** `app/Services/AlgoliaService.php`
   - Initialize client
   - Search method
   - Filter building
   - Hebrew detection

5. **Update Controller** `SearchController.php`
   - Change from PlatformVideo::where() to AlgoliaService::search()
   - Handle filters from request
   - Return same paginated response

6. **Add API Routes** (optional)
   ```php
   Route::get('/api/search/autocomplete', [SearchController::class, 'autocomplete']);
   ```

7. **Update View** `search.blade.php`
   - Add filter UI (sidebar)
   - Add autocomplete (AJAX)
   - Keep same result display

---

## Testing Scenarios

1. Simple search: "torah"
2. Typo search: "torh" or "shabbos"
3. Hebrew search: "תורה"
4. Filter by category: "Movies"
5. Filter by language: "Hebrew"
6. Multi-filter: "torah" + category "Torah Classes" + language "Hebrew"
7. Duration filter: "lectures" + duration "long"
8. Upload time filter: "recent videos" + upload time "week"
9. Autocomplete: Start typing "to..." to see suggestions
10. Pagination: Go to page 2 of results

---

## Reference Files

### Flutter Implementation (as reference)
- Main search: `jewtubefiestore-abdullah_work/lib/core/viewmodels/searchviewmodel.dart` (650 lines)
- Service: `jewtubefiestore-abdullah_work/lib/core/services/algolia_service.dart` (237 lines)
- Analytics: `jewtubefiestore-abdullah_work/lib/core/services/algolia_insights_service.dart`
- Config: `jewtubefiestore-abdullah_work/lib/utils/appdata.dart` (line 37-40)

### Laravel Documentation
- Algolia PHP SDK: https://www.algolia.com/doc/api-client/php/
- Search parameters: https://www.algolia.com/doc/api-reference/api-methods/search/

---

## Estimated Effort

| Task | Time |
|------|------|
| Setup & Config | 1-2 hours |
| AlgoliaService class | 1-2 hours |
| SearchController migration | 2-3 hours |
| Autocomplete endpoint | 1-2 hours |
| Filter UI components | 1-2 hours |
| Hebrew search fallback | 1-2 hours |
| Testing & debugging | 1-2 hours |
| **Total** | **11-18 hours** |

---

## Success Criteria

After migration:
- Search returns results in < 1 second
- Typo tolerance works ("shabbos" finds "shabbat")
- Filters work individually and combined
- Autocomplete shows suggestions
- Hebrew search works via Firestore fallback
- Results match Flutter app quality

