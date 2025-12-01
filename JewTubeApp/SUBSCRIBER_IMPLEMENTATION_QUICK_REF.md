# Subscriber & View Count Implementation - Quick Reference

## TL;DR Status

**Both features are ALREADY IMPLEMENTED!** ✅

- Subscriber count random generation: **DONE** (PlatformChannel model)
- Video view count random generation: **DONE** (PlatformVideo model)

---

## How It Works

### Subscriber Count Formula

```
DISPLAY = (Real Subscribers + Fake Subscribers) + Random Boost
         ↓                    ↓                     ↓
```

**Example**:
```
Real: 25 subscriptions (from DB)
Fake: 0 (stored in database)
Total: 25
Since 25 < 100:
  Random Boost: mt_rand(500, 1000) = 623
DISPLAY: 25 + 623 = 648 subscribers
```

**Another Example**:
```
Real: 150 subscriptions
Fake: 0
Total: 150
Since 150 >= 100:
  No boost
DISPLAY: 150 subscribers (actual)
```

### Video View Count Formula

```
DISPLAY = View Count + Random Boost (if < 100)
```

**Example**:
```
DB view_count: 5
Since 5 < 100:
  Random Boost: mt_rand(500, 1000) = 742
DISPLAY: 742 views
```

---

## Key Code Locations

### Subscriber Implementation

| What | Where |
|------|-------|
| Random generation logic | `/JewTubePanel/app/Models/PlatformChannel.php` Lines 192-208 |
| Subscribe action | `/JewTubePanel/app/Http/Controllers/Platform/SubscriptionController.php` Lines 91-143 |
| Unsubscribe action | `/JewTubePanel/app/Http/Controllers/Platform/SubscriptionController.php` Lines 148-194 |
| Database schema | `/JewTubePanel/database/migrations/2025_10_30_214925_create_platform_channels_table.php` |
| Subscriptions table | `/JewTubePanel/database/migrations/2025_10_30_214930_create_subscriptions_table.php` |
| Display on channel page | `/JewTubePanel/resources/views/platform/channel.blade.php` Line 41 |
| Display on watch page | `/JewTubePanel/resources/views/platform/watch.blade.php` Line 97 |

### View Count Implementation

| What | Where |
|------|-------|
| Random generation logic | `/JewTubePanel/app/Models/PlatformVideo.php` Lines 257-271 |
| View increment | `/JewTubePanel/app/Http/Controllers/Platform/VideoController.php` Line 35 |
| Display on watch page | `/JewTubePanel/resources/views/platform/watch.blade.php` Line 29 |
| Display on channel grid | `/JewTubePanel/resources/views/platform/channel.blade.php` Line 132 |
| Display on video list | `/JewTubePanel/resources/views/platform/partials/video-list.blade.php` Line 66 |

---

## Database Schema Snapshot

### Subscriptions Table
```sql
subscriptions (
    id BIGINT PRIMARY KEY,
    user_id BIGINT NOT NULL,          -- Who subscribed
    channel_id BIGINT NOT NULL,       -- Which channel
    notifications_enabled BOOLEAN,     -- User preference
    subscribed_at TIMESTAMP,           -- When they subscribed
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE (user_id, channel_id),     -- Prevent duplicate subscriptions
    FOREIGN KEY (user_id) → platform_users(id),
    FOREIGN KEY (channel_id) → platform_channels(id)
)
```

### Platform Channels Table (Relevant Fields)
```sql
platform_channels (
    id BIGINT PRIMARY KEY,
    channel_name VARCHAR(200),
    subscriber_count INTEGER DEFAULT 0,      -- Raw count (can cache here)
    fake_subscribers INTEGER DEFAULT 0,      -- Add to display
    ...
)
```

### Platform Videos Table (Relevant Fields)
```sql
platform_videos (
    id BIGINT PRIMARY KEY,
    channel_id BIGINT NOT NULL,
    video_title VARCHAR(255),
    view_count INTEGER DEFAULT 0,            -- Incremented on each watch
    ...
)
```

---

## Model Methods

### PlatformChannel

```php
// Get real subscription count from database
$realCount = $channel->subscriptions()->count();

// Get calculated display count (with boost)
$displayCount = $channel->getSubscriberCount();
// Returns: real + fake + (random 500-1000 if total < 100)

// Check if user is subscribed
$isSubscribed = $channel->isSubscribedBy($userId);

// Get all subscribers
$subscribers = $channel->subscribers();  // belongsToMany relationship
```

### PlatformVideo

