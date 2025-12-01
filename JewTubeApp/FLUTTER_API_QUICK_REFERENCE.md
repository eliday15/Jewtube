# Flutter MySQL API - Quick Reference Guide

**Status**: Backend 100% MySQL, but NO mobile API exists yet  
**Date**: 2025-11-05

---

## Critical Finding

⚠️ **The Laravel backend has NO mobile API endpoints for Flutter to consume.**

All current routes either:
1. Return Blade HTML views (not JSON)
2. Serve admin panel only (not video platform)

**Bottom Line**: You need to build a complete RESTful API for the Flutter app.

---

## What EXISTS in MySQL

### ✅ Complete Database Schema

| Table | Records | Status | Purpose |
|-------|---------|--------|---------|
| `platform_users` | 2,168 | ✅ Ready | User accounts |
| `platform_channels` | 990 | ✅ Ready | Creator channels |
| `platform_videos` | 11,072 | ✅ Ready | Video content |
| `subscriptions` | 221 | ✅ Ready | User subscriptions |
| `video_likes` | 0 | ✅ Ready | Like/dislike tracking |
| `watch_history` | 0 | ✅ Ready | Watch history |
| `platform_comments` | 6 | ⚠️ Table exists but Firestore still in use |
| `comment_likes` | 0 | ✅ Ready | Comment likes |
| `categories` | - | ❌ Still in Firestore | Video categories |

---

### ✅ Complete Eloquent Models

All models ready with relationships:
- `PlatformUser` - Full auth integration
- `PlatformVideo` - With channel, comments, likes relationships
- `PlatformChannel` - With owner, videos, subscribers relationships
- `Subscription` - User-to-channel subscriptions
- `VideoLike` - Like/dislike tracking
- `WatchHistory` - Watch tracking
- `CommentLike` - Comment likes

**All models have compatibility methods** like `getTitle()`, `getChannelName()`, `getThumbNail()`, etc.

---

### ✅ Firebase Authentication Integration

**FirebaseUserProvider** handles:
1. Firebase ID token verification
2. Automatic user creation/lookup in MySQL
3. Firebase UID → MySQL user mapping

**Works with**:
- Google Sign-In
- Email/Password
- Apple Sign-In
- Any Firebase auth method

---

## What DOESN'T EXIST

### ❌ No Mobile API Routes

**Current `/api` routes are admin-only**:
```
/api/login              # Admin login (not platform)
/api/categories/*       # Admin category management
/api/courses/*          # Admin course management (not video platform)
/api/episodes/*         # Admin episodes (not video platform)
```

**None of these are for the video platform mobile app.**

---

### ❌ Web Routes Return HTML, Not JSON

All Platform routes return Blade views:
```
GET  /                  # Home page (HTML)
GET  /watch/{id}        # Video page (HTML)
GET  /channel/{id}      # Channel page (HTML)
GET  /search            # Search page (HTML)
```

**Exception**: A few endpoints DO return JSON:
```
POST /subscribe/{id}            # ✅ Returns JSON
POST /unsubscribe/{id}          # ✅ Returns JSON
POST /like/{id}                 # ✅ Returns JSON
POST /dislike/{id}              # ✅ Returns JSON
GET  /api/notifications         # ✅ Returns JSON
GET  /api/notifications/unread-count  # ✅ Returns JSON
```

These can be reused, but need to be organized under `/api/v1/`.

---

## What You Need to Build

### Step 1: Create API Authentication Middleware

**Create**: `app/Http/Middleware/FirebaseTokenAuth.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use App\Models\PlatformUser;

class FirebaseTokenAuth
{
    protected $firebaseAuth;

    public function __construct(FirebaseAuth $firebaseAuth)
    {
        $this->firebaseAuth = $firebaseAuth;
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['success' => false, 'message' => 'No token provided'], 401);
        }

        try {
            $verifiedIdToken = $this->firebaseAuth->verifyIdToken($token);
            $uid = $verifiedIdToken->claims()->get('sub');

            // Find or create user in MySQL
            $user = PlatformUser::where('firebase_uid', $uid)->first();
            
            if (!$user) {
                $firebaseUser = $this->firebaseAuth->getUser($uid);
                $user = PlatformUser::create([
                    'firebase_uid' => $uid,
                    'email' => $firebaseUser->email,
                    'display_name' => $firebaseUser->displayName ?? $firebaseUser->email,
                    'photo_url' => $firebaseUser->photoUrl,
                ]);
            }

            // Set authenticated user
            $request->merge(['authenticated_user' => $user]);
            auth()->setUser($user);

            return $next($request);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }
    }
}
```

