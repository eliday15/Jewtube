# Category Filtering Architecture Diagram

## Request Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│ User Clicks: "Torah Study" in Sidebar or ?category=torah-id     │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
                    ┌──────────────────┐
                    │ GET / ?category= │
                    │      torah-id    │
                    └────────┬─────────┘
                             │
                             ▼
        ┌─────────────────────────────────────┐
        │ HomeController::index()             │
        │ route: platform.home                │
        └────────────┬────────────────────────┘
                     │
         ┌───────────▼───────────┐
         │ Check Cache:          │
         │ "home:page:1:        │
         │  category:torah-id"   │
         └───────┬───────┬───────┘
                 │       │
        ┌────────▼┐    ┌─▼────────────────┐
        │ CACHED  │    │ NOT CACHED       │
        │ 300sec  │    │ Re-fetch data    │
        └────┬────┘    └─┬─────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Firebase::getDocuments()       │
             │      │ Collection: all_videos         │
             │      │ Filter: isPublic == true       │
             │      │ Result: 1000+ Video objects    │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Category::find(torah-id)      │
             │      │ From Firebase categories      │
             │      │ Get: categoryName = "Torah..." │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ PHP Collection Filter()       │
             │      │ Keep only videos where:       │
             │      │ video.category == categoryName│
             │      │ Result: ~50-200 videos        │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Collection::shuffle()         │
             │      │ Randomize filtered videos     │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Manual Pagination             │
             │      │ slice((page-1)*12, 12)        │
             │      │ Result: 12 videos             │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Fetch Channels                │
             │      │ For 12 videos (max)           │
             │      │ Firebase: 12 reads            │
             │      └────┬──────────────────────────┘
             │           │
             │      ┌────▼──────────────────────────┐
             │      │ Cache Result                  │
             │      │ TTL: 300 seconds (5 min)      │
             │      │ Store: [items, total, channels]
             │      └────┬──────────────────────────┘
             │           │
             └───────┬───┘
                     │
                     ▼
        ┌─────────────────────────────────────┐
        │ Return to View:                      │
        │ - $videos (paginated)                │
        │ - $channels (for display)            │
        │ - $categories (all, for sidebar)     │
        │                                      │
        │ MISSING: $activeCategory             │
        └─────────────┬───────────────────────┘
                      │
                      ▼
        ┌──────────────────────────────────┐
        │ Render: home.blade.php           │
        │                                  │
        │ ❌ NO category title shown       │
        │ ✓ Video grid (12 cards)          │
        │ ✓ Pagination links               │
        │ ✓ Sidebar with categories        │
        └─────────────┬────────────────────┘
                      │
                      ▼
        ┌──────────────────────────────────┐
        │ HTML Response to Browser          │
        └──────────────────────────────────┘
```

## Data Flow Diagram

```
FIRESTORE DATABASE
├── all_videos (collection)
│   ├── video_1 {title, category: "Torah Study", ...}
│   ├── video_2 {title, category: "Jewish History", ...}
│   ├── video_3 {title, category: "Torah Study", ...}
│   └── ... 1000+ videos
│
├── categories (collection)
│   ├── torah-id {id, categoryName: "Torah Study", imageUrl, ...}
│   ├── history-id {id, categoryName: "Jewish History", imageUrl, ...}
│   └── ... 8-12 categories
│
└── channels (collection)
    ├── channel_1 {channelname, profileurl, ...}
    └── ... channels
                    │
                    ▼
        ┌─────────────────────┐
        │ HomeController      │
        └─────────────────────┘
                    │
        ┌───────────┼───────────┐
        │           │           │
        ▼           ▼           ▼
    ALL VIDEOS  CATEGORY     CHANNELS
    (1000+)     (1 read)     (N reads)
        │           │           │
        ├───────────┼───────────┤
        │                       │
        │  CLIENT-SIDE FILTER   │
        │  (name matching)      │
        │                       │
        └───────────┬───────────┘
                    │
                    ▼
            FILTERED VIDEOS
            (50-200 videos)
                    │
                    ▼
            SHUFFLE + SLICE
            (12 per page)
                    │
                    ▼
            ┌──────────────┐
            │ CACHE STORE  │
            │ 5 minutes    │
            └──────────────┘
                    │
                    ▼
            HOME VIEW RENDER
            (WITHOUT category title)
```

## Performance Bottleneck Visualization

```
Timeline for Category Filter Request