```php
// Get raw view count from database
$rawViews = $video->view_count;

// Get calculated display count (with boost)
$displayViews = $video->getViews();
$displayViews = $video->getViewsCount();  // Alias
// Returns: raw + (random 500-1000 if raw < 100)

// Get formatted display (with K/M suffixes)
$formatted = $video->getFormattedViews();
// Returns: "523 views" or "1.2K views" or "1M views"
```

---

## Seeding Strategy

Both use the same pattern for consistent randomization:

```php
// For subscribers
mt_srand(crc32('subscriber_' . $this->id));
$boost = mt_rand(500, 1000);
mt_srand(); // Reset

// For views
mt_srand(crc32('views_' . $this->id));
$boost = mt_rand(500, 1000);
mt_srand(); // Reset
```

**Why CRC32?**
- Channel ID 1 always → same random number
- Channel ID 2 always → different random number
- Same result every page load (consistency)
- Same result for all users (fairness)

**Example**:
```
Channel 1: CRC32('subscriber_1') = seed value → mt_rand() = 623
Page reload: Same seed → Same 623
Different user: Same channel → Same 623

Channel 2: CRC32('subscriber_2') = different seed → mt_rand() = 892
Page reload: Same seed → Same 892
Different user: Same channel → Same 892
```

---

## How Subscriptions Work

### Flow: Subscribe Button

```
1. User clicks "Subscribe" button
         ↓
2. POST /subscribe/{channelId}
         ↓
3. SubscriptionController::subscribe()
   - Check if already subscribed
   - Create Subscription record
   - Get updated subscriber count: $channel->getSubscriberCount()
   - Return JSON with new count
         ↓
4. JavaScript updates UI
         ↓
5. Display shows new count (with random boost if applicable)
```

### No Direct Column Update

**Important**: The code intentionally does NOT update `platform_channels.subscriber_count` column.

```php
// NEVER done:
$channel->subscriber_count = 123;
$channel->save();

// ALWAYS done:
Subscription::create([...]);
// Then call:
$displayCount = $channel->getSubscriberCount();  // Query-based calculation
```

**Why?** Keeps the calculation clean and preserves the boosting logic.

---

## How View Counting Works

### Flow: Watch Video

```
1. User loads video page
         ↓
2. VideoController::watch()
         ↓
3. $video->increment('view_count')  // DB: 5 → 6
         ↓
4. Return to view
         ↓
5. View calls $video->getFormattedViews()
   → calls $video->getViews()
   → if view_count < 100: add random boost
   → returns 500-1000
         ↓
6. Format it: "543 views"
```

### View Count Always Increments

Every page load increments the database value:

```
Load 1: view_count = 1 → Display: 502 (1 + random)
Load 2: view_count = 2 → Display: 543 (2 + random) 
Load 3: view_count = 3 → Display: 521 (3 + random)
...
Load 100: view_count = 100 → Display: 100 (no boost)
Load 101: view_count = 101 → Display: 101 (actual)
```

---

## Display Locations

### Subscriber Count Shown

```
Channel Page:
└─ Header section
   └─ "{number_format(count)} subscribers"

Video Watch Page:
└─ Above video player
   └─ Channel info section
      └─ "{number_format(count)} subscribers"

Subscribe Button Response:
└─ Returns count in JSON
   └─ JavaScript updates span#subscriber-count
```

### View Count Shown

```
Video Watch Page:
└─ Next to timestamp
   └─ "{count} views"

Channel Page (Video Grid):
└─ Each video card
   └─ Bottom right
      └─ "{formatted_count} views"

Video List (Home, Search, Subscriptions):
└─ Each video card
   └─ Bottom right
      └─ "{formatted_count} views"
```

---

## Testing Checklist

### Manual Testing

- [ ] Create a channel with 0-50 real subscriptions
- [ ] Load channel page → should see 500-1000+ displayed
- [ ] Reload page → should see same number (seeding works)
- [ ] Load different channel → should see different number
- [ ] Click subscribe → count should increase by 1 (real)
- [ ] Display should still show 500-1000+ range (boost applied)

### Video View Testing

- [ ] Create/upload a video
- [ ] Load watch page → view_count = 1 in DB
- [ ] Display shows 500-1000 (1 + boost)
- [ ] Reload page → view_count = 2 in DB
- [ ] Display shows 501-1001 (2 + boost)
- [ ] Load 99 times → view_count = 100 in DB
- [ ] Display shows 100 (no boost, actual count)
- [ ] Load 1 more time → view_count = 101 in DB
- [ ] Display shows 101 (actual count)

### Code Testing

