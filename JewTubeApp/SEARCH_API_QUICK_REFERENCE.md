# Search API Quick Reference

## Base URL
```
https://your-domain.com/api/v1/
```

## Authentication
```
Authorization: Bearer {firebase_id_token}
Content-Type: application/json
```

---

## Quick Endpoint Reference

### Video Search
```http
GET /api/v1/videos/search?q={query}&page={page}&per_page={count}
```
**Filters:** `category_id`, `audio_only`

### Channel Search
```http
GET /api/v1/channels/search?q={query}&page={page}&per_page={count}
```

### Autocomplete (Web endpoint - no auth)
```http
GET /search/suggestions?q={query}
```
Returns: 5 videos + 3 channels

### Trending
```http
GET /api/v1/videos/trending?per_page={count}
```

### Home Feed
```http
GET /api/v1/videos?per_page={count}
```

### Category Videos
```http
GET /api/v1/categories/{id}/videos?per_page={count}
```

### Channel Videos
```http
GET /api/v1/channels/{id}/videos?per_page={count}
```

### Video Details
```http
GET /api/v1/videos/{id}
```

### Subscription Feed
```http
GET /api/v1/channels/feed/subscriptions?per_page={count}
```

---

## Response Format (All Endpoints)

### Success Response
```json
{
  "success": true,
  "message": "Success message",
  "data": [...],
  "pagination": {
    "current_page": 1,
    "per_page": 20,
    "total": 150,
    "last_page": 8,
    "has_more": true
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error message",
  "error": "ERROR_CODE"
}
```

---

## Video Object Structure
```json
{
  "id": 123,
  "firebase_id": "abc123",
  "title": "Video Title",
  "description": "Description",
  "thumbnail_url": "https://...",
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
```

---

## Search Features

### Algolia Configuration
- **Video Index:** `all_videos`
- **Channel Index:** `all_channels`
- **Searchable Fields:** title, description, channel_name
- **Filters:** category_id, channel_id, audio_only, is_public
- **Ranking:** view_count DESC, created_at DESC

### Fallback Strategy
```
Algolia Search → Database LIKE search (automatic)
```

---

## Pagination Parameters
- `page`: Page number (default: 1)
- `per_page`: Results per page (default: 20, max: 50)

---

## Filter Parameters

### Video Search Filters
- `category_id`: Filter by category
- `audio_only`: Filter audio content (true/false)

### Trending Periods (Web endpoint)
- `today`: Today's trending
- `week`: This week
- `month`: This month
- `all`: All-time (default)

---

## Caching

| Endpoint | Duration |
|----------|----------|
| Category videos | 5 min |
| Channel videos | 5 min |
| Trending | 5 min |
| Categories list | 1 hour |
| Recent content | 15 min |

---

## Error Codes
- `VALIDATION_ERROR` (422): Invalid parameters
- `NOT_FOUND` (404): Resource not found
- `UNAUTHORIZED` (401): Auth required
- `FORBIDDEN` (403): Access denied
- `MISSING_QUERY` (400): Query required
- `SERVER_ERROR` (500): Internal error

---

## File Locations

### Controllers
- Video API: `app/Http/Controllers/Api/V1/VideoController.php`
- Channel API: `app/Http/Controllers/Api/V1/ChannelController.php`
- Category API: `app/Http/Controllers/Api/V1/CategoryController.php`
- Web Search: `app/Http/Controllers/Platform/SearchController.php`

### Models
- Video: `app/Models/PlatformVideo.php`
- Channel: `app/Models/PlatformChannel.php`

### Configuration
- Scout: `config/scout.php`
- Routes: `routes/api.php`, `routes/web.php`

---

## Environment Variables
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_admin_key
CACHE_STORE=database
```

---

## Migration Priority

### Phase 1: Basic Search
1. Implement video search with Algolia
2. Add channel search
3. Handle pagination

### Phase 2: Filters
4. Add category filtering
5. Add audio-only filter
6. Implement trending

### Phase 3: Advanced
7. Add autocomplete suggestions
8. Implement subscription feed
9. Add search history

---

## Testing Commands

```bash
# Video search
curl "https://domain.com/api/v1/videos/search?q=Torah" \
  -H "Authorization: Bearer TOKEN"

# Channel search
curl "https://domain.com/api/v1/channels/search?q=Rabbi" \
  -H "Authorization: Bearer TOKEN"

# Suggestions (no auth)
curl "https://domain.com/search/suggestions?q=Tor"
```