**Register in** `app/Http/Kernel.php`:
```php
protected $middlewareAliases = [
    'firebase.token' => \App\Http\Middleware\FirebaseTokenAuth::class,
];
```

---

### Step 2: Create API Routes

**Add to** `/routes/api.php`:

```php
<?php

use App\Http\Controllers\Api\V1\VideoController;
use App\Http\Controllers\Api\V1\ChannelController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\SubscriptionController;

Route::prefix('v1')->group(function () {
    
    // Public endpoints (no auth)
    Route::get('/videos/{id}', [VideoController::class, 'show']);
    Route::get('/channels/{id}', [ChannelController::class, 'show']);
    Route::get('/search', [SearchController::class, 'search']);
    Route::get('/trending', [HomeController::class, 'trending']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}/videos', [CategoryController::class, 'videos']);
    
    // Protected endpoints (require Firebase token)
    Route::middleware(['firebase.token'])->group(function () {
        
        // Home feed
        Route::get('/home', [HomeController::class, 'index']);
        Route::get('/home/videos', [HomeController::class, 'videos']);
        
        // Video actions
        Route::post('/videos/{id}/view', [VideoController::class, 'incrementView']);
        Route::post('/videos/{id}/like', [VideoController::class, 'like']);
        Route::post('/videos/{id}/dislike', [VideoController::class, 'dislike']);
        Route::get('/videos/{id}/related', [VideoController::class, 'related']);
        Route::get('/videos/{id}/comments', [VideoController::class, 'comments']);
        Route::post('/videos/{id}/comments', [VideoController::class, 'postComment']);
        
        // Channel actions
        Route::get('/channels/{id}/videos', [ChannelController::class, 'videos']);
        Route::post('/channels/{id}/subscribe', [SubscriptionController::class, 'subscribe']);
        Route::post('/channels/{id}/unsubscribe', [SubscriptionController::class, 'unsubscribe']);
        
        // Subscriptions
        Route::get('/subscriptions', [SubscriptionController::class, 'feed']);
        Route::get('/subscriptions/channels', [SubscriptionController::class, 'channels']);
        
        // User profile
        Route::get('/profile', [UserController::class, 'show']);
        Route::put('/profile', [UserController::class, 'update']);
        Route::get('/profile/videos', [UserController::class, 'videos']);
        Route::delete('/profile', [UserController::class, 'delete']);
        
        // Watch history
        Route::post('/history', [UserController::class, 'addToHistory']);
        Route::get('/history', [UserController::class, 'history']);
        
        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        
        // Comments
        Route::delete('/comments/{id}', [CommentController::class, 'destroy']);
        Route::post('/comments/{id}/like', [CommentController::class, 'like']);
        Route::post('/comments/{id}/dislike', [CommentController::class, 'dislike']);
        
        // Upload
        Route::post('/upload/init', [UploadController::class, 'initialize']);
        Route::post('/upload/complete', [UploadController::class, 'complete']);
    });
});
```

---

### Step 3: Create API Controllers

