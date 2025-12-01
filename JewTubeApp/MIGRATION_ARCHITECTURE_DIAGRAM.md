# Firebase to Laravel Migration - Architecture Diagrams

**Visual guide to the migration architecture**

---

## Current Architecture (Before Migration)

```
┌─────────────────────────────────────────────────────────────┐
│                     Flutter Mobile App                       │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │  Screens/    │  │  ViewModels  │  │   Models     │     │
│  │    UI        │──│  (Provider)  │──│  (16 models) │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│                           │                                  │
│                           │                                  │
│                    ┌──────▼─────────┐                       │
│                    │ FirestoreService│                       │
│                    │  (1,118 lines) │                       │
│                    │  48 methods    │                       │
│                    └──────┬─────────┘                       │
└─────────────────────────│─────────────────────────────────┘
                           │
                           │ Direct Firestore SDK calls
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                   Firebase Firestore                         │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │ all_videos   │  │  channels    │  │    users     │     │
│  │ (thousands)  │  │ (hundreds)   │  │ (thousands)  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │  categories  │  │   comments   │  │    report    │     │
│  │   (20-50)    │  │ (thousands)  │  │  (hundreds)  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│                                                              │
│  Features Used:                                              │
│  • Real-time listeners (.snapshots())                        │
│  • Transactions (runTransaction)                             │
│  • Batch writes (WriteBatch)                                 │
│  • Array operations (arrayUnion/Remove)                      │
│  • Embedded documents                                        │
│  • Complex queries (where + whereIn + orderBy)              │
└──────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────┐
│                     Laravel Admin Panel                       │
│                     (reads Firebase via                       │
│                      FirebaseModel base class)                │
└──────────────────────────────────────────────────────────────┘
```

**Problems:**
- ❌ Heavy Firebase costs at scale
- ❌ 1,118-line God object service
- ❌ No abstraction layer
- ❌ Limited admin panel capabilities
- ❌ Difficult to test
- ❌ Firebase-specific features lock-in

---

## Target Architecture (After Migration)

```
┌─────────────────────────────────────────────────────────────┐
│                     Flutter Mobile App                       │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │  Screens/    │  │  ViewModels  │  │   Models     │     │
│  │    UI        │──│  (Provider)  │──│  (16 models) │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│                           │                                  │
│                    ┌──────▼─────────┐                       │
│                    │   ApiService   │                       │
│                    │  (New Layer)   │                       │
│                    └────────┬───────┘                       │
│                           │                                  │
│  ┌────────────────────────┴───────────────────────┐        │
│  │                                                  │        │
│  │  ┌──────────┐ ┌──────────┐ ┌──────────┐       │        │
│  │  │VideoApi  │ │ChannelApi│ │ UserApi  │ ...   │        │
│  │  └──────────┘ └──────────┘ └──────────┘       │        │
│  └──────────────────────────────────────────────┘        │
│                           │                                  │
│  ┌────────────────────────▼──────────────────────┐        │
│  │         Firebase Auth (Login only)             │        │
│  │         + FCM (Push Notifications)             │        │
│  └────────────────────────────────────────────────┘        │
└──────────────────────────│───────────────────────────────┘
                            │
                            │ HTTPS REST API
                            │ (Sanctum Token Auth)
                            │
┌───────────────────────────▼──────────────────────────────────┐
│                    Laravel Backend API                        │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐│
│  │                    API Layer                             ││
│  │  ┌─────────────────────────────────────────────────┐   ││
│  │  │  VideoController │ ChannelController │ ...      │   ││
│  │  └─────────────────────────────────────────────────┘   ││
│  │  ┌─────────────────────────────────────────────────┐   ││
│  │  │  VideoService │ ChannelService │ UserService     │   ││
│  │  └─────────────────────────────────────────────────┘   ││
│  └─────────────────────────────────────────────────────────┘│
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐│
│  │                   Eloquent Models                        ││
│  │  Video │ Channel │ PlatformUser │ Comment │ Report      ││
│  └─────────────────────────────────────────────────────────┘│
│                            │                                  │
│  ┌─────────────────────────▼─────────────────────────────┐ │
│  │                   MySQL Database                        │ │
│  │  ┌──────────┐ ┌──────────┐ ┌──────────┐              │ │
│  │  │ videos   │ │ channels │ │  users   │              │ │
│  │  └──────────┘ └──────────┘ └──────────┘              │ │
│  │  ┌──────────┐ ┌──────────┐ ┌──────────┐              │ │
│  │  │categories│ │ comments │ │ reports  │              │ │
│  │  └──────────┘ └──────────┘ └──────────┘              │ │
│  │  ┌──────────────────────────────────────┐            │ │
│  │  │ Junction Tables:                      │            │ │
│  │  │ - subscriptions (user_id, channel_id) │            │ │
│  │  │ - watch_history (user_id, video_id)   │            │ │
│  │  └──────────────────────────────────────┘            │ │
│  └───────────────────────────────────────────────────────┘ │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐│
│  │                   Redis Cache                            ││
│  │  - Popular videos                                        ││
│  │  - Channel data                                          ││
│  │  - User sessions                                         ││
│  └─────────────────────────────────────────────────────────┘│
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐│
│  │              Queue System (Laravel Horizon)              ││
│  │  - Video processing jobs                                 ││
│  │  - Notification sending                                  ││
│  │  - Data sync jobs                                        ││
│  └─────────────────────────────────────────────────────────┘│
└───────────────────────────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────┐
│                     Laravel Admin Panel                        │
│              (Full CRUD on MySQL database)                     │
└───────────────────────────────────────────────────────────────┘
```

