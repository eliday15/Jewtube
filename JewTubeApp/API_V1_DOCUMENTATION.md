# JewTube Mobile API v1 Documentation

**Last Updated:** November 5, 2025
**Base URL:** `https://your-domain.com/api/v1`
**Authentication:** Firebase ID Token (Bearer)

---

## 📋 Table of Contents

1. [Authentication](#authentication)
2. [Response Format](#response-format)
3. [Video Endpoints](#video-endpoints)
4. [Channel Endpoints](#channel-endpoints)
5. [Category Endpoints](#category-endpoints)
6. [Error Codes](#error-codes)
7. [Flutter Integration](#flutter-integration)

---

## 🔐 Authentication

All API endpoints require a valid Firebase ID token in the Authorization header.

### Getting the Token (Flutter)

```dart
import 'package:firebase_auth/firebase_auth.dart';

final user = FirebaseAuth.instance.currentUser;
if (user != null) {
  final idToken = await user.getIdToken();
  // Use this token in API requests
}
```

### Request Headers

```
Authorization: Bearer YOUR_FIREBASE_ID_TOKEN
Content-Type: application/json
Accept: application/json
```

### Authentication Flow

1. User logs in with Firebase Auth (Google, Apple, Email/Password)
2. Flutter app gets Firebase ID token
3. Token is sent with every API request
4. Backend verifies token and finds/creates user in MySQL
5. User data is attached to request

---

## 📦 Response Format

### Success Response

```json
{
  "success": true,
  "message": "Success message",
  "data": { /* response data */ }
}
```

### Paginated Response

```json
{
  "success": true,
  "message": "Success message",
  "data": [ /* array of items */ ],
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

### Error Response

```json
{
  "success": false,
  "message": "Error message",
  "error": "ERROR_CODE",
  "errors": { /* validation errors if applicable */ }
}
```

---

## 🎥 Video Endpoints

### 1. Get Home Feed Videos

**Endpoint:** `GET /api/v1/videos`

**Description:** Get paginated list of videos for home feed

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50) - Number of items per page
- `page` (optional, default: 1) - Page number

**Example Request:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://your-domain.com/api/v1/videos?per_page=20&page=1"
```

**Example Response:**
```json
{
  "success": true,
  "message": "Videos retrieved successfully",
  "data": [
    {
      "id": 8604,
      "firebase_id": "old_firebase_id",
      "title": "Rabbi Akiva: 'Don't You See the Underlying Message?'",
      "description": "Video description here...",
      "thumbnail_url": "https://cdn.example.com/thumbnail.jpg",
      "duration_ms": 180000,
      "formatted_duration": "3:00",
      "view_count": 1523,
      "formatted_views": "1.5K",
      "like_count": 45,
      "comment_count": 12,
      "is_audio_only": false,
      "upload_time": "2025-11-01T10:30:00Z",
      "channel": {
        "id": 152,
        "firebase_id": "channel_firebase_id",
        "name": "Rabbi Shlomo Farhi",
        "avatar_url": "https://cdn.example.com/avatar.png"
      }
    }
  ],
  "pagination": { /* pagination object */ }
}
```

---

### 2. Get Trending Videos

**Endpoint:** `GET /api/v1/videos/trending`

**Description:** Get videos sorted by view count

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Same format as home feed

---

### 3. Search Videos

**Endpoint:** `GET /api/v1/videos/search`

**Description:** Search videos by title or description (uses Algolia with database fallback)

**Query Parameters:**
- `q` (required) - Search query
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)
- `category_id` (optional) - Filter by category
- `audio_only` (optional, true/false) - Filter audio-only content

**Example Request:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://your-domain.com/api/v1/videos/search?q=rabbi&per_page=10"
```

**Response:** Same format as home feed

---

### 4. Get Video by ID

**Endpoint:** `GET /api/v1/videos/{id}`

**Description:** Get detailed information about a specific video

**Example Response:**
```json
{
  "success": true,
  "message": "Video retrieved successfully",
  "data": {
    "id": 8604,
    "firebase_id": "old_firebase_id",
    "title": "Video Title",
    "description": "Full description...",
    "thumbnail_url": "https://cdn.example.com/thumbnail.jpg",
    "video_url": "https://cdn.example.com/video.m3u8",
    "audio_url": "https://cdn.example.com/audio.m3u8",
    "duration_ms": 180000,
    "formatted_duration": "3:00",
    "view_count": 1523,
    "formatted_views": "1.5K",
    "like_count": 45,
    "comment_count": 12,
    "is_audio_only": false,
    "is_mp4": false,
    "language": "en",
    "upload_time": "2025-11-01T10:30:00Z",
    "is_liked": true,
    "channel": {
      "id": 152,
      "firebase_id": "channel_firebase_id",
      "name": "Rabbi Shlomo Farhi",
      "description": "Channel description...",
      "avatar_url": "https://cdn.example.com/avatar.png",
      "subscriber_count": 1250
    }
  }
}
```

---

### 5. Get Videos by Category

**Endpoint:** `GET /api/v1/videos/category/{categoryId}`

**Description:** Get videos filtered by category

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Same format as home feed

---

### 6. Increment View Count

**Endpoint:** `POST /api/v1/videos/{id}/view`

**Description:** Increment video view count and add to watch history

**Example Response:**
```json
{
  "success": true,
  "message": "View count incremented successfully",
  "data": {
    "view_count": 1524
  }
}
```

---

### 7. Like/Unlike Video

**Endpoint:** `POST /api/v1/videos/{id}/like`

**Description:** Toggle like status for a video

**Example Response:**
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

---

### 8. Get Liked Videos

**Endpoint:** `GET /api/v1/videos/liked/me`

**Description:** Get user's liked videos

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of videos

---

### 9. Get Watch History

**Endpoint:** `GET /api/v1/videos/history/me`

**Description:** Get user's watch history

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of videos

---

## 📺 Channel Endpoints

### 1. Get All Channels

**Endpoint:** `GET /api/v1/channels`

**Description:** Get all approved channels sorted by subscriber count

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Example Response:**
```json
{
  "success": true,
  "message": "Channels retrieved successfully",
  "data": [
    {
      "id": 152,
      "firebase_id": "channel_firebase_id",
      "name": "Rabbi Shlomo Farhi",
      "description": "Channel description...",
      "avatar_url": "https://cdn.example.com/avatar.png",
      "subscriber_count": 1250,
      "video_count": 45,
      "is_subscribed": true
    }
  ],
  "pagination": { /* pagination object */ }
}
```

---

### 2. Search Channels

**Endpoint:** `GET /api/v1/channels/search`

**Description:** Search channels by name (uses Algolia with database fallback)

**Query Parameters:**
- `q` (required) - Search query
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Same format as channel list

---

### 3. Get Channel by ID

**Endpoint:** `GET /api/v1/channels/{id}`

**Description:** Get detailed information about a specific channel

**Example Response:**
```json
{
  "success": true,
  "message": "Channel retrieved successfully",
  "data": {
    "id": 152,
    "firebase_id": "channel_firebase_id",
    "name": "Rabbi Shlomo Farhi",
    "description": "Channel description...",
    "avatar_url": "https://cdn.example.com/avatar.png",
    "subscriber_count": 1250,
    "fake_subscribers": 500,
    "video_count": 45,
    "status": "approved",
    "is_subscribed": true,
    "created_at": "2024-01-15T08:00:00Z"
  }
}
```

---

### 4. Get Channel Videos

**Endpoint:** `GET /api/v1/channels/{id}/videos`

**Description:** Get paginated list of videos from a specific channel

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of videos

---

### 5. Subscribe/Unsubscribe to Channel

**Endpoint:** `POST /api/v1/channels/{id}/subscribe`

**Description:** Toggle subscription status for a channel

**Example Response:**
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

---

### 6. Get User's Subscriptions

**Endpoint:** `GET /api/v1/channels/subscriptions/me`

**Description:** Get list of channels the user is subscribed to

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of channels with `is_subscribed: true`

---

### 7. Get Subscription Feed

**Endpoint:** `GET /api/v1/channels/feed/subscriptions`

**Description:** Get videos from subscribed channels (personalized feed)

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of videos from subscribed channels

---

## 📂 Category Endpoints

### 1. Get All Categories

**Endpoint:** `GET /api/v1/categories`

**Description:** Get all available categories

**Example Response:**
```json
{
  "success": true,
  "message": "Categories retrieved successfully",
  "data": [
    {
      "id": 1,
      "firebase_id": "category_firebase_id",
      "name": "Torah Lessons",
      "video_count": 1523
    },
    {
      "id": 2,
      "firebase_id": "category_firebase_id_2",
      "name": "Parsha",
      "video_count": 892
    }
  ]
}
```

---

### 2. Get Category by ID

**Endpoint:** `GET /api/v1/categories/{id}`

**Description:** Get detailed information about a specific category

**Example Response:**
```json
{
  "success": true,
  "message": "Category retrieved successfully",
  "data": {
    "id": 1,
    "firebase_id": "category_firebase_id",
    "name": "Torah Lessons",
    "video_count": 1523,
    "created_at": "2024-01-01T00:00:00Z"
  }
}
```

---

### 3. Get Category Videos

**Endpoint:** `GET /api/v1/categories/{id}/videos`

**Description:** Get videos in a specific category

**Query Parameters:**
- `per_page` (optional, default: 20, max: 50)
- `page` (optional, default: 1)

**Response:** Paginated list of videos

---

## ⚠️ Error Codes

| Error Code | HTTP Status | Description |
|------------|-------------|-------------|
| `UNAUTHORIZED` | 401 | Missing or invalid Firebase token |
| `INVALID_TOKEN` | 401 | Firebase token verification failed |
| `AUTH_ERROR` | 500 | Server error during authentication |
| `FORBIDDEN` | 403 | User doesn't have permission |
| `NOT_FOUND` | 404 | Resource not found |
| `VALIDATION_ERROR` | 422 | Request validation failed |
| `MISSING_QUERY` | 400 | Required query parameter missing |
| `ERROR` | 400 | Generic client error |
| `SERVER_ERROR` | 500 | Internal server error |

---

## 📱 Flutter Integration

### 1. Setup API Service

```dart
import 'package:dio/dio.dart';
import 'package:firebase_auth/firebase_auth.dart';

class ApiService {
  static const String baseUrl = 'https://your-domain.com/api/v1';
  final Dio _dio = Dio();

  ApiService() {
    _dio.options.baseUrl = baseUrl;
    _dio.options.connectTimeout = const Duration(seconds: 10);
    _dio.options.receiveTimeout = const Duration(seconds: 10);

    // Add Firebase token interceptor
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final user = FirebaseAuth.instance.currentUser;
        if (user != null) {
          final idToken = await user.getIdToken();
          options.headers['Authorization'] = 'Bearer $idToken';
        }
        options.headers['Accept'] = 'application/json';
        options.headers['Content-Type'] = 'application/json';
        return handler.next(options);
      },
      onError: (DioException e, handler) async {
        if (e.response?.statusCode == 401) {
          // Token expired, refresh and retry
          final user = FirebaseAuth.instance.currentUser;
          if (user != null) {
            await user.getIdToken(true); // Force refresh
            return handler.resolve(await _dio.fetch(e.requestOptions));
          }
        }
        return handler.next(e);
      },
    ));
  }

  Dio get dio => _dio;
}
```

### 2. Video Service Example

```dart
class VideoService {
  final ApiService _apiService;

  VideoService(this._apiService);

  Future<PaginatedResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success']) {
        return PaginatedResponse.fromJson(
          response.data,
          (json) => Video.fromJson(json),
        );
      } else {
        throw ApiException(
          response.data['message'],
          response.data['error'],
        );
      }
    } on DioException catch (e) {
      throw _handleDioError(e);
    }
  }

  Future<Video> getVideo(int id) async {
    final response = await _apiService.dio.get('/videos/$id');
    if (response.data['success']) {
      return Video.fromJson(response.data['data']);
    }
    throw ApiException(response.data['message'], response.data['error']);
  }

  Future<void> toggleLike(int videoId) async {
    await _apiService.dio.post('/videos/$videoId/like');
  }

  ApiException _handleDioError(DioException e) {
    if (e.response != null) {
      return ApiException(
        e.response!.data['message'] ?? 'An error occurred',
        e.response!.data['error'] ?? 'ERROR',
      );
    } else {
      return ApiException('Network error', 'NETWORK_ERROR');
    }
  }
}
```

### 3. Model Classes

```dart
class Video {
  final int id;
  final String? firebaseId;
  final String title;
  final String? description;
  final String thumbnailUrl;
  final String? videoUrl;
  final String? audioUrl;
  final int durationMs;
  final String formattedDuration;
  final int viewCount;
  final String formattedViews;
  final int likeCount;
  final int commentCount;
  final bool isAudioOnly;
  final DateTime? uploadTime;
  final bool isLiked;
  final Channel channel;