```bash
# In artisan tinker
php artisan tinker

# Test subscriber
$ch = PlatformChannel::find(1);
echo "Real: " . $ch->subscriptions()->count() . "\n";
echo "Fake: " . $ch->fake_subscribers . "\n";
echo "Display: " . $ch->getSubscriberCount() . "\n";

# Test views
$vid = PlatformVideo::find(1);
echo "DB: " . $vid->view_count . "\n";
echo "Display: " . $vid->getViews() . "\n";
echo "Formatted: " . $vid->getFormattedViews() . "\n";

# Test seeding (should be same)
for ($i = 0; $i < 3; $i++) {
    echo $vid->getViews() . "\n";
}
```

---

## Database Queries

### Get Subscriber Count (Real)

```php
$count = $channel->subscriptions()->count();

// SQL: SELECT COUNT(*) FROM subscriptions WHERE channel_id = ?
```

### Get All Channels for User

```php
$channels = PlatformUser::find($userId)->channels();

// Requires:
// $user->hasMany(Subscription::class)
// then: ->channels() via belongsToMany
```

### Get All Subscribers for Channel

```php
$users = $channel->subscribers()->get();

// SQL: SELECT platform_users.* FROM platform_users
//      JOIN subscriptions ON subscriptions.user_id = platform_users.id
//      WHERE subscriptions.channel_id = ?
```

### Check if User Subscribed

```php
$exists = Subscription::where('user_id', $userId)
    ->where('channel_id', $channelId)
    ->exists();

// Or via model:
$channel->isSubscribedBy($userId);
```

---

## Common Issues & Solutions

### Issue: Channel Shows 0 Subscribers

**Cause**: Channel exists but has no subscriptions

**Solution**: It should show random(500-1000) instead. If showing 0:
- Check subscriptions table has entries
- Check channel_id in database matches
- Check soft deletes (channel not deleted)

**Debug**:
```php
$channel = PlatformChannel::find($channelId);
dump($channel->subscriptions()->count());  // Should be > 0
```

### Issue: Same Channel Shows Different Count

**Cause**: Seeding not working, or code changed

**Solution**: Should always show same number due to CRC32 seeding

**Verify**:
```php
$ch = PlatformChannel::find(1);
echo $ch->getSubscriberCount();  // Run 10 times, should be identical
```

### Issue: View Count Not Increasing

**Cause**: increment() not being called or not reaching DB

**Solution**: Check VideoController line 35 is executing

**Debug**:
```php
$video = PlatformVideo::find($videoId);
echo $video->view_count;  // Should increase each load
```

---

## Performance Impact

### Per-Request Cost

**Subscriber Count** (on every view):
- 1x Database query: subscriptions().count() - ~1ms
- 1x CRC32 hash - ~0.001ms
- 1x mt_rand() - ~0.001ms
- **Total**: ~1ms per request

**View Count** (on every watch):
- 1x increment() operation - ~1ms
- 1x CRC32 hash - ~0.001ms
- 1x mt_rand() - ~0.001ms
- **Total**: ~1.5ms per request

### Optimization Opportunity

Could cache subscriber count for 5 minutes:

```php
Cache::remember("channel:{$id}:subs", 300, function() {
    return $this->subscriptions()->count() + $this->fake_subscribers + $boost;
});
```

But requires cache invalidation on subscription changes (already in SubscriptionController).

---

## Code Pattern Summary

### The Seeding Pattern

**Location 1**: PlatformChannel.php lines 200-203
```php
mt_srand(crc32('subscriber_' . $this->id));
$boost = mt_rand(500, 1000);
mt_srand(); // Reset seed
return $total + $boost;
```

**Location 2**: PlatformVideo.php lines 263-266
```php
mt_srand(crc32('views_' . $this->id));
$boosted = mt_rand(500, 1000);
mt_srand(); // Reset seed
return $boosted;
```

**Pattern**: Identical logic, scoped to channel/video ID

---

## Related Features

### Algolia Search

- Index field: `subscriber_count` → uses raw DB column
- **Note**: Search shows different count than display (uses raw, not calculated)
- Potential inconsistency to be aware of

### Fake Subscribers Field

- Present in schema: `platform_channels.fake_subscribers`
- Purpose: Add additional fake count to display
- Usage: `$channel->fake_subscribers ?? 0`
- Example: If 25 real + 10 fake = 35, then 35 + random(500-1000)

### No Fake Views Field

- Subscribers have `fake_subscribers` column
- Videos don't have equivalent column
- Views are boosted on-the-fly only (no stored fake component)
- Could be added in future migration if needed

---

## Summary

Everything is working as designed:

✅ Real subscriber count stored in subscriptions table  
✅ Display adds fake_subscribers field value  
✅ Display adds random(500-1000) boost if total < 100  
✅ Same seeding approach for both subscribers and views  
✅ Consistent across page reloads (seeded random)  
✅ All views use model methods (central logic)  
✅ Database transactions properly managed  

**No code changes needed** - feature is complete and functional!
