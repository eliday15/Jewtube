# Recent Channels & Videos - Data Flow Diagram

## Request Flow for Recent Videos

```
Browser Request
    |
    v
Route: /api/videos/recent?limit=12&page=1
    |
    v
VideoController::recent()
    |
    +---> Cache Check (recent:videos:limit:12:page:1)
    |     |
    |     +--> Cache HIT: Return cached data
    |     |
    |     +--> Cache MISS: Execute query
    |           |
    |           v
    |           Firebase::getDocuments('all_videos')
    |           |
    |           +---> [Fetch batches of 300 docs]
    |           |     (Multiple API calls with pagination)
    |           |
    |           +---> Convert Firestore format to PHP
    |                 (timestamps, arrays, etc.)
    |           |
    |           v
    |           Video::visible()
    |           |
    |           +---> Filter: isApproved == true
    |           +---> Filter: isPrivate == false
    |           +---> Filter: isDeleted == false
    |           |
    |           v
    |           Return Collection[Video]
    |           |
    |           v
    |           Sort by uploadTime DESC
    |           |
    |           +---> Extract timestamp from each video
    |           +---> Use getUploadTimeCarbon() for conversion
    |           +---> Compare timestamps
    |           |
    |           v
    |           Slice for pagination
    |           |
    |           +---> ($page - 1) * $perPage offset
    |           +---> Take $perPage items
    |           |
    |           v
    |           Batch fetch Channels
    |           |
    |           +---> Extract all channelID from videos
    |           +---> Channel::whereIn('id', $channelIds)
    |           +---> Returns Channel[Collection]
    |           |
    |           v
    |           Cache result for 5 minutes
    |           |
    |           +---> ['items' => videos, 'channels' => channels]
    |
    v
Create LengthAwarePaginator
    |
    v
Return JSON/View
    |
    v
Browser receives paginated recent videos
```

## Data Model Relationships

```
┌─────────────────────────┐
│      Video              │
├─────────────────────────┤
│ id (Document ID)        │
│ videoTitle              │
│ uploadTime ☆ (KEY)      │
│ uploadTimestamp (legacy)│
│ channelID ──────────┐   │
│ views               │   │
│ category            │   │
│ thumbNail           │   │
│ isPublic            │   │
│ isMp4               │   │
│ videoduration       │   │
└─────────────────────────┘
                          │
                          │ Foreign Key
                          │
                          v
┌─────────────────────────────────┐
│      Channel                    │
├─────────────────────────────────┤
│ id (Document ID)                │
│ channelname                     │
│ createdAt                       │
│ approvedAt                      │
│ recentUploadTime ☆ (KEY)        │
│ status ('approved', etc)        │
│ owner ─────────────────┐        │
│ subscriberlist         │        │
│ fakeSubscribers        │        │
│ profileurl             │        │
│ description            │        │
└─────────────────────────────────┘
         ^
         │ Foreign Key
         │
┌─────────────────────────┐
│   NormalUser            │
├─────────────────────────┤
│ id (Document ID)        │
│ email                   │
│ displayName             │
│ createdAt               │
│ photoURL                │
│ subscribedTo (array)    │
│ watchHistory (array)    │
└─────────────────────────┘

☆ = Key fields for "recent" functionality
```

## Firestore Collection Structure

```
Firestore Database
│
├── all_videos (1000+ documents)
│   ├── video_001
│   │   ├── videoTitle: "Torah Study"
│   │   ├── uploadTime: 2024-10-15T10:30:00Z
│   │   ├── channelID: "channel_123"
│   │   ├── views: 250
│   │   ├── isPublic: true
│   │   └── ...
│   │
│   ├── video_002
│   │   ├── videoTitle: "Jewish History"
│   │   ├── uploadTime: 2024-10-14T14:20:00Z
│   │   ├── channelID: "channel_456"
│   │   └── ...
│   │
│   └── video_NNN
│       └── ...
│
├── channels (100+ documents)
│   ├── channel_123
│   │   ├── channelname: "Torah Center"
│   │   ├── createdAt: 2024-09-01T00:00:00Z
│   │   ├── recentUploadTime: 2024-10-15T10:30:00Z
│   │   ├── status: "approved"
│   │   ├── subscriberlist: [uid1, uid2, ...]
│   │   └── ...
│   │
│   ├── channel_456
│   │   ├── channelname: "History Channel"
│   │   ├── createdAt: 2024-08-15T00:00:00Z
│   │   ├── recentUploadTime: 2024-10-14T14:20:00Z
│   │   ├── status: "approved"
│   │   └── ...
│   │
│   └── channel_NNN
│       └── ...
│
└── users (10000+ documents)
    ├── user_001
    │   ├── displayName: "John Doe"
    │   ├── email: "john@example.com"
    │   ├── subscribedTo: [channel_123, channel_456, ...]
    │   └── ...
    │
    └── user_NNN
        └── ...
```

