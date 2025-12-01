# JewTube API v1 - Quick Reference Card

**Base URL:** `https://your-domain.com/api/v1`
**Auth:** `Authorization: Bearer FIREBASE_ID_TOKEN`

---

## 🔑 Authentication

```dart
// Get token
final token = await FirebaseAuth.instance.currentUser?.getIdToken();

// Use in headers
headers['Authorization'] = 'Bearer $token';
```

---

## 📹 Videos

| Endpoint | Description |
|----------|-------------|
| `GET /videos` | Home feed |
| `GET /videos/trending` | Trending |
| `GET /videos/search?q={query}` | Search |
| `GET /videos/{id}` | Details |
| `GET /videos/category/{id}` | By category |
| `POST /videos/{id}/view` | Increment view |
| `POST /videos/{id}/like` | Toggle like |
| `GET /videos/liked/me` | My likes |
| `GET /videos/history/me` | My history |

**Pagination:** `?per_page=20&page=1`

---

## 📺 Channels

| Endpoint | Description |
|----------|-------------|
| `GET /channels` | All channels |
| `GET /channels/search?q={query}` | Search |
| `GET /channels/{id}` | Details |
| `GET /channels/{id}/videos` | Videos |
| `POST /channels/{id}/subscribe` | Toggle sub |
| `GET /channels/subscriptions/me` | My subs |
| `GET /channels/feed/subscriptions` | Sub feed |

---

## 📂 Categories

| Endpoint | Description |
|----------|-------------|
| `GET /categories` | All |
| `GET /categories/{id}` | Details |
| `GET /categories/{id}/videos` | Videos |

---

## 📦 Response Format

### Success
```json
{
  "success": true,
  "message": "...",
  "data": { /* or [] */ }
}
```

### Paginated
```json
{
  "success": true,
  "data": [ /* items */ ],
  "pagination": {
    "current_page": 1,
    "total": 150,
    "has_more": true
  }
}
```

### Error
```json
{
  "success": false,
  "message": "...",
  "error": "ERROR_CODE"
}
```

---

## ⚡ Quick Setup (Flutter)

### 1. API Service
```dart
class ApiService {
  final Dio _dio = Dio(BaseOptions(
    baseUrl: 'https://your-domain.com/api/v1',
  ));

  ApiService() {
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await FirebaseAuth.instance
            .currentUser?.getIdToken();
        options.headers['Authorization'] = 'Bearer $token';
        return handler.next(options);
      },
    ));
  }
}
```

### 2. Video Model
```dart
class Video {
  final int id;
  final String title;
  final String thumbnailUrl;
  final int viewCount;
  final Channel channel;

  factory Video.fromJson(Map<String, dynamic> json) {
    return Video(
      id: json['id'],
      title: json['title'],
      thumbnailUrl: json['thumbnail_url'],
      viewCount: json['view_count'],
      channel: Channel.fromJson(json['channel']),
    );
  }
}
```

### 3. Video Service
```dart
class VideoService {
  final ApiService _api;

  Future<List<Video>> getHomeVideos() async {
    final response = await _api.dio.get('/videos');
    return (response.data['data'] as List)
        .map((e) => Video.fromJson(e))
        .toList();
  }

  Future<void> toggleLike(int videoId) async {
    await _api.dio.post('/videos/$videoId/like');
  }
}
```

---

## 🎯 Video Object

```json
{
  "id": 8604,
  "title": "Video Title",
  "thumbnail_url": "https://...",
  "video_url": "https://...",
  "duration_ms": 180000,
  "formatted_duration": "3:00",
  "view_count": 1523,
  "formatted_views": "1.5K",
  "like_count": 45,
  "is_liked": true,
  "channel": {
    "id": 152,
    "name": "Channel Name",
    "avatar_url": "https://..."
  }
}
```

---

## 🎯 Channel Object

```json
{
  "id": 152,
  "name": "Channel Name",
  "avatar_url": "https://...",
  "subscriber_count": 1250,
  "video_count": 45,
  "is_subscribed": true
}
```

---

## ⚠️ Error Codes

| Code | Status | Meaning |
|------|--------|---------|
| `UNAUTHORIZED` | 401 | Missing/invalid token |
| `INVALID_TOKEN` | 401 | Token verification failed |
| `FORBIDDEN` | 403 | No permission |
| `NOT_FOUND` | 404 | Resource not found |
| `VALIDATION_ERROR` | 422 | Invalid input |
| `SERVER_ERROR` | 500 | Internal error |

---

## 🧪 Testing

### cURL
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://your-domain.com/api/v1/videos?per_page=5"
```

### Postman
1. Authorization → Bearer Token
2. Paste Firebase ID token
3. Send request

---

## 🚀 Migration Order

1. ✅ Home Feed (`GET /videos`)
2. ✅ Video Details (`GET /videos/{id}`)
3. ✅ Channel Page (`GET /channels/{id}`)
4. ✅ Search (`GET /videos/search`)
5. ✅ Likes/Subs (`POST /videos/{id}/like`)

---

## 📚 Full Documentation

See `API_V1_DOCUMENTATION.md` for complete details.

---

**Version:** 1.0.0 | **Date:** Nov 5, 2025