**Benefits:**
- ✅ 60-70% cost reduction
- ✅ Clean service architecture
- ✅ Full database control
- ✅ Better admin panel integration
- ✅ Easier to test
- ✅ No vendor lock-in

---

## Migration Path - Phase by Phase

### Phase 1: Foundation (2 weeks)

```
┌─────────────────────────────────────────┐
│         Flutter App (No Changes)         │
│                  ↓                       │
│          Firebase Firestore              │
└─────────────────────────────────────────┘

┌─────────────────────────────────────────┐
│          Laravel Backend                 │
│  - Create new models                     │
│  - Create migrations                     │
│  - Setup Sanctum auth                    │
│  - Build API structure                   │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │      MySQL Database             │   │
│  │      (Empty, ready)             │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘

Data Migration Script:
Firebase → MySQL (copy all data)
```

---

### Phase 2: Read APIs (3 weeks)

```
┌─────────────────────────────────────────┐
│         Flutter App                      │
│  ┌─────────────────────────────────┐   │
│  │  FeatureFlags.useApiForVideos   │   │
│  │  = true (50% rollout)           │   │
│  └─────────────────────────────────┘   │
│                                          │
│       ┌────────────┬────────────┐       │
│       │            │            │       │
│       ▼            ▼            │       │
│  ┌────────┐  ┌─────────┐      │       │
│  │ ApiSvc │  │Firestore│      │       │
│  │(Reads) │  │(Writes) │      │       │
│  └────┬───┘  └────┬────┘      │       │
└───────│───────────│───────────────────┘
        │           │
        │           ▼
        │    Firebase Firestore
        │    (Still receives writes)
        │
        ▼
┌─────────────────────────────────────────┐
│          Laravel API                     │
│  GET /api/videos                         │
│  GET /api/channels                       │
│  GET /api/users/me                       │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │      MySQL Database             │   │
│  │      (Read-only for now)        │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘

Dual-Read Mode:
- 50% traffic to API
- 50% traffic to Firebase
- Compare responses for validation
```

---

### Phase 3: Write APIs (3 weeks)

```
┌─────────────────────────────────────────┐
│         Flutter App                      │
│  ┌─────────────────────────────────┐   │
│  │  FeatureFlags.useApiForAll      │   │
│  │  = true (75% rollout)           │   │
│  └─────────────────────────────────┘   │
│                                          │
│            ┌──────────┐                 │
│            │          │                 │
│            ▼          ▼                 │
│       ┌────────┐ ┌─────────┐           │
│       │ ApiSvc │ │Firestore│           │
│       │(R + W) │ │(Backup) │           │
│       └────┬───┘ └────┬────┘           │
└────────────│──────────│─────────────────┘
             │          │
             │          ▼
             │   Firebase Firestore
             │   (Receives backup writes)
             │
             ▼
┌─────────────────────────────────────────┐
│          Laravel API                     │
│  POST /api/videos/{id}/views             │
│  POST /api/channels/{id}/subscribe       │
│  POST /api/comments                      │
│  PUT  /api/videos/{id}                   │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │      MySQL Database             │   │
│  │      (Primary storage)          │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘

Dual-Write Mode:
- Write to Laravel (primary)
- Write to Firebase (backup)
- Monitor for inconsistencies
```