  Video({
    required this.id,
    this.firebaseId,
    required this.title,
    this.description,
    required this.thumbnailUrl,
    this.videoUrl,
    this.audioUrl,
    required this.durationMs,
    required this.formattedDuration,
    required this.viewCount,
    required this.formattedViews,
    required this.likeCount,
    required this.commentCount,
    required this.isAudioOnly,
    this.uploadTime,
    this.isLiked = false,
    required this.channel,
  });

  factory Video.fromJson(Map<String, dynamic> json) {
    return Video(
      id: json['id'],
      firebaseId: json['firebase_id'],
      title: json['title'],
      description: json['description'],
      thumbnailUrl: json['thumbnail_url'],
      videoUrl: json['video_url'],
      audioUrl: json['audio_url'],
      durationMs: json['duration_ms'],
      formattedDuration: json['formatted_duration'],
      viewCount: json['view_count'],
      formattedViews: json['formatted_views'],
      likeCount: json['like_count'],
      commentCount: json['comment_count'],
      isAudioOnly: json['is_audio_only'],
      uploadTime: json['upload_time'] != null
          ? DateTime.parse(json['upload_time'])
          : null,
      isLiked: json['is_liked'] ?? false,
      channel: Channel.fromJson(json['channel']),
    );
  }
}

class PaginatedResponse<T> {
  final List<T> data;
  final Pagination pagination;

