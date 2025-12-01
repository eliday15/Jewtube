# Scout Indexing Quick Start Guide

## TL;DR - The Essential Facts

### What Scout Does
- Syncs MySQL database records to Algolia search engine
- Makes searches fast with filters (category, channel, public/private)
- Gracefully falls back to database search if Algolia fails

### When to Index
- **After** all videos and channels are migrated to MySQL
- **Before** users search for content
- **Continuously** as new videos are uploaded

### How to Index
```bash
# One-time migration (after migrate:all-to-mysql)
php artisan scout:import "App\Models\PlatformChannel"
php artisan scout:import "App\Models\PlatformVideo"

# OR for production (handles new uploads automatically)
# Enable in .env: SCOUT_QUEUE=true
# Run queue worker: php artisan queue:work
```

---

## The Minimal Path to Success

### Step 1: Verify Migration Completed
```bash
cd JewTubePanel
php artisan migrate:all-to-mysql --confirm
```

### Step 2: Set Algolia Credentials (Production Only)
```bash
# Update .env with real Algolia credentials
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_algolia_app_id
ALGOLIA_SECRET=your_algolia_secret_key
```

### Step 3: Index Everything
```bash
# Flush old data (clean slate)
php artisan scout:flush "App\Models\PlatformChannel"
php artisan scout:flush "App\Models\PlatformVideo"

# Import to Algolia
php artisan scout:import "App\Models\PlatformChannel"
php artisan scout:import "App\Models\PlatformVideo"
```

### Step 4: Test It Works
```bash
# Visit the search page and search for a video
# Or in browser console:
curl "http://localhost:8081/search?q=test"
```

### Step 5: For Production (Enable Real-Time Indexing)
```bash
# In .env:
SCOUT_QUEUE=true
QUEUE_CONNECTION=redis  # or database

# Start queue worker:
php artisan queue:work
```

---

## What Happens During Indexing

### In the Database (MySQL)
```
┌──────────────────────────────────┐
│ platform_videos table            │
│ - id: 1, title: "Torah Lesson"   │
│ - is_public: true                │
│ - is_deleted: false              │
└──────────────────────────────────┘
```

### In the Search Index (Algolia)
```
┌──────────────────────────────────┐
│ all_videos index (Algolia)       │
│ - objectID: 1                    │
│ - video_title: "Torah Lesson"    │
│ - is_public: true                │
│ - channel_name: "My Channel"     │
│ - view_count: 156                │
└──────────────────────────────────┘
```

### What Gets Indexed
- Videos: Only if `is_public=true` AND `is_deleted=false`
- Channels: Only if `status='approved'`
- This filtering happens via `shouldBeSearchable()` method

---

## Understanding the Scout Models

### PlatformVideo Model
```php
// What fields get indexed:
toSearchableArray() {
    'video_title',      // Searchable
    'description',      // Searchable
    'channel_name',     // Searchable (from relationship)
    'category_id',      // Filterable
    'is_public',        // Filterable
    'audio_only',       // Filterable
    'view_count',       // For custom ranking
}

// Only indexes if:
shouldBeSearchable() {
    return $this->is_public && !$this->is_deleted;
}

// Searches in this index:
searchableAs() { return 'all_videos'; }
```

### PlatformChannel Model
```php
// What fields get indexed:
toSearchableArray() {
    'channel_name',     // Searchable
    'description',      // Searchable
    'subscriber_count', // For ranking
    'is_approved',      // Filterable
}

// Only indexes if:
shouldBeSearchable() {
    return $this->status === 'approved';
}

// Searches in this index:
searchableAs() { return 'all_channels'; }
```

---

## Common Issues & Fixes

### Search Not Working?

**Issue:** SearchController error logs show "Algolia error"

**Check 1:** Did you run scout:import?
```bash
php artisan scout:import "App\Models\PlatformVideo"
```

**Check 2:** Do videos meet the filter criteria?
```bash
# Count indexable videos
mysql> SELECT COUNT(*) FROM platform_videos 
       WHERE is_public=true AND is_deleted=false;
```

**Check 3:** Do you have Algolia credentials?
```bash
php artisan tinker
>>> config('scout.algolia.id')   # Should show app ID
>>> config('scout.algolia.secret') # Should show secret
```

---

### Videos Not Appearing in Search After Upload?

**In Development:**
- Videos appear immediately (synchronous indexing)
- Run `php artisan scout:import` again if missing

**In Production:**
- Enable queue: `SCOUT_QUEUE=true` in .env
- Start queue worker: `php artisan queue:work`
- Videos appear within seconds (asynchronous)

---

### Scout Import Command Hangs?