---

### Phase 4: Real-Time (2 weeks)

**Option A: Polling**

```
┌─────────────────────────────────────────┐
│         Flutter App                      │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │  Polling Service                │   │
│  │  - Comments: every 10s          │   │
│  │  - Notifications: every 30s     │   │
│  │  - Downloads: every 2s          │   │
│  └────────────┬────────────────────┘   │
└───────────────│─────────────────────────┘
                │
                │ HTTP polling requests
                │
                ▼
┌─────────────────────────────────────────┐
│          Laravel API                     │
│  GET /api/videos/{id}/comments?after=X   │
│  GET /api/notifications?since=Y          │
└─────────────────────────────────────────┘
```

**Option B: WebSockets (Better UX)**

```
┌─────────────────────────────────────────┐
│         Flutter App                      │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │  WebSocket Client               │   │
│  │  - Subscribe to channels        │   │
│  │  - Receive real-time events     │   │
│  └────────────┬────────────────────┘   │
└───────────────│─────────────────────────┘
                │
                │ WebSocket connection
                │
                ▼
┌─────────────────────────────────────────┐
│      Laravel WebSocket Server            │
│      (Soketi / Laravel WebSockets)       │
│                                          │
│  Channels:                               │
│  - video.{id}.comments                   │
│  - user.{id}.notifications               │
│  - download.{id}.progress                │
└─────────────────────────────────────────┘
```

---

### Phase 5: Firebase Deprecation (1 week)

```
┌─────────────────────────────────────────┐
│         Flutter App                      │
│  ┌─────────────────────────────────┐   │
│  │  Remove:                        │   │
│  │  ❌ cloud_firestore package    │   │
│  │  ❌ FirestoreService class     │   │
│  │  ❌ Feature flags              │   │
│  │                                 │   │
│  │  Keep:                          │   │
│  │  ✅ Firebase Auth              │   │
│  │  ✅ FCM (notifications)        │   │
│  └─────────────────────────────────┘   │
│                                          │
│            ┌──────────┐                 │
│            │          │                 │
│            ▼          ▼                 │
│       ┌────────┐ ┌─────────┐           │
│       │ ApiSvc │ │  Auth   │           │
│       │(100%)  │ │  + FCM  │           │
│       └────┬───┘ └─────────┘           │
└────────────│─────────────────────────────┘
             │
             │ 100% API traffic
             │
             ▼
┌─────────────────────────────────────────┐
│          Laravel Backend                 │
│  All endpoints active                    │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │      MySQL Database             │   │
│  │      (Primary & only storage)   │   │
│  └─────────────────────────────────┘   │
│                                          │
│  ┌─────────────────────────────────┐   │
│  │      Redis Cache                │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘

Firebase Firestore:
❌ Shut down (optional: archive data)
```

---

## Data Flow Comparison

### Before: Video View Count

```
User watches video
       ↓
Flutter increments local counter
       ↓
FirestoreService.increaseViewCountInFirestore()
       ↓
Firestore: videos.doc(id).update({
  views: FieldValue.increment(1)
})
       ↓
Real-time listener updates UI
```

### After: Video View Count

```
User watches video
       ↓
Flutter sends API request
       ↓
ApiService.incrementViews(videoId)
       ↓
POST /api/videos/{id}/views
       ↓
Laravel: Video::find(id)->increment('views')
       ↓
MySQL: UPDATE videos SET views = views + 1
       ↓
Response: { "views": 1234 }
       ↓
Flutter updates UI
```

---

### Before: Subscribe to Channel

```
User clicks subscribe
       ↓
FirestoreService.subscribeToChannel()
       ↓
Firestore Transaction:
  1. users.doc(uid).update({
       subscribedTo: arrayUnion([channelId])
     })
  2. channels.doc(channelId).update({
       subscriberlist: arrayUnion([userId])
     })
       ↓
Real-time listener updates subscriber count
```

### After: Subscribe to Channel

```
User clicks subscribe
       ↓
ApiService.subscribeToChannel(channelId)
       ↓
POST /api/channels/{id}/subscribe
       ↓
Laravel DB::transaction():
  1. Subscription::create([
       'user_id' => $userId,
       'channel_id' => $channelId
     ])
  2. Channel::find($channelId)->increment('subscribers_count')
       ↓
Response: { "subscribed": true, "count": 1234 }
       ↓
Flutter updates UI
```

---

## Authentication Flow Diagram

### Before (Firebase Only)