**Create**: `app/Http/Controllers/Api/V1/VideoController.php`

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    /**
     * Get video details
     * GET /api/v1/videos/{id}
     */
    public function show($id)
    {
        try {
            // Support both MySQL ID and Firebase ID
            $video = is_numeric($id)
                ? PlatformVideo::with('channel')->findOrFail($id)
                : PlatformVideo::with('channel')->where('firebase_id', $id)->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $video->id,
                    'firebase_id' => $video->firebase_id,
                    'title' => $video->getTitle(),
                    'description' => $video->description,
                    'video_url' => $video->getVideoUrl(),
                    'audio_url' => $video->getAudioUrl(),
                    'thumbnail_url' => $video->getThumbNail(),
                    'duration_ms' => $video->duration_ms,
                    'is_audio_only' => $video->is_audio_only,
                    'view_count' => $video->getViews(),
                    'like_count' => $video->like_count,
                    'dislike_count' => $video->dislike_count,
                    'comment_count' => $video->comment_count,
                    'upload_time' => $video->upload_time->toIso8601String(),
                    'channel' => [
                        'id' => $video->channel->id,
                        'name' => $video->channel->getChannelName(),
                        'profile_url' => $video->channel->getProfileImageUrl(),
                        'subscriber_count' => $video->channel->getSubscriberCount(),
                        'is_verified' => $video->channel->isVerified(),
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Video not found'
            ], 404);
        }
    }

    /**
     * Increment view count
     * POST /api/v1/videos/{id}/view
     */
    public function incrementView($id)
    {
        try {
            $video = PlatformVideo::findOrFail($id);
            $video->increment('view_count');

            return response()->json([
                'success' => true,
                'view_count' => $video->view_count
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to increment view'
            ], 500);
        }
    }

    /**
     * Like video
     * POST /api/v1/videos/{id}/like
     */
    public function like($id)
    {
        // Copy logic from Platform\VideoController::like()
        // Already returns JSON - just adapt for API
    }

    /**
     * Get related videos
     * GET /api/v1/videos/{id}/related
     */
    public function related($id)
    {
        try {
            $video = PlatformVideo::findOrFail($id);

            $relatedVideos = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('category_id', $video->category_id)
                ->where('id', '!=', $video->id)
                ->inRandomOrder()
                ->limit(10)
                ->get();

            return response()->json([
                'success' => true,
                'data' => $relatedVideos->map(function($v) {
                    return [
                        'id' => $v->id,
                        'title' => $v->getTitle(),
                        'thumbnail_url' => $v->getThumbNail(),
                        'duration_ms' => $v->duration_ms,
                        'view_count' => $v->getViews(),
                        'upload_time' => $v->upload_time->toIso8601String(),
                        'channel' => [
                            'id' => $v->channel->id,
                            'name' => $v->channel->getChannelName(),
                            'profile_url' => $v->channel->getProfileImageUrl(),
                        ],
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch related videos'
            ], 500);
        }
    }
}
```

**Similar pattern** for:
- `ChannelController`
- `HomeController`
- `SearchController`
- `UserController`
- `SubscriptionController`

---

### Step 4: Response Format Standard

All API responses should follow this structure:

**Success Response**:
```json
{
    "success": true,
    "data": {
        // Response data
    },
    "message": "Optional message"
}
```

**Success with Pagination**:
```json
{
    "success": true,
    "data": [...],
    "pagination": {
        "current_page": 1,
        "last_page": 10,
        "per_page": 20,
        "total": 195,
        "has_more": true
    }
}
```

**Error Response**:
```json
{
    "success": false,
    "message": "Error description",
    "code": "ERROR_CODE"
}
```

---

## Flutter Integration

### 1. Create API Service

```dart
// lib/core/services/mysql_api_service.dart
import 'package:http/http.dart' as http;
import 'package:firebase_auth/firebase_auth.dart';
import 'dart:convert';

class MySQLApiService {
  static const String baseUrl = 'https://your-domain.com/api/v1';
  
  // Get Firebase ID token
  Future<String> _getToken() async {
    final user = FirebaseAuth.instance.currentUser;
    if (user == null) throw Exception('Not authenticated');
    return await user.getIdToken() ?? '';
  }
  
  // Get video details
  Future<Map<String, dynamic>> getVideo(String id) async {
    final token = await _getToken();
    
    final response = await http.get(
      Uri.parse('$baseUrl/videos/$id'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      },
    );
    
    if (response.statusCode == 200) {
      return json.decode(response.body);
    } else {
      throw Exception('Failed to load video');
    }
  }
  
  // Get home feed
  Future<Map<String, dynamic>> getHomeFeed({int page = 1}) async {
    final token = await _getToken();
    
    final response = await http.get(
      Uri.parse('$baseUrl/home/videos?page=$page'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      },
    );
    
    if (response.statusCode == 200) {
      return json.decode(response.body);
    } else {
      throw Exception('Failed to load feed');
    }
  }
  
  // Like video
  Future<Map<String, dynamic>> likeVideo(int videoId) async {
    final token = await _getToken();
    
    final response = await http.post(
      Uri.parse('$baseUrl/videos/$videoId/like'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      },
    );
    
    if (response.statusCode == 200) {
      return json.decode(response.body);
    } else {
      throw Exception('Failed to like video');
    }
  }
  
  // Subscribe to channel
  Future<Map<String, dynamic>> subscribeToChannel(int channelId) async {
    final token = await _getToken();
    
    final response = await http.post(
      Uri.parse('$baseUrl/channels/$channelId/subscribe'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      },
    );
    
    if (response.statusCode == 200) {
      return json.decode(response.body);
    } else {
      throw Exception('Failed to subscribe');
    }
  }
}
```

---

### 2. Update Models

```dart
// lib/core/models/video.dart
class Video {
  final String id;
  final String title;
  final String description;
  final String videoUrl;
  final String? audioUrl;
  final String thumbnailUrl;
  final int durationMs;
  final bool isAudioOnly;
  final int viewCount;
  final int likeCount;
  final int dislikeCount;
  final DateTime uploadTime;
  final Channel channel;
  
  // From API JSON response
  factory Video.fromJson(Map<String, dynamic> json) {
    return Video(
      id: json['id'].toString(),
      title: json['title'],
      description: json['description'],
      videoUrl: json['video_url'],
      audioUrl: json['audio_url'],
      thumbnailUrl: json['thumbnail_url'],
      durationMs: json['duration_ms'],
      isAudioOnly: json['is_audio_only'],
      viewCount: json['view_count'],
      likeCount: json['like_count'],
      dislikeCount: json['dislike_count'],
      uploadTime: DateTime.parse(json['upload_time']),
      channel: Channel.fromJson(json['channel']),
    );
  }
  
  // Keep existing Firestore method for backward compatibility
  factory Video.fromFirestore(DocumentSnapshot doc) {
    // ... existing code
  }
}
```

---

### 3. Update ViewModel

```dart
// lib/core/viewmodels/home_viewmodel.dart
import 'package:jewtube/core/services/mysql_api_service.dart';

class HomeViewModel extends ChangeNotifier {
  final MySQLApiService _apiService = MySQLApiService();
  
  List<Video> _videos = [];
  bool _isLoading = false;
  int _currentPage = 1;
  bool _hasMore = true;
  
  List<Video> get videos => _videos;
  bool get isLoading => _isLoading;
  bool get hasMore => _hasMore;
  
  Future<void> loadVideos({bool refresh = false}) async {
    if (_isLoading) return;
    if (refresh) {
      _currentPage = 1;
      _videos = [];
    }
    
    _isLoading = true;
    notifyListeners();
    
    try {
      final response = await _apiService.getHomeFeed(page: _currentPage);
      
      if (response['success']) {
        final List<dynamic> data = response['data'];
        final newVideos = data.map((json) => Video.fromJson(json)).toList();
        
        _videos.addAll(newVideos);
        _hasMore = response['pagination']['has_more'];
        _currentPage++;
      }
    } catch (e) {
      print('Error loading videos: $e');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
```

---

## Testing the API

### Using Postman/Insomnia

1. **Get Firebase ID Token** (from Flutter app debug console or Firebase Auth SDK)

2. **Test Authentication**:
```
GET https://your-domain.com/api/v1/home
Headers:
  Authorization: Bearer {firebase-id-token}
  Content-Type: application/json
```

3. **Test Video Details**:
```
GET https://your-domain.com/api/v1/videos/1
Headers:
  Authorization: Bearer {firebase-id-token}
```

4. **Test Subscribe**:
```
POST https://your-domain.com/api/v1/channels/5/subscribe
Headers:
  Authorization: Bearer {firebase-id-token}
```

---

## Summary

### ✅ What's Ready
- MySQL database with 14,457 records
- Complete Eloquent models with relationships
- Firebase authentication integration
- Performance optimized (20-50x faster than Firestore)

### ❌ What's Missing
- Mobile API endpoints (all need to be created)
- API authentication middleware
- JSON response controllers
- API documentation

### 📋 Action Plan
1. Create Firebase token middleware
2. Build API controllers for each feature
3. Add routes under `/api/v1/`
4. Test with Postman
5. Integrate with Flutter app
6. Gradual rollout with feature flags

**Estimated Time**: 2-3 weeks for backend, 2-3 weeks for Flutter integration

---

**Need Help?** Check the full analysis in `FLUTTER_MYSQL_API_ANALYSIS.md`