**Option 1:** Check network connection to Algolia
```bash
ping api.algolia.com
```

**Option 2:** Increase timeout
```bash
php artisan scout:import "App\Models\PlatformVideo" --batch-size=250
```

**Option 3:** Check if models have relationships loaded
```php
// This causes N+1 queries:
'channel_name' => $this->getChannelName() // Loads channel

// Better:
// Pre-load in command before importing
```

---

## Integration Options Summary

### Option A: Manual Steps (Recommended for Initial Migration)
```bash
# Step 1: Migrate
php artisan migrate:all-to-mysql --confirm

# Step 2: Index
php artisan scout:import "App\Models\PlatformChannel"
php artisan scout:import "App\Models\PlatformVideo"
```

**Pros:** Safe, verifiable, clear
**Cons:** Manual, two steps
**Best for:** Production rollout

---

### Option B: Add to Migration Command (Optional)
```bash
# Single command:
php artisan migrate:all-to-mysql --skip-indexing=false --confirm
# Will auto-run scout:import when videos step completes
```

**Pros:** Single command, automatic
**Cons:** Longer migration, can't stop mid-way
**Best for:** CI/CD automation

---

### Option C: Queue for Real-Time (Recommended for Production)
```env
SCOUT_QUEUE=true
QUEUE_CONNECTION=redis
```

```bash
# Start queue worker
php artisan queue:work
```

**Pros:** New uploads indexed automatically, non-blocking
**Cons:** Requires queue worker, slight delay
**Best for:** Ongoing production use

---

## Monitoring Indexing

### Check Index Status
```bash
php artisan tinker
>>> Artisan::call('scout:flush', ['model' => 'App\\Models\\PlatformVideo']);
>>> Artisan::call('scout:import', ['model' => 'App\\Models\\PlatformVideo']);

# Monitor progress in console
```

### Verify in Algolia Dashboard
1. Log in to Algolia.com
2. Go to "Indices"
3. Check "all_videos" and "all_channels" have records
4. Test search query directly in dashboard

### Query From App
```php
// Verify search works
$results = \App\Models\PlatformVideo::search('torah')->get();
echo count($results); // Should be > 0
```

---

## Performance Expectations

### Index Time
- 1,000 videos: ~30 seconds
- 10,000 videos: ~2-5 minutes
- 100,000 videos: ~15-30 minutes

### Search Time
- First search: ~100-200ms (builds index cache)
- Subsequent searches: ~20-50ms
- With fallback: ~200-500ms (database search)

### Network Usage
- Full indexing: ~5-10 MB
- Per-video upload (async): ~1-5 KB
- Search query: ~2-5 KB response

---

## Environment Variables Checklist

### Development (uses collection driver - no Algolia needed)
```env
SCOUT_DRIVER=collection
SCOUT_QUEUE=false
```

### Production (requires Algolia account)
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=<get from Algolia dashboard>
ALGOLIA_SECRET=<get from Algolia dashboard>
SCOUT_QUEUE=true
QUEUE_CONNECTION=redis
```

---

## What Each Scout Command Does

| Command | Use | Takes | Returns |
|---------|-----|-------|---------|
| `scout:import` | Index all records | ~2-5 min | Progress bar |
| `scout:flush` | Clear index | ~10 sec | Confirmation |
| `scout:sync-index-settings` | Apply config | ~5 sec | Confirmation |
| `scout:delete-index` | Remove index | ~5 sec | Confirmation |

---

## Quick Troubleshooting Tree

```
Search not working?
├─ Are records in database?
│  └─ SELECT COUNT(*) FROM platform_videos;
├─ Are records being indexed?
│  └─ php artisan scout:import
├─ Do you have Algolia credentials?
│  └─ Check .env ALGOLIA_APP_ID/SECRET
└─ Is Algolia returning errors?
   └─ Check SearchController logs

New video not in search?
├─ In production with queue?
│  └─ Check queue worker running
├─ Does video meet filter criteria?
│  └─ is_public=true AND is_deleted=false
└─ Did you forget SCOUT_QUEUE=true?
   └─ Set in .env and restart queue
```

---

## Next Actions

1. **Read** `SCOUT_INDEXING_ANALYSIS.md` for deep dive
2. **Run** indexing after migration completes
3. **Test** search functionality end-to-end
4. **Enable** queue for production uploads
5. **Monitor** Algolia dashboard for health

---

## Key Takeaways

- Scout indexes must happen **AFTER** data migration
- Only **public/approved** content gets indexed
- **SearchController has fallback** to database
- **Queue is optional** but recommended for production
- **Models already configured** - just run the import command