Current Implementation (Slow):
┌─────────────────────────────────────────────────────────┐
│ 0ms ▶ Firebase: Get 1000 videos (2000ms)                │
│ 2000ms ▶ Category lookup (50ms)                         │
│ 2050ms ▶ PHP filter (500ms - proportional to video count)│
│ 2550ms ▶ Shuffle (300ms)                                │
│ 2850ms ▶ Channels lookup (150ms)                        │
│ 3000ms ▶ Cache + Response (100ms)                       │
│ 3100ms ▶ HTML Render to Browser                         │
└─────────────────────────────────────────────────────────┘
          SLOW: 3-5 seconds

Proposed Implementation (Fast):
┌──────────────────────────────────────────────────────────┐
│ 0ms ▶ Category lookup (50ms)                             │
│ 50ms ▶ Firebase: Get 50 videos filtered (100ms)          │
│ 150ms ▶ PHP filter (minimal - already filtered) (10ms)   │
│ 160ms ▶ Shuffle (50ms)                                   │
│ 210ms ▶ Channels lookup (150ms)                          │
│ 360ms ▶ Cache + Response (100ms)                         │
│ 460ms ▶ HTML Render to Browser                          │
└──────────────────────────────────────────────────────────┘
          FAST: 0.5-1.5 seconds (3-5x improvement!)
```

## Cache Strategy Diagram

```
Current Cache Architecture
┌────────────────────────────────────────┐
│ Cache Layer (Redis/File)               │
├────────────────────────────────────────┤
│                                        │
│ "platform:categories" (TTL: 3600s)    │
│ ├─ id → "torah-id"                    │
│ ├─ name → "Torah Study"               │
│ └─ ... 8 more categories              │
│                                        │
│ "home:page:1:category:all"            │
│ ├─ items: [12 videos]                 │
│ ├─ total: 500                         │
│ └─ channels: [channel objects]        │
│ (TTL: 300s)                           │
│                                        │
│ "home:page:2:category:all"            │
│ ├─ items: [12 videos]                 │
│ ├─ total: 500                         │
│ └─ channels: [channel objects]        │
│ (TTL: 300s)                           │
│                                        │
│ "home:page:1:category:torah-id"       │
│ ├─ items: [12 videos]                 │
│ ├─ total: 150                         │
│ └─ channels: [channel objects]        │
│ (TTL: 300s) ← CURRENT ISSUE: Too short!
│                                        │
└────────────────────────────────────────┘

Proposed Cache Architecture
┌────────────────────────────────────────┐
│ Cache Layer (Redis/File)               │
├────────────────────────────────────────┤
│                                        │
│ "platform:categories:full" (3600s)    │
│ └─ All category objects with metadata │
│                                        │
│ "category:torah-id:videos" (7200s)    │
│ └─ Pre-filtered videos for category   │
│                                        │
│ "home:page:1:category:all" (900s)     │
│ └─ Items + channels (15 min TTL)      │
│                                        │
│ "home:page:2:category:all" (900s)     │
│ └─ Items + channels                   │
│                                        │
│ "home:page:1:category:torah-id" (900s)│
│ └─ Items + channels (LONGER TTL!)     │
│                                        │
│ "channels:cache" (3600s)              │
│ └─ All channels (avoid N+1)           │
│                                        │
└────────────────────────────────────────┘
```

## Database Query Comparison

```
CURRENT APPROACH - N queries:

Request for "Torah Study" category, page 1
│
├─ Query 1: Firebase REST GET /all_videos?where=isPublic==true
│           Result: 1000+ documents (HUGE payload)
│           Reads: 1000+
│
├─ Query 2: Firebase REST GET /categories/{torah-id}
│           Result: Category document
│           Reads: 1
│
├─ Query 3: PHP Collection filter() [IN MEMORY]
│           Filter by categoryName match
│           Result: 50-200 videos
│           Reads: 0 (already in memory)
│
├─ Query 4: Firebase REST GET /channels/{id1}
│           Reads: 1
│
├─ Query 5: Firebase REST GET /channels/{id2}
│           ... (repeat for each unique channel in videos)
│           Reads: ~12 (one per video card shown)
│
└─ Total Firestore Reads: 1013+


PROPOSED APPROACH - Optimized queries:

