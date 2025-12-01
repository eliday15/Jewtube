# Laravel Backend Search API Analysis

## Executive Summary

The Laravel backend provides **comprehensive search endpoints** ready for Flutter mobile app migration. Two API architectures exist:
1. **Web Platform Routes** (`/platform/*`) - Currently used by web interface
2. **Mobile API V1 Routes** (`/api/v1/*`) - **REST API specifically designed for Flutter mobile app** with Firebase authentication

## API Architecture Overview

### Two Parallel Systems

```
┌─────────────────────────────────────────────────────────────┐
│                    LARAVEL BACKEND                          │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  WEB PLATFORM ROUTES (/platform/*)                         │
│  ├─ Returns HTML views (Blade templates)                   │
│  ├─ Session-based authentication                           │
│  └─ AJAX support for infinite scroll                       │
│                                                             │
│  MOBILE API V1 (/api/v1/*)  ⭐ FOR FLUTTER                 │
│  ├─ Returns JSON responses                                 │
│  ├─ Firebase ID token authentication                       │
│  ├─ Standardized response format                           │
│  └─ Pagination metadata included                           │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## Mobile API V1 Endpoints (Recommended for Flutter)

### Base URL Structure
```
https://your-domain.com/api/v1/
```

### Authentication
All V1 API routes require **Firebase ID Token** via `AuthenticateFirebaseToken` middleware.

**Headers Required:**
```
Authorization: Bearer {firebase_id_token}
Content-Type: application/json
```

---

## 1. Video Search API

### File Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/VideoController.php`

### Available Endpoints

#### 1.1 Home Feed Videos
```http
GET /api/v1/videos
```

**Parameters:**
- `per_page` (optional, max 50): Number of results per page (default: 20)
- `page` (optional): Page number

**Response Format:**
```json
{
  "success": true,
  "message": "Videos retrieved successfully",
  "data": [
    {
      "id": 123,
      "firebase_id": "abc123",
      "title": "Video Title",
      "description": "Video description",
      "thumbnail_url": "https://dpaskz9rj5m2w.cloudfront.net/...",
      "duration_ms": 180000,
      "formatted_duration": "3:00",
      "view_count": 1234,
      "formatted_views": "1.2K",
      "like_count": 45,
      "comment_count": 12,
      "is_audio_only": false,
      "upload_time": "2025-11-06T12:00:00Z",
      "channel": {
        "id": 5,
        "firebase_id": "ch123",
        "name": "Channel Name",
        "avatar_url": "https://..."
      }
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 20,
    "total": 150,
    "last_page": 8,
    "from": 1,
    "to": 20,
    "has_more": true
  }
}
```

#### 1.2 Search Videos (Primary Search)
```http
GET /api/v1/videos/search?q={query}
```

**Parameters:**
- `q` (required): Search query string
- `per_page` (optional, max 50): Results per page (default: 20)
- `category_id` (optional): Filter by category ID
- `audio_only` (optional): Filter audio-only content (true/false)
- `page` (optional): Page number

**Search Features:**
- ✅ **Algolia search** with database fallback
- ✅ Category filtering
- ✅ Audio-only filtering
- ✅ Full-text search on titles and descriptions
- ✅ Pagination support

**Example Request:**
```http
GET /api/v1/videos/search?q=Torah&category_id=5&per_page=20&page=1
```

**Response:** Same format as Home Feed with pagination

#### 1.3 Trending Videos
```http
GET /api/v1/videos/trending
```

**Parameters:**
- `per_page` (optional, max 50)
- `page` (optional)

**Sorting:** By `view_count` descending

#### 1.4 Videos by Category
```http
GET /api/v1/videos/category/{categoryId}
```

**Parameters:**
- `categoryId` (path): Category ID
- `per_page` (optional)
- `page` (optional)

#### 1.5 Get Single Video Details
```http
GET /api/v1/videos/{id}
```

**Returns:** Complete video details including:
- Full video URL (CloudFront)
- Audio URL (if audio-only)
- Like status for authenticated user
- Channel details with subscriber count

#### 1.6 Video Interactions

**Increment View Count:**
```http
POST /api/v1/videos/{id}/view
```