```
┌────────────┐
│ Flutter App│
└─────┬──────┘
      │
      │ 1. signInWithEmailAndPassword()
      ▼
┌──────────────────┐
│  Firebase Auth   │
└────────┬─────────┘
         │
         │ 2. Returns Firebase User + UID
         ▼
┌────────────────────┐
│   Flutter App      │
│   (saves UID)      │
└────────┬───────────┘
         │
         │ 3. All Firestore queries use UID
         ▼
┌──────────────────────┐
│  Firestore Database  │
└──────────────────────┘
```

### After (Hybrid Auth)

```
┌────────────┐
│ Flutter App│
└─────┬──────┘
      │
      │ 1. signInWithEmailAndPassword()
      ▼
┌──────────────────┐
│  Firebase Auth   │
└────────┬─────────┘
         │
         │ 2. Returns Firebase User + ID Token
         ▼
┌────────────────────┐
│   Flutter App      │
│   (gets ID token)  │
└────────┬───────────┘
         │
         │ 3. POST /api/auth/firebase
         │    { token: "firebase_id_token" }
         ▼
┌──────────────────────────────────┐
│     Laravel Backend              │
│  1. Verify token with Firebase   │
│  2. Find/Create user             │
│  3. Issue Sanctum token          │
└────────┬─────────────────────────┘
         │
         │ 4. Returns Sanctum token
         ▼
┌────────────────────┐
│   Flutter App      │
│   (saves token)    │
└────────┬───────────┘
         │
         │ 5. All API requests use Sanctum token
         │    Authorization: Bearer {token}
         ▼
┌──────────────────────┐
│   Laravel API        │
│   (authenticates     │
│    via Sanctum)      │
└──────────┬───────────┘
           │
           ▼
┌──────────────────────┐
│   MySQL Database     │
└──────────────────────┘
```

---

## Database Schema Evolution

### Firebase Collections (Embedded/Denormalized)

```
users/{userId} {
  firstname: "John"
  lastname: "Doe"
  subscribedTo: ["channel1", "channel2"]  // Array
  recentWatchVideos: [                    // Embedded objects
    {
      videoId: "vid1",
      title: "Video 1",
      channelId: "chan1",
      channelName: "Channel 1"
    },
    ...
  ]
}

channels/{channelId} {
  channelName: "My Channel"
  subscriberlist: ["user1", "user2"]      // Array
  recentVideosList: [                     // Embedded objects
    {
      videoId: "vid1",
      title: "Video 1",
      ...
    }
  ]
}
```

### MySQL Tables (Normalized)

```sql
-- Users table
users (
  id BIGINT PRIMARY KEY,
  firebase_uid VARCHAR(128) UNIQUE,
  firstname VARCHAR(100),
  lastname VARCHAR(100),
  email VARCHAR(255),
  created_at TIMESTAMP,
  updated_at TIMESTAMP
)

-- Channels table
channels (
  id VARCHAR(50) PRIMARY KEY,
  channel_name VARCHAR(255),
  owner_id BIGINT,
  profile_url TEXT,
  subscribers_count INT DEFAULT 0,
  videos_count INT DEFAULT 0,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id)
)

-- Subscriptions junction table
subscriptions (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT,
  channel_id VARCHAR(50),
  subscribed_at TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (channel_id) REFERENCES channels(id),
  UNIQUE(user_id, channel_id)
)

-- Watch history table
watch_history (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT,
  video_id VARCHAR(50),
  watched_at TIMESTAMP,
  watch_duration INT,
  completed BOOLEAN DEFAULT false,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (video_id) REFERENCES videos(id)
)
```

---

## Rollback Strategy Diagram

### If Migration Fails at Phase 3

```
Current State:
┌────────────────────────────────┐
│      Flutter App               │
│  - 75% using API               │
│  - 25% using Firebase          │
└────────────────────────────────┘

Rollback Steps:

1. Change Feature Flag
┌────────────────────────────────┐
│  FeatureFlags.useApi = false   │
└────────────────────────────────┘
         ↓
2. App reverts to Firebase
┌────────────────────────────────┐
│      Flutter App               │
│  - 100% using Firebase         │
└────────────────────────────────┘
         ↓
3. Firebase still has all data
┌────────────────────────────────┐
│   Firebase Firestore           │
│   (still receiving writes)     │
└────────────────────────────────┘

Total downtime: < 5 minutes
```

---

**Document Version:** 1.0  
**Last Updated:** 2025-10-30