Request for "Torah Study" category, page 1
│
├─ Query 1: Firebase REST GET /categories/{torah-id}
│           Result: Category document
│           Reads: 1
│
├─ Query 2: Firebase REST GET /all_videos?where=category=="Torah Study"
│           Result: 50-200 documents only
│           Reads: 50-200 (FILTERED AT SOURCE!)
│
├─ Query 3: Firebase REST GET /channels/{id1}
│           Reads: 1
│
├─ Query 4: Firebase REST GET /channels/{id2}
│           ... (repeat for each unique channel)
│           Reads: ~12
│
└─ Total Firestore Reads: 64-213 (85-94% reduction!)
```

## Component Interaction Diagram

```
┌──────────────────────────────────────────────────────────┐
│                   BROWSER                                 │
│  ┌──────────────────────────────────────────────────┐    │
│  │  sidebar (layout/app.blade.php)                  │    │
│  │  ┌─────────────────────────────────────────┐    │    │
│  │  │ Categories List (from $categories)      │    │    │
│  │  │ ├─ Home [icon]                          │    │    │
│  │  │ ├─ Torah Study [icon] ← click here      │    │    │
│  │  │ ├─ Jewish History [icon]                │    │    │
│  │  │ └─ ... more categories                  │    │    │
│  │  │                                         │    │    │
│  │  │ ❌ Images NOT shown (missing feature)   │    │    │
│  │  └─────────────────────────────────────────┘    │    │
│  │                                                  │    │
│  │  ┌──────────────────────────────────────────┐   │    │
│  │  │ main (layout/app.blade.php)              │   │    │
│  │  │ ┌────────────────────────────────────┐   │   │    │
│  │  │ │ @yield('content') → home.blade.php│   │   │    │
│  │  │ │                                    │   │   │    │
│  │  │ │ ❌ NO Category Title Here          │   │   │    │
│  │  │ │ ✓ Video Grid (12 videos)           │   │   │    │
│  │  │ │ ✓ Pagination                       │   │   │    │
│  │  │ └────────────────────────────────────┘   │   │    │
│  │  └──────────────────────────────────────────┘   │    │
│  └──────────────────────────────────────────────────┘    │
└──────────────────────────────────────────────────────────┘
                         ▲
                         │ HTTP Request
                         │ /?category=torah-id&page=1
                         │
                    ┌────▼──────────────┐
                    │ Web Server        │
                    │ (Laravel)         │
                    │                   │
                    │ routes/web.php    │
                    │ ├─ GET / →        │
                    │ │ HomeController  │
                    │ │ index()          │
                    │ └────┬─────────────┘
                    │      │
                    │ ┌────▼────────────────┐
                    │ │ HomeController      │
                    │ │                     │
                    │ │ 1. $category =      │
                    │ │    request('category')
                    │ │                     │
                    │ │ 2. Cache check      │
                    │ │    home:page:1:...  │
                    │ │                     │
                    │ │ 3. $videos =        │
                    │ │    Video::visible() │
                    │ │                     │
                    │ │ 4. Filter by        │
                    │ │    category name    │
                    │ │                     │
                    │ │ 5. Paginate +       │
                    │ │    Fetch channels   │
                    │ │                     │
                    │ │ 6. Cache result     │
                    │ │                     │
                    │ │ 7. View render      │
                    │ │    home.blade.php   │
                    │ └────┬────────────────┘
                    │      │
                    └──────┤
                           │
                    ┌──────▼──────────┐
                    │ Firebase        │
                    │                 │
                    │ Collections:    │
                    │ ├─ all_videos   │
                    │ ├─ categories   │
                    │ └─ channels     │
                    └─────────────────┘
```

## Sidebar Category Display

```
Current Sidebar
┌────────────────────────────┐
│ SIDEBAR                    │
├────────────────────────────┤
│                            │
│ HOME                       │
│ TRENDING                   │
│ SUBSCRIPTIONS              │
│                            │
│ CATEGORIES                 │
│ ├─ 🔵 Torah Study          │
│ ├─ 📖 Jewish History       │
│ ├─ 🍴 Kosher Cooking       │
│ ├─ 🗣️ Hebrew Language       │
│ └─ ... more               │
│                            │
│ (Icons from Font Awesome)  │
│ ❌ NO images shown         │
│ ✓ Names shown              │
└────────────────────────────┘

Proposed Sidebar (With Images)
┌────────────────────────────┐
│ SIDEBAR                    │
├────────────────────────────┤
│                            │
│ HOME                       │
│ TRENDING                   │
│ SUBSCRIPTIONS              │
│                            │
│ CATEGORIES                 │
│ ├─ [📷 img] Torah Study    │
│ ├─ [📷 img] Jewish History │
│ ├─ [📷 img] Kosher Cook... │
│ ├─ [📷 img] Hebrew Lang... │
│ └─ ... more               │
│                            │
│ ✓ Images shown (if avail)  │
│ ✓ Names shown              │
│ ✓ Better visual design     │
│                            │
│ (Fallback to icons if no   │
│  image URL available)      │
└────────────────────────────┘
```