  PaginatedResponse({
    required this.data,
    required this.pagination,
  });

  factory PaginatedResponse.fromJson(
    Map<String, dynamic> json,
    T Function(Map<String, dynamic>) fromJson,
  ) {
    return PaginatedResponse(
      data: (json['data'] as List).map((e) => fromJson(e)).toList(),
      pagination: Pagination.fromJson(json['pagination']),
    );
  }
}

class Pagination {
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;
  final bool hasMore;

  Pagination({
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
    required this.hasMore,
  });

  factory Pagination.fromJson(Map<String, dynamic> json) {
    return Pagination(
      currentPage: json['current_page'],
      perPage: json['per_page'],
      total: json['total'],
      lastPage: json['last_page'],
      hasMore: json['has_more'],
    );
  }
}
```

### 4. Usage in ViewModel

```dart
class HomeViewModel extends BaseModel {
  final VideoService _videoService;

  List<Video> _videos = [];
  List<Video> get videos => _videos;

  int _currentPage = 1;
  bool _hasMore = true;
  bool get hasMore => _hasMore;

  HomeViewModel(this._videoService);

  Future<void> loadVideos({bool refresh = false}) async {
    if (refresh) {
      _currentPage = 1;
      _videos.clear();
    }

    setBusy(true);

    try {
      final response = await _videoService.getHomeVideos(page: _currentPage);

      if (refresh) {
        _videos = response.data;
      } else {
        _videos.addAll(response.data);
      }

      _hasMore = response.pagination.hasMore;
      _currentPage++;

      notifyListeners();
    } catch (e) {
      setError(e.toString());
    } finally {
      setBusy(false);
    }
  }