## Cache Layer Architecture

```
Request
   |
   v
┌─────────────────────────────┐
│  Laravel Cache Store        │
├─────────────────────────────┤
│ (File, Redis, Database)     │
│                             │
│ Key: recent:videos:limit:12:page:1
│ TTL: 300 seconds (5 min)    │
│ Value: {                    │
│   items: [Video, Video, ...],
│   total: 1250,              │
│   channels: {               │
│     channel_123: Channel,   │
│     channel_456: Channel    │
│   }                         │
│ }                           │
│                             │
│ Key: recent:channels:limit:12:page:1
│ TTL: 300 seconds (5 min)    │
│ Value: {                    │
│   items: [Channel, ...],    │
│   total: 127                │
│ }                           │
│                             │
└─────────────────────────────┘
```

## Query Execution Timeline

### Scenario 1: Cache Hit (Best Case)

```
T=0ms    Request received
T=5ms    Cache lookup: FOUND (recent:videos:limit:12:page:1)
T=10ms   Extract cached data
T=15ms   Create paginator
T=20ms   Return response to client

Total: 20ms
Database: 0 calls
```

### Scenario 2: Cache Miss, Small Dataset

```
T=0ms    Request received
T=5ms    Cache lookup: MISS
T=10ms   Video::visible() fetches all 200 videos
         |
         T=50ms   getDocuments() returns 200 docs (1 batch)
         T=100ms  Filter for visible
         T=150ms  Sort by uploadTime
         T=200ms  Slice for pagination
         T=250ms  Extract channelIDs
         T=300ms  Channel::whereIn('id', [...]) fetches 5 channels
         T=350ms  Build paginator
         T=355ms  Cache result
T=360ms  Return response

Total: 360ms
Database: 2 calls (getDocuments, whereIn)
```

### Scenario 3: Cache Miss, Large Dataset

```
T=0ms    Request received
T=5ms    Cache lookup: MISS
T=10ms   Video::visible() fetches all 1250 videos
         |
         T=50ms   getDocuments() batch 1 (300 docs)
         T=100ms  getDocuments() batch 2 (300 docs)
         T=150ms  getDocuments() batch 3 (300 docs)
         T=200ms  getDocuments() batch 4 (300 docs)
         T=250ms  getDocuments() batch 5 (50 docs)
         T=300ms  Filter for visible
         T=500ms  Sort by uploadTime (O(n log n))
         T=600ms  Slice for pagination
         T=650ms  Extract channelIDs
         T=700ms  Channel::whereIn('id', [...]) fetches 10 channels
         T=750ms  Build paginator
         T=755ms  Cache result
T=760ms  Return response

Total: 760ms
Database: 6 calls (5 × getDocuments + 1 × whereIn)
```

## Code Execution Flow