**Toggle Like/Unlike:**
```http
POST /api/v1/videos/{id}/like
```

**Response:**
```json
{
  "success": true,
  "message": "Video liked",
  "data": {
    "is_liked": true,
    "like_count": 46
  }
}
```

#### 1.7 User-Specific Video Lists

**Liked Videos:**
```http
GET /api/v1/videos/liked/me
```

**Watch History:**
```http
GET /api/v1/videos/history/me
```

Both endpoints return paginated video lists with standard format.

---

## 2. Channel Search API

### File Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`

### Available Endpoints

#### 2.1 Search Channels
```http
GET /api/v1/channels/search?q={query}
```

**Parameters:**
- `q` (required): Search query
- `per_page` (optional, max 50)
- `page` (optional)

**Search Features:**
- ✅ Algolia search with database fallback
- ✅ Searches channel names
- ✅ Returns subscription status for authenticated users

**Response Format:**
```json
{
  "success": true,
  "message": "Search results retrieved successfully",
  "data": [
    {
      "id": 5,
      "firebase_id": "ch123",
      "name": "Channel Name",
      "description": "Channel description",
      "avatar_url": "https://...",
      "subscriber_count": 1250,
      "video_count": 45,
      "is_subscribed": false
    }
  ],
  "pagination": {...}
}
```

#### 2.2 Get All Channels
```http
GET /api/v1/channels
```

**Sorting:** By subscriber count descending

#### 2.3 Get Channel Details
```http
GET /api/v1/channels/{id}
```

**Returns:** Full channel details with subscription status

#### 2.4 Get Channel Videos
```http
GET /api/v1/channels/{id}/videos
```

**Returns:** Paginated list of channel's videos

#### 2.5 Channel Interactions

**Subscribe/Unsubscribe:**
```http
POST /api/v1/channels/{id}/subscribe
```

**Response:**
```json
{
  "success": true,
  "message": "Subscribed to channel",
  "data": {
    "is_subscribed": true,
    "subscriber_count": 1251
  }
}
```

#### 2.6 User Subscriptions

**Get Subscribed Channels:**
```http
GET /api/v1/channels/subscriptions/me
```

**Get Subscription Feed (Videos from subscribed channels):**
```http
GET /api/v1/channels/feed/subscriptions
```

---

## 3. Category API

### File Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/CategoryController.php`

### Available Endpoints

#### 3.1 Get All Categories
```http
GET /api/v1/categories
```

**Response:**
```json
{
  "success": true,
  "message": "Categories retrieved successfully",
  "data": [
    {
      "id": 1,
      "firebase_id": "cat123",
      "name": "Torah Learning",
      "video_count": 234
    }
  ]
}
```

#### 3.2 Get Category Details
```http
GET /api/v1/categories/{id}
```

#### 3.3 Get Videos by Category
```http
GET /api/v1/categories/{id}/videos
```

**Returns:** Paginated list of category videos

---

## 4. Algolia Scout Configuration

### Configuration File
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/config/scout.php`

### Algolia Settings

**Environment Variables Required:**
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_admin_key
```

### Video Index Configuration (`all_videos`)

**Searchable Attributes:**
- `video_title` (primary)
- `description`
- `channel_name`

**Facet Filters:**
- `category_id` (filterOnly)
- `channel_id` (filterOnly)
- `is_public` (filterOnly)
- `audio_only` (filterOnly)

**Custom Ranking:**
1. `view_count` (descending)
2. `created_at` (descending)

### Channel Index Configuration (`all_channels`)

**Searchable Attributes:**
- `channel_name` (primary)
- `description`

**Facet Filters:**
- `is_approved` (filterOnly)

**Custom Ranking:**
1. `subscriber_count` (descending)

### Search Flow with Fallback

```
┌──────────────────────────────────────────────────────────┐
│                    SEARCH REQUEST                        │
└────────────────────┬─────────────────────────────────────┘
                     │
                     ▼
              ┌──────────────┐
              │   Algolia    │
              │    Search    │
              └──────┬───────┘
                     │
          ┌──────────┴──────────┐
          │                     │
    Results Found         No Results/Error
          │                     │
          ▼                     ▼
    ┌──────────┐          ┌─────────────┐
    │  Return  │          │  Database   │
    │  Algolia │          │  Fallback   │
    │  Results │          │   (LIKE)    │
    └──────────┘          └──────┬──────┘
                                 │
                                 ▼
                          ┌──────────────┐
                          │   Return DB  │
                          │    Results   │
                          └──────────────┘
```