  Future<void> toggleLike(int videoId) async {
    try {
      await _videoService.toggleLike(videoId);
      // Update local state
      final index = _videos.indexWhere((v) => v.id == videoId);
      if (index != -1) {
        _videos[index] = _videos[index].copyWith(
          isLiked: !_videos[index].isLiked,
          likeCount: _videos[index].isLiked
              ? _videos[index].likeCount - 1
              : _videos[index].likeCount + 1,
        );
        notifyListeners();
      }
    } catch (e) {
      setError(e.toString());
    }
  }
}
```

---

## 🚀 Testing the API

### Using cURL with a Real Firebase Token

```bash
# 1. Get token from Firebase (in Flutter app)
final token = await FirebaseAuth.instance.currentUser?.getIdToken();
print(token);

# 2. Use token in cURL
curl -H "Authorization: Bearer YOUR_REAL_TOKEN_HERE" \
  "https://your-domain.com/api/v1/videos?per_page=5"
```

### Using Postman

1. Create a new request
2. Set method and URL (e.g., `GET https://your-domain.com/api/v1/videos`)
3. Go to "Authorization" tab
4. Select "Bearer Token"
5. Paste your Firebase ID token
6. Send request

---

## 📊 Performance Notes

- **Response Time:** 100-300ms (database), 20-50ms (with Algolia)
- **Rate Limiting:** Not implemented yet (consider adding)
- **Caching:** Consider caching categories and channel lists
- **Pagination:** Always use pagination for large lists
- **Search:** Algolia provides fast search with typo-tolerance

---

## 🔄 Migration Notes

**For Flutter Developers:**

1. **Phase 1** (Current): Video, Channel, Category endpoints are ready
2. **Phase 2** (Next): Comments, User profile, Notifications
3. **Backward Compatibility**: Both Firebase and API can coexist during migration
4. **Feature Flags**: Use flags to gradually roll out API usage

**Recommended Migration Order:**

1. Start with **Home Feed** (GET /videos)
2. Then **Video Detail** (GET /videos/{id})
3. Then **Channel Pages** (GET /channels/{id} and /channels/{id}/videos)
4. Then **Search** (GET /videos/search, GET /channels/search)
5. Finally **User Actions** (likes, subscriptions, history)

---

## 📞 Support

For API issues or questions:
- Check Laravel logs: `php artisan pail`
- Check route list: `php artisan route:list --path=v1`
- Clear caches: `php artisan cache:clear && php artisan route:clear`

---

**Generated:** November 5, 2025
**Version:** 1.0.0