```php
// 1. USER REQUEST
Route::get('/api/videos/recent', [VideoController::class, 'recent']);

// 2. CONTROLLER METHOD
public function recent(Request $request)
{
    $limit = $request->get('limit', 12);           // Parse params
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    $cacheKey = "recent:videos:limit:{$limit}:page:{$page}";
    
    // 3. CACHE CHECK
    $pageData = Cache::remember($cacheKey, 300, function() use ($perPage, $page) {
        
        // 4. FIRESTORE FETCH
        $videos = Video::visible();                 // Fetches all from Firebase
        
        // 5. IN-MEMORY SORTING
        $sorted = $videos->sortByDesc(function($video) {
            return $video->getUploadTimeCarbon()?->timestamp ?? 0;
        });
        
        // 6. PAGINATION
        $total = $sorted->count();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage);
        
        // 7. BATCH FETCH RELATIONS
        $channelIds = $items->map(fn($v) => $v->getChannelId())
                            ->unique()
                            ->filter();
        
        $channels = collect();
        if ($channelIds->isNotEmpty()) {
            $channelsList = Channel::whereIn('id', $channelIds->toArray());
            foreach ($channelsList as $ch) {
                $channels->put($ch->id, $ch);
            }
        }
        
        return ['items' => $items, 'total' => $total, 'channels' => $channels];
    });
    
    // 8. PAGINATOR CREATION
    $videos = new LengthAwarePaginator(
        $pageData['items'],
        $pageData['total'],
        $perPage,
        $page,
        ['path' => $request->url()]
    );
    
    // 9. RESPONSE
    return view('platform.recent-videos', [
        'videos' => $videos,
        'channels' => $pageData['channels']
    ]);
}
```

## Timestamp Conversion Pipeline

```
Firestore Document
│
└── uploadTime field
    │
    ├─ Format 1: Unix Timestamp Integer
    │  └─ Example: 1633024800
    │     │
    │     └─> getUploadTimeCarbon()
    │        └─> Carbon::createFromTimestamp()
    │           └─> Carbon instance
    │
    ├─ Format 2: ISO 8601 String
    │  └─ Example: "2021-09-30T12:00:00Z"
    │     │
    │     └─> getUploadTimeCarbon()
    │        └─> Carbon::parse()
    │           └─> Carbon instance
    │
    ├─ Format 3: DateTime Object
    │  └─ Example: DateTime instance
    │     │
    │     └─> getUploadTimeCarbon()
    │        └─> Carbon::instance()
    │           └─> Carbon instance
    │
    └─ Format 4: Carbon Instance (already)
       │
       └─> getUploadTimeCarbon()
          └─> Return as-is
             └─> Carbon instance

All formats converted to:
┌───────────────────────────────────┐
│ Carbon Instance                   │
├───────────────────────────────────┤
│ Methods:                          │
│ - timestamp (Unix seconds)        │
│ - isToday()                       │
│ - isAfter($date)                  │
│ - diffInDays($date)               │
│ - format('Y-m-d H:i:s')           │
└───────────────────────────────────┘
```

## Recent Videos vs Recent Channels Comparison

```
┌────────────────────────────────────────────────────────────┐
│                  RECENT VIDEOS                             │
├────────────────────────────────────────────────────────────┤
│ Collection: all_videos                                     │
│ Sort Field: uploadTime                                     │
│ Visibility: isPublic=true AND isDeleted=false              │
│ Related Data: Channels (batch fetch by channelID)          │
│ Cache TTL: 5-15 minutes                                    │
│ Typical Count: 100-5000+ documents to fetch                │
│ Performance: Slow (O(n) for all docs) → Cache critical     │
│ Use Case: Home page, Recent tab, Discovery                │
└────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────┐
│                 RECENT CHANNELS                            │
├────────────────────────────────────────────────────────────┤
│ Collection: channels                                       │
│ Sort Field: recentUploadTime (or createdAt)                │
│ Visibility: status='approved' AND isSuspended=false        │
│ Related Data: None (self-contained)                        │
│ Cache TTL: 5-15 minutes                                    │
│ Typical Count: 10-500 documents to fetch                   │
│ Performance: Moderate (O(n) is faster) → Cache beneficial  │
│ Use Case: Channel discovery, Browse channels               │
└────────────────────────────────────────────────────────────┘
```

## Error Handling Flow

```
Request
   |
   v
Try {
   |
   +---> Cache::remember()
   |     |
   |     +---> Video::visible()
   |     |     |
   |     |     +---> Firebase Error?
   |     |     │     └──> Log error
   |     |     │         Return empty Collection
   |     |     │
   |     |     +---> Sort operation
   |     |           └---> Timestamp format error?
   |     │                 └──> Use fallback (0)
   |     │
   |     +---> Channel::whereIn()
   |           └---> Firebase Error?
   |               └──> Create fallback channels
   |
   +---> Create Paginator
   |     └---> Empty result?
   |         └──> Return empty paginator
   |
   +---> Return View
   |
} Catch {
    |
    +---> Log exception
    +---> Return empty view with error message
}
```