---

## 5. Web Platform Search API (Alternative)

### File Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

### Endpoints

#### 5.1 Main Search Page
```http
GET /search?q={query}
```

**Parameters:**
- `q`: Search query
- `page`: Page number (default: 1)
- `category`: Category filter (optional)
- `channel`: Channel filter (optional)
- `audio_only`: Audio-only filter (optional)

**Response Type:** HTML (with AJAX support for infinite scroll)

**AJAX Request:** Add header `X-Requested-With: XMLHttpRequest` to get HTML partial

#### 5.2 Search Suggestions (Autocomplete)
```http
GET /search/suggestions?q={query}
```

**Minimum Query Length:** 2 characters

**Response Format:**
```json
{
  "videos": [
    {
      "id": 123,
      "title": "Video Title",
      "channel_name": "Channel Name",
      "thumbnail": "https://...",
      "views": "1.2K",
      "url": "/watch/123"
    }
  ],
  "channels": [
    {
      "id": 5,
      "name": "Channel Name",
      "avatar": "https://...",
      "subscribers": "1,250",
      "url": "/channel/5"
    }
  ]
}
```

**Limits:**
- Videos: 5 results max
- Channels: 3 results max

---

## 6. Additional Discovery Endpoints

### Trending (Web Platform)
```http
GET /trending?period={period}
```

**File:** `TrendingController.php`

**Period Options:**
- `today`: Today's trending
- `week`: This week's trending
- `month`: This month's trending
- `all`: All-time trending (default)

**Algorithm Features:**
- View velocity (views per hour)
- Recency boost (3x for 0-24h, 2x for 24-48h, 1.5x for 1 week)
- Time decay (1% per hour)
- Logarithmic view weight
- Period-specific multipliers

**Caching:** 5 minutes per period/page combination

### Recent Videos/Channels
```http
GET /recent/videos?search={query}&perPage={count}
GET /recent/channels?search={query}&perPage={count}
```

**File:** `HomeController.php`

**Features:**
- Search filtering
- Sortable by date
- Cached for 15 minutes
- AJAX support for infinite scroll

---

## 7. Pagination Approach

### API V1 Pagination (JSON)

**Request Parameters:**
```
?page=2&per_page=20
```

**Response Structure:**
```json
{
  "success": true,
  "message": "...",
  "data": [...],
  "pagination": {
    "current_page": 2,
    "per_page": 20,
    "total": 150,
    "last_page": 8,
    "from": 21,
    "to": 40,
    "has_more": true
  }
}
```

### Web Platform Pagination (HTML)

**Laravel Paginator** with append query parameters:
```php
$videos->appends($request->query());
```

**AJAX Support:** Returns HTML partial for infinite scroll

---

## 8. Caching Strategy

### Cache Keys and Duration

| Endpoint | Cache Key | Duration |
|----------|-----------|----------|
| Category videos | `category:{id}:videos:page:{page}` | 5 min |
| Channel videos | `channel:{id}:videos:page:{page}` | 5 min |
| Trending | `trending:period:{period}:page:{page}` | 5 min |
| Categories list | `platform:categories` | 1 hour |
| Recent channels | `platform_recent_channels_search_{hash}` | 15 min |
| Recent videos | `platform_recent_videos_search_{hash}` | 15 min |

### Cache Driver
```env
CACHE_STORE=database
```

Can be changed to Redis for production:
```env
CACHE_STORE=redis
```

---

## 9. Model Integration

### PlatformVideo Model

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`

**Scout Integration:**
```php
use Laravel\Scout\Searchable;

public function toSearchableArray()
{
    return [
        'objectID' => $this->id,
        'video_title' => $this->video_title,
        'description' => $this->description,
        'channel_id' => $this->channel_id,
        'channel_name' => $this->getChannelName(),
        'category_id' => $this->category_id,
        'is_public' => $this->is_public,
        'audio_only' => $this->is_audio_only,
        'view_count' => $this->view_count ?? 0,
        'created_at' => $this->created_at ? $this->created_at->timestamp : null,
    ];
}

