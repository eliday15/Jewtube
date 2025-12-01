# Scout Search Architecture Diagram

## High-Level System Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         JewTube Platform                                │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌────────────────────────────┐         ┌──────────────────────────┐  │
│  │   Mobile/Web App           │         │   Admin Panel (Laravel)   │  │
│  │   (Flutter/JavaScript)     │         │   (JewTubePanel)         │  │
│  │                            │         │                          │  │
│  │  SearchController.search() │◄────────┤ Platform routes          │  │
│  │                            │         │ /search, /suggestions    │  │
│  └────────────┬───────────────┘         └──────────────────────────┘  │
│               │                                                        │
│               │ HTTP Search Request                                    │
│               │ (q=torah, category=1, channel=5)                      │
│               │                                                        │
│               ▼                                                        │
│  ┌─────────────────────────────────────────────────────────────────┐  │
│  │ SearchController::index()                                       │  │
│  │ (app/Http/Controllers/Platform/SearchController.php)           │  │
│  └───────────────┬─────────────────────────────────────────────────┘  │
│                 │                                                     │
│                 ▼                                                     │
│  ┌─────────────────────────────────────────────────────────────────┐  │
│  │ Try: Scout/Algolia Search                                       │  │
│  │ PlatformVideo::search($query)                                   │  │
│  │   ->where('category_id', $filter)                              │  │
│  │   ->where('is_public', true)                                   │  │
│  │   ->paginate()                                                  │  │
│  │                                                                 │  │
│  │ Returns: Algolia results (IDs + metadata)                      │  │
│  └───────────────┬────────────────────────────────────────────────┘  │
│                 │                                                     │
│         ┌───────▼────────┬────────────────────┐                       │
│         │                │                    │                       │
│     SUCCESS          TIMEOUT/ERROR          INVALID                    │
│    (Results          (Falls back to       (Empty query)                │
│     from            database search)                                   │
│    Algolia)               │                   │                       │
│         │                 ▼                   │                       │
│         │     ┌──────────────────────┐      │                       │
│         │     │ Database Fallback:   │      │                       │
│         │     │ PlatformVideo        │      │                       │
│         │     │   ->with('channel')  │      │                       │
│         │     │   ->where('is_public'│      │                       │
│         │     │   ->LIKE search      │      │                       │
│         │     └──────────────────────┘      │                       │
│         │                 │                   │                       │
│         └────────┬────────┘                   │                       │
│                  │                            │                       │
│                  └───────────┬─────────────────┘                       │
│                              │                                        │
│                              ▼                                        │
│                  ┌──────────────────────────┐                         │
│                  │ View Results              │                        │
│                  │ (with channel info,      │                        │
│                  │  thumbnails, counts)     │                        │
│                  └──────────────────────────┘                         │
│                                                                       │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Data Flow: Migration to Indexing

```
Firebase Firestore (Source)
│
├─ all_videos (thousands)
├─ channels (hundreds)
├─ categories
└─ users

         │
         │ 1. MigrateVideosToMySQL command
         │    - Reads from Firestore
         │    - Transforms to MySQL format
         │    - Validates relationships
         │
         ▼

MySQL Database (Destination)
│
├─ platform_videos
├─ platform_channels
├─ platform_users
└─ categories (still Firebase for now)

         │
         │ 2. Models with Searchable Trait
         │    PlatformVideo (App\Models\PlatformVideo)
         │    PlatformChannel (App\Models\PlatformChannel)
         │
         ├─ toSearchableArray()
         │  └─ Defines what fields get indexed
         │
         └─ shouldBeSearchable()
            └─ Filters which records get indexed:
               - Videos: is_public=true AND is_deleted=false
               - Channels: status='approved'

         │
         │ 3. Scout Import Commands
         │    php artisan scout:import
         │
         │    Reads from MySQL
         │    → Chunks by 500
         │    → Filters via shouldBeSearchable()
         │    → Sends to Algolia
         │
         ▼

Algolia Search Engine (Production Search)
│
├─ all_videos index
│  ├─ objectID: 1
│  ├─ video_title: "Torah Lesson"
│  ├─ description: "..."
│  ├─ channel_name: "Torah Channel"
│  ├─ category_id: 3
│  ├─ is_public: true
│  ├─ view_count: 1200
│  └─ [500+ similar records]
│
└─ all_channels index
   ├─ objectID: 1
   ├─ channel_name: "Torah Channel"
   ├─ description: "..."
   ├─ subscriber_count: 5000
   ├─ is_approved: true
   └─ [100+ similar records]

         │
         │ 4. SearchController Queries
         │    PlatformVideo::search('torah')
         │
         ├─ Fast (20-50ms)
         ├─ Filters work (category, channel, etc)
         ├─ Fallback to MySQL if fails
         │
         ▼

User Sees Results
─ Videos ranked by relevance + view count
─ Channels ranked by subscriber count
─ All with proper filtering applied
```

---

## Upload Flow with Queue Integration

```
User Uploads Video
│
├─ POST /platform/upload
│  └─ UploadController::store()
│     ├─ 1. Validate input
│     ├─ 2. Upload to S3
│     ├─ 3. Create PlatformVideo model
│     │   └─ Searchable trait auto-triggers
│     │
│     └─ 4. Index in Algolia
│         │
│         ├─ If SCOUT_QUEUE=false:
│         │  └─ Sync (wait for Algolia)
│         │     └─ Takes 50-200ms
│         │
│         └─ If SCOUT_QUEUE=true:
│            └─ Async (add to queue)
│               ├─ Returns immediately
│               ├─ Queue worker processes
│               └─ Algolia updated in background
│
│                            Queue Job
│                            │
│                            ├─ Model created with Searchable
│                            ├─ Scout checks:
│                            │  └─ Is video public/not deleted?
│                            │
│                            ├─ If yes:
│                            │  └─ toSearchableArray() called
│                            │     └─ Sends to Algolia
│                            │
│                            ├─ If no:
│                            │  └─ Skips indexing
│                            │
│                            ├─ Success: Done
│                            └─ Failed: Retry queue
│
└─ Response to User
   "Video uploaded! Processing for search..."
   ├─ If sync: Search works immediately
   └─ If queue: Search works within seconds
```

---

## Model Relationship to Search

```
Database Model Hierarchy:
┌────────────────────────────┐
│ Searchable Trait           │
│ (from Laravel Scout)       │
└────────────────┬───────────┘
                 │
                 ├─ toSearchableArray()
                 │  │
                 │  └─ Defines indexed fields:
                 │     - video_title
                 │     - description
                 │     - channel_name (loaded from relationship)
                 │     - category_id
                 │     - is_public
                 │     - view_count
                 │     - created_at
                 │
                 ├─ searchableAs()
                 │  │
                 │  └─ Index name:
                 │     - 'all_videos' for PlatformVideo
                 │     - 'all_channels' for PlatformChannel
                 │
                 └─ shouldBeSearchable()
                    │
                    └─ Filter logic:
                       Videos:
                       ├─ is_public = true
                       └─ is_deleted = false
                       
                       Channels:
                       └─ status = 'approved'
```

---

## Algolia Index Structure

```
Algolia App
│
└─ all_videos Index
   │
   ├─ Searchable Attributes (text search)
   │  ├─ video_title (primary)
   │  ├─ description
   │  └─ channel_name
   │
   ├─ Filterable Attributes (facets)
   │  ├─ category_id
   │  ├─ channel_id
   │  ├─ is_public
   │  └─ audio_only
   │
   ├─ Custom Ranking
   │  ├─ desc(view_count)
   │  └─ desc(created_at)
   │
   └─ Records (10,000 example)
      ├─ {objectID: 1, video_title: "Torah Lesson 1", ...}
      ├─ {objectID: 2, video_title: "Torah Lesson 2", ...}
      ├─ {objectID: 3, video_title: "Talmud Discussion", ...}
      └─ ...

└─ all_channels Index
   │
   ├─ Searchable Attributes
   │  ├─ channel_name
   │  └─ description
   │
   ├─ Filterable Attributes
   │  └─ is_approved
   │
   ├─ Custom Ranking
   │  └─ desc(subscriber_count)
   │
   └─ Records (500 example)
      ├─ {objectID: 1, channel_name: "Torah Channel", ...}
      ├─ {objectID: 2, channel_name: "Talmud Studies", ...}
      └─ ...
```

---

## Migration Dependency Graph

```
                     ┌──────────────┐
                     │ Start        │
                     └──────┬───────┘
                            │
                     ┌──────▼────────┐
                     │ Migrate Users │
                     └──────┬────────┘
                            │
         ┌──────────────────┼──────────────────┐
         │                  │                  │
    ┌────▼──────┐   ┌──────▼────────┐  ┌─────▼──────┐
    │ Migrate    │   │ Migrate       │  │ Migrate    │
    │ Channels   │   │ Categories    │  │ Comments   │
    │ ◀depends   │   │ ◀depends on   │  │ ◀depends   │
    │  on Users  │   │  nothing      │  │  on Users  │
    └────┬───────┘   └──────┬────────┘  └─────┬──────┘
         │                  │                  │
         └──────────────────┼──────────────────┘
                            │
                     ┌──────▼────────┐
                     │ Migrate Videos│
                     │ ◀depends on   │
                     │  Channels +   │
                     │  Categories   │
                     └──────┬────────┘
                            │
                     ┌──────▼────────┐
                     │ Migrate URLs  │
                     │ & Timestamps  │
                     └──────┬────────┘
                            │
                     ┌──────▼──────────────────┐
                     │ All Data in MySQL ✓     │
                     │ (Migration Complete)    │
                     └──────┬──────────────────┘
                            │
         ┌──────────────────┼──────────────────┐
         │                  │                  │
    ┌────▼──────────────────────────────────┐ │
    │ Option A: Manual Indexing             │ │
    │ User runs: scout:import               │ │
    │ (Separate step, safe, verifiable)     │ │
    └────┬───────────────────────────────────┘ │
         │                                     │
    ┌────▼──────────────────────────────────┐ │
    │ Option B: Integrated Indexing         │ │
    │ Auto-runs at end of migrate command   │ │
    │ (Single command, automatic)           │ │
    │                                        │ │
    └────┬───────────────────────────────────┘ │
         │                                     │
         │ (continued - both lead here)      │
         │                                     │
    ┌────▼──────────────────────────────────┐ │
    │ Scout Import Channels                 │ │
    │ (reads from MySQL, sends to Algolia)  │ │
    └────┬───────────────────────────────────┘ │
         │                                     │
    ┌────▼──────────────────────────────────┐ │
    │ Scout Import Videos                   │ │
    │ (reads from MySQL, sends to Algolia)  │ │
    └────┬───────────────────────────────────┘ │
         │                                     │
    ┌────▼──────────────────────────────────┐◄┘
    │ Algolia Indices Updated ✓             │
    │ - all_videos (with filters)           │
    │ - all_channels (with filters)         │
    │ (Indexing Complete)                   │
    └────┬───────────────────────────────────┘
         │
    ┌────▼──────────────────────────────────┐
    │ Enable Queue for Production           │
    │ SCOUT_QUEUE=true                      │
    │ Start queue worker:                   │
    │ php artisan queue:work                │
    │ (Ongoing real-time indexing)          │
    └────┬───────────────────────────────────┘
         │
    ┌────▼──────────────────────────────────┐
    │ Production Live ✓                     │
    │ - Existing searches work              │
    │ - New uploads indexed automatically   │
    │ - User sees results in real-time      │
    └────────────────────────────────────────┘
```

---

## Performance & Scale Characteristics

```
Record Count vs Index Time:
│
│  1000 videos     ████
│                  30 seconds
│
│  10000 videos    ████████████████
│                  2-5 minutes
│
│  100000 videos   ████████████████████████████████
│                  15-30 minutes
│
└─────────────────────────────────────────────

Query Performance vs Complexity:
│
│  Simple "torah"           ██ ~20-50ms
│
│  With 1 filter            ███ ~30-80ms
│  (category=1)
│
│  With 3 filters           █████ ~50-150ms
│  (category, channel, audio_only)
│
│  Database fallback        ██████████ ~200-500ms
│  (LIKE queries)
│
└─────────────────────────────────────────────

Batch Processing Memory:
│
│ Default chunk=500
│ Per batch memory: ~5-10MB
│ Network per batch: ~10-50KB to Algolia
│
│ Option: chunk=250 (low memory)
│ Per batch memory: ~2-5MB
│ More batches = slower but reliable
│
│ Option: chunk=1000 (fast network)
│ Per batch memory: ~10-20MB
│ Fewer batches = faster but heavier load
│
└─────────────────────────────────────────────
```

---

## Configuration Cascade

```
Environment Variables
↓
config/scout.php
├─ driver: "algolia" | "collection" | "database"
├─ queue: true | false
├─ chunk: {searchable: 500, unsearchable: 500}
└─ algolia:
   ├─ id: from env(ALGOLIA_APP_ID)
   ├─ secret: from env(ALGOLIA_SECRET)
   └─ index-settings:
      ├─ all_videos: {...}
      └─ all_channels: {...}
      
         ↓
      
Models (PlatformVideo, PlatformChannel)
├─ use Searchable
├─ toSearchableArray(): fields to index
├─ searchableAs(): index name
└─ shouldBeSearchable(): filter logic

         ↓
      
Scout Commands
├─ scout:import: push to Algolia
├─ scout:flush: clear index
├─ scout:sync-index-settings: apply config
└─ scout:delete-index: remove index

         ↓
      
Algolia Cloud
├─ all_videos index
│  ├─ searchableAttributes
│  ├─ attributesForFaceting
│  └─ customRanking
└─ all_channels index
   ├─ searchableAttributes
   ├─ attributesForFaceting
   └─ customRanking

         ↓
      
SearchController
├─ Try Algolia first
│  ├─ Fast
│  └─ Filtered
├─ Fallback to MySQL
│  ├─ Slower
│  └─ Always works
└─ Return results to user
```

---

## Integration Decision Tree

```
                 Start Migration
                      │
                      ▼
              Are Algolia credentials
              available?
              │
              ├─ NO  → Use scout:collection driver
              │       (dev/test only)
              │
              └─ YES → Configure ALGOLIA_APP_ID/SECRET
                       │
                       ▼
                    Is this production?
                    │
                    ├─ NO  → After migration, run:
                    │        php artisan scout:import
                    │        (manual, one-time)
                    │
                    └─ YES → Choose strategy:
                             │
                             ├─ Safe & Verified?
                             │  └─ Option A: Manual separate step
                             │
                             ├─ Automated Deployment?
                             │  └─ Option B: Integrated command
                             │
                             └─ Real-time uploads?
                                └─ Option D: Enable queue
                                   SCOUT_QUEUE=true
                                   php artisan queue:work
```

---

## Key Integration Points

```
Files that interact with Scout:

1. config/scout.php
   └─ Controls indexing behavior and Algolia config

2. app/Models/PlatformVideo.php
   └─ Searchable trait + toSearchableArray()
   └─ Determines what gets indexed

3. app/Models/PlatformChannel.php
   └─ Searchable trait + toSearchableArray()
   └─ Determines what gets indexed

4. app/Http/Controllers/Platform/SearchController.php
   └─ Queries Scout/Algolia
   └─ Falls back to database search
   └─ Returns results to user

5. app/Http/Controllers/Platform/UploadController.php
   └─ TODO: Index video in Algolia
   └─ Already handled by Searchable trait
   └─ Just enable SCOUT_QUEUE=true for async

6. app/Console/Commands/MigrateAllToMySQL.php
   └─ Migration orchestrator
   └─ Can optionally run scout:import at end

7. .env
   └─ SCOUT_DRIVER=algolia
   └─ ALGOLIA_APP_ID=...
   └─ ALGOLIA_SECRET=...
   └─ SCOUT_QUEUE=true (for production)
```