public function searchableAs()
{
    return 'all_videos';
}

public function shouldBeSearchable()
{
    return $this->is_public && !$this->is_deleted;
}
```

### PlatformChannel Model

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformChannel.php`

**Scout Integration:**
```php
public function toSearchableArray()
{
    return [
        'objectID' => $this->id,
        'channel_name' => $this->channel_name,
        'description' => $this->description,
        'subscriber_count' => $this->subscriber_count ?? 0,
        'video_count' => $this->video_count ?? 0,
        'is_approved' => $this->status === 'approved',
    ];
}

public function searchableAs()
{
    return 'all_channels';
}

public function shouldBeSearchable()
{
    return $this->status === 'approved';
}
```

---

## 10. Error Handling

### API V1 Error Responses

**Base Controller:** `BaseApiController.php`

**Error Response Format:**
```json
{
  "success": false,
  "message": "Error description",
  "error": "ERROR_CODE",
  "errors": {...}  // Optional validation errors
}
```

**Standard Error Codes:**
- `VALIDATION_ERROR` (422): Invalid parameters
- `NOT_FOUND` (404): Resource not found
- `UNAUTHORIZED` (401): Authentication required
- `FORBIDDEN` (403): Access denied
- `SERVER_ERROR` (500): Internal error
- `MISSING_QUERY` (400): Search query required

### Fallback Mechanisms

1. **Algolia Failure → Database Search:**
   ```php
   try {
       $videos = PlatformVideo::search($query)->paginate();
   } catch (\Exception $e) {
       $videos = PlatformVideo::where('video_title', 'LIKE', "%{$query}%")
           ->paginate();
   }
   ```

2. **Empty Results → Empty Collection:**
   ```php
   return new \Illuminate\Pagination\LengthAwarePaginator(
       collect([]), 0, $perPage
   );
   ```

---

## 11. API Readiness Assessment

### ✅ Ready for Flutter Migration

| Feature | Status | Notes |
|---------|--------|-------|
| **Video Search** | ✅ Ready | Full Algolia + DB fallback |
| **Channel Search** | ✅ Ready | Full Algolia + DB fallback |
| **Category Filtering** | ✅ Ready | Integrated in search |
| **Audio-only Filter** | ✅ Ready | Boolean filter |
| **Pagination** | ✅ Ready | Standard JSON format |
| **Authentication** | ✅ Ready | Firebase ID token middleware |
| **Response Format** | ✅ Ready | Standardized JSON |
| **Error Handling** | ✅ Ready | Consistent error codes |
| **Trending Algorithm** | ✅ Ready | Advanced scoring |
| **Autocomplete** | ✅ Ready | Web endpoint available |
| **Caching** | ✅ Ready | Optimized with TTLs |
| **Relationships** | ✅ Ready | Eager loading configured |
| **CloudFront URLs** | ✅ Ready | Helper methods in models |

### 🔄 Recommendations for Flutter Migration

#### High Priority
1. **Create V1 Autocomplete Endpoint:**
   - Currently only web endpoint exists (`/search/suggestions`)
   - Should create `/api/v1/search/suggestions` for mobile app

2. **Add Search Analytics Tracking:**
   - Track popular search queries
   - Monitor Algolia vs DB fallback usage

#### Medium Priority
3. **Add Response Caching for Mobile:**
   - Consider HTTP cache headers
   - ETag support for bandwidth optimization

4. **Optimize Thumbnail URLs:**
   - Pre-generate multiple sizes
   - Return different resolutions based on client request

#### Low Priority
5. **Add Search History API:**
   - Store user search history
   - Provide personalized suggestions

6. **Rate Limiting:**
   - Implement per-user rate limits
   - Prevent API abuse

---

## 12. Code Examples for Flutter Integration

### Example 1: Video Search Request

```dart
// Flutter HTTP request
Future<SearchResults> searchVideos(String query, {
  int page = 1,
  int? categoryId,
  bool? audioOnly,
}) async {
  final response = await http.get(
    Uri.parse('$baseUrl/api/v1/videos/search').replace(
      queryParameters: {
        'q': query,
        'page': page.toString(),
        'per_page': '20',
        if (categoryId != null) 'category_id': categoryId.toString(),
        if (audioOnly != null) 'audio_only': audioOnly.toString(),
      },
    ),
    headers: {
      'Authorization': 'Bearer $firebaseIdToken',
      'Content-Type': 'application/json',
    },
  );

  if (response.statusCode == 200) {
    final json = jsonDecode(response.body);
    return SearchResults.fromJson(json);
  } else {
    throw ApiException.fromResponse(response);
  }
}
```

### Example 2: Handling Pagination

```dart
class SearchResults {
  final List<Video> videos;
  final PaginationMeta pagination;

  SearchResults({required this.videos, required this.pagination});

  factory SearchResults.fromJson(Map<String, dynamic> json) {
    return SearchResults(
      videos: (json['data'] as List)
          .map((v) => Video.fromJson(v))
          .toList(),
      pagination: PaginationMeta.fromJson(json['pagination']),
    );
  }

  bool get hasMore => pagination.hasMore;
  int get nextPage => pagination.currentPage + 1;
}

class PaginationMeta {
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;
  final bool hasMore;

  PaginationMeta({
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
    required this.hasMore,
  });

  factory PaginationMeta.fromJson(Map<String, dynamic> json) {
    return PaginationMeta(
      currentPage: json['current_page'],
      perPage: json['per_page'],
      total: json['total'],
      lastPage: json['last_page'],
      hasMore: json['has_more'],
    );
  }
}
```

### Example 3: Search with Filters

```dart
// Comprehensive search with all filters
Future<SearchResults> searchWithFilters({
  required String query,
  int page = 1,
  CategoryFilter? category,
  bool audioOnly = false,
}) async {
  final queryParams = <String, String>{
    'q': query,
    'page': page.toString(),
    'per_page': '20',
  };

  if (category != null) {
    queryParams['category_id'] = category.id.toString();
  }

  if (audioOnly) {
    queryParams['audio_only'] = 'true';
  }

  final uri = Uri.parse('$baseUrl/api/v1/videos/search')
      .replace(queryParameters: queryParams);

  // Make request...
}
```

---

## 13. Environment Configuration

### Required .env Variables

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jewtube
DB_USERNAME=root
DB_PASSWORD=

# Scout/Algolia
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_admin_key

# Cache
CACHE_STORE=database  # or redis for production

# Firebase (for authentication)
FIREBASE_CREDENTIALS=path/to/firebase-credentials.json

# CloudFront
AWS_CLOUDFRONT_URL=https://dpaskz9rj5m2w.cloudfront.net
```

---

## 14. Testing Endpoints

### Quick Test Commands

```bash
# Test video search (with authentication)
curl -X GET \
  "https://your-domain.com/api/v1/videos/search?q=Torah&per_page=5" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN" \
  -H "Content-Type: application/json"

# Test channel search
curl -X GET \
  "https://your-domain.com/api/v1/channels/search?q=Rabbi&per_page=5" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"

# Test suggestions (web endpoint - no auth required)
curl -X GET \
  "https://your-domain.com/search/suggestions?q=Tor"

# Test trending
curl -X GET \
  "https://your-domain.com/api/v1/videos/trending?per_page=10" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"
```

---

## Summary

The Laravel backend is **production-ready** for Flutter mobile app integration with:

1. ✅ **Comprehensive API V1** endpoints specifically designed for mobile
2. ✅ **Algolia integration** with automatic fallback to database search
3. ✅ **Firebase authentication** middleware
4. ✅ **Standardized JSON responses** with consistent error handling
5. ✅ **Pagination metadata** included in all list endpoints
6. ✅ **Advanced filtering** (category, audio-only, channel)
7. ✅ **Optimized queries** with eager loading and caching
8. ✅ **CloudFront CDN** integration for media delivery
9. ✅ **Trending algorithm** with view velocity and recency scoring
10. ✅ **Autocomplete suggestions** endpoint available

**Next Step:** Migrate Flutter app from Firebase direct queries to Laravel API endpoints using the V1 API structure documented above.
