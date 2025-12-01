# Channel API Fixes - Copy/Paste Ready

## File to Modify
`JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`

---

## Fix #1: show() Method (Lines 24-47)

Replace this entire method:

```php
public function show(string $id): JsonResponse
{
    // Try firebase_id first (primary lookup for API clients)
    $channel = PlatformChannel::where('firebase_id', $id)
        ->where('status', 'approved')
        ->first();

    // Fallback to integer id if not found and parameter is numeric
    if (!$channel && is_numeric($id)) {
        $channel = PlatformChannel::where('id', (int)$id)
            ->where('status', 'approved')
            ->first();
    }

    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    $user = $this->getAuthUser();
    $isSubscribed = false;

    if ($user) {
        $isSubscribed = Subscription::where('user_id', $user->id)
            ->where('channel_id', $channel->id)
            ->exists();
    }

    return $this->successResponse(
        $this->formatChannelDetailResponse($channel, $isSubscribed),
        'Channel retrieved successfully'
    );
}
```

---

## Fix #2: videos() Method (Lines 56-80)

Replace the first part of this method (lines 56-62):

```php
public function videos(Request $request, string $id): JsonResponse
{
    // Try firebase_id first, fallback to id
    $channel = PlatformChannel::where('firebase_id', $id)->first();
    
    if (!$channel && is_numeric($id)) {
        $channel = PlatformChannel::find((int)$id);
    }

    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    $perPage = $request->get('per_page', 20);
    $perPage = min($perPage, 50);

    $videos = PlatformVideo::with('channel')
        ->where('channel_id', $id)
        ->where('is_public', true)
        ->where('is_approved', true)
        ->where('is_deleted', false)
        ->orderByDesc('upload_time')
        ->paginate($perPage);

    $data = $videos->map(function ($video) {
        return $this->formatVideoResponse($video);
    });

    return $this->paginatedResponse($videos->setCollection($data), 'Channel videos retrieved successfully');
}
```

**Important**: Line 68 still uses `$id` in the where clause - this is correct because it's using the channel object's relationship.

---

## Fix #3: toggleSubscription() Method (Lines 89-124)

Replace the first part of this method (lines 89-99):

```php
public function toggleSubscription(Request $request, string $id): JsonResponse
{
    $user = $this->getAuthUser();
    if (!$user) {
        return $this->unauthorizedResponse('Authentication required');
    }

    // Try firebase_id first, fallback to id
    $channel = PlatformChannel::where('firebase_id', $id)->first();
    
    if (!$channel && is_numeric($id)) {
        $channel = PlatformChannel::find((int)$id);
    }
    
    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    $subscription = Subscription::where('user_id', $user->id)
        ->where('channel_id', $channel->id)
        ->first();

    if ($subscription) {
        // Unsubscribe
        $subscription->delete();
        $channel->decrement('subscriber_count');
        $isSubscribed = false;
    } else {
        // Subscribe
        Subscription::create([
            'user_id' => $user->id,
            'channel_id' => $channel->id,
        ]);
        $channel->increment('subscriber_count');
        $isSubscribed = true;
    }

    return $this->successResponse([
        'is_subscribed' => $isSubscribed,
        'subscriber_count' => $channel->getSubscriberCount(),
    ], $isSubscribed ? 'Subscribed to channel' : 'Unsubscribed from channel');
}
```

---

## Fix #4: update() Method (Lines 354-442)

Replace the first part of this method (lines 354-369):

```php
public function update(Request $request, string $id): JsonResponse
{
    $user = $this->getAuthUser();
    if (!$user) {
        return $this->unauthorizedResponse('Authentication required');
    }

    // Try firebase_id first, fallback to id
    $channel = PlatformChannel::where('firebase_id', $id)->first();
    
    if (!$channel && is_numeric($id)) {
        $channel = PlatformChannel::find((int)$id);
    }
    
    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    // Check ownership
    if ($channel->user_id !== $user->id) {
        return $this->forbiddenResponse('You can only update your own channel');
    }

    // Validate request
    $validator = Validator::make($request->all(), [
        'channel_name' => 'sometimes|string|min:3|max:50',
        'description' => 'sometimes|string|max:500',
        'avatar' => 'sometimes|image|mimes:jpg,jpeg,png|max:5120',
        'banner' => 'sometimes|image|mimes:jpg,jpeg,png|max:10240',
    ]);

    if ($validator->fails()) {
        return $this->validationErrorResponse($validator->errors()->toArray());
    }

    try {
        // Update text fields
        if ($request->has('channel_name')) {
            $channel->channel_name = $request->channel_name;
        }
        if ($request->has('description')) {
            $channel->description = $request->description;
        }

        // Upload new avatar if provided
        if ($request->hasFile('avatar')) {
            $s3Service = app(\App\Services\Api\S3Service::class);
            $avatarFile = $request->file('avatar');
            $avatarPath = "{$channel->id}/avatar.png";

            // Delete old avatar if exists
            if ($channel->profile_url) {
                $s3Service->deleteFile($avatarPath);
            }

            $avatarUrl = $s3Service->uploadFile($avatarFile, $avatarPath, 'image/png');
            $channel->profile_url = $avatarUrl;
        }

        // Upload new banner if provided
        if ($request->hasFile('banner')) {
            $s3Service = app(\App\Services\Api\S3Service::class);
            $bannerFile = $request->file('banner');
            $bannerPath = "{$channel->id}/banner.png";

            // Delete old banner if exists
            if ($channel->banner_url) {
                $s3Service->deleteFile($bannerPath);
            }

            $bannerUrl = $s3Service->uploadFile($bannerFile, $bannerPath, 'image/png');
            $channel->banner_url = $bannerUrl;
        }

        $channel->save();

        // Update Algolia index if approved
        try {
            if ($channel->status === 'approved') {
                $channel->searchable();
            }
        } catch (\Exception $e) {
            \Log::error('Algolia update failed: ' . $e->getMessage());
        }

        return $this->successResponse(
            $this->formatChannelDetailResponse($channel, false),
            'Channel updated successfully'
        );

    } catch (\Exception $e) {
        \Log::error('Channel update failed: ' . $e->getMessage());
        return $this->errorResponse('Channel update failed: ' . $e->getMessage(), 'UPDATE_FAILED', 500);
    }
}
```

---

## Fix #5: destroy() Method (Lines 451-513)

Replace the first part of this method (lines 451-466):

```php
public function destroy(string $id): JsonResponse
{
    $user = $this->getAuthUser();
    if (!$user) {
        return $this->unauthorizedResponse('Authentication required');
    }

    // Try firebase_id first, fallback to id
    $channel = PlatformChannel::where('firebase_id', $id)->first();
    
    if (!$channel && is_numeric($id)) {
        $channel = PlatformChannel::find((int)$id);
    }
    
    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    // Check ownership
    if ($channel->user_id !== $user->id) {
        return $this->forbiddenResponse('You can only delete your own channel');
    }

    try {
        // Soft delete the channel
        $channel->delete();

        // Remove from Algolia
        try {
            $channel->unsearchable();
        } catch (\Exception $e) {
            \Log::error('Algolia removal failed: ' . $e->getMessage());
        }

        // Delete from S3 (async - don't block response if it fails)
        try {
            $s3Service = app(\App\Services\Api\S3Service::class);

            // Delete avatar
            if ($channel->profile_url) {
                $avatarPath = "{$channel->id}/avatar.png";
                $s3Service->deleteFile($avatarPath);
            }

            // Delete banner
            if ($channel->banner_url) {
                $bannerPath = "{$channel->id}/banner.png";
                $s3Service->deleteFile($bannerPath);
            }
        } catch (\Exception $e) {
            \Log::error('S3 deletion failed (non-blocking): ' . $e->getMessage());
        }

        // Delete all subscriptions to this channel
        Subscription::where('channel_id', $channel->id)->delete();

        // Note: Videos are not automatically deleted - they remain in the system
        // This is intentional to preserve video data even if channel is deleted

        return $this->successResponse(
            ['channel_id' => $id],
            'Channel deleted successfully'
        );

    } catch (\Exception $e) {
        \Log::error('Channel deletion failed: ' . $e->getMessage());
        return $this->errorResponse('Channel deletion failed: ' . $e->getMessage(), 'DELETE_FAILED', 500);
    }
}
```

---

## Optional Enhancement: Helper Method to Reduce Duplication

Add this private method to the class (around line 590, after `formatVideoResponse`):

```php
/**
 * Find a channel by firebase_id or numeric id
 * Supports both firebase_id and numeric database IDs for backward compatibility
 *
 * @param string $id
 * @param bool $requireApproved If true, only return approved channels
 * @return PlatformChannel|null
 */
private function findChannelById(string $id, bool $requireApproved = false)
{
    // Try firebase_id first (primary lookup for API clients)
    $query = PlatformChannel::where('firebase_id', $id);
    
    if ($requireApproved) {
        $query->where('status', 'approved');
    }
    
    $channel = $query->first();

    // Fallback to integer id if not found and parameter is numeric
    if (!$channel && is_numeric($id)) {
        $query = PlatformChannel::where('id', (int)$id);
        
        if ($requireApproved) {
            $query->where('status', 'approved');
        }
        
        $channel = $query->first();
    }

    return $channel;
}
```

Then simplify the methods:

```php
public function show(string $id): JsonResponse
{
    $channel = $this->findChannelById($id, true);

    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    $user = $this->getAuthUser();
    $isSubscribed = false;

    if ($user) {
        $isSubscribed = Subscription::where('user_id', $user->id)
            ->where('channel_id', $channel->id)
            ->exists();
    }

    return $this->successResponse(
        $this->formatChannelDetailResponse($channel, $isSubscribed),
        'Channel retrieved successfully'
    );
}

public function videos(Request $request, string $id): JsonResponse
{
    $channel = $this->findChannelById($id);

    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    // ... rest of method unchanged
}

public function toggleSubscription(Request $request, string $id): JsonResponse
{
    $user = $this->getAuthUser();
    if (!$user) {
        return $this->unauthorizedResponse('Authentication required');
    }

    $channel = $this->findChannelById($id);
    
    if (!$channel) {
        return $this->notFoundResponse('Channel not found');
    }

    // ... rest of method unchanged
}

// Apply same pattern to update() and destroy()
```

---

## Verification Commands

```bash
# Navigate to project
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Get a test channel's firebase_id
php artisan tinker
>>> $ch = \App\Models\PlatformChannel::where('status', 'approved')->first();
>>> echo $ch->firebase_id;
0GTVpPX89Ec77m4pyYdv
>>> exit

# Test the API (should return 200 after fix)
curl -X GET "http://localhost:8081/api/v1/channels/0GTVpPX89Ec77m4pyYdv" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Test with numeric ID for backward compatibility (should also return 200)
curl -X GET "http://localhost:8081/api/v1/channels/20" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Test invalid ID (should return 404)
curl -X GET "http://localhost:8081/api/v1/channels/invalid" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Deployment Steps

1. **Backup Database**:
   ```bash
   mysqldump -u root -p jewtube > ~/backup_channel_api_$(date +%Y%m%d_%H%M%S).sql
   ```

2. **Update File**:
   - Edit `JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`
   - Apply all 5 fixes above (or use helper method approach)

3. **Test Locally**:
   ```bash
   php artisan serve --port=8081
   # Run verification commands above
   ```

4. **Commit Changes**:
   ```bash
   git add JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php
   git commit -m "Fix: Accept firebase_id in Channel API endpoints

   - Update show() to query by firebase_id first, fallback to numeric id
   - Update videos() endpoint with same logic
   - Update toggleSubscription() with same logic
   - Update update() endpoint with same logic
   - Update destroy() endpoint with same logic
   - Maintains backward compatibility with numeric IDs
   
   Fixes 404/502 errors when Flutter app requests channels by firebase_id"
   ```

5. **Deploy to Production**:
   ```bash
   git push origin main
   # Deploy using your deployment process
   ```

6. **Monitor Logs**:
   ```bash
   # Watch for errors
   tail -f storage/logs/laravel.log
   ```

---

## Expected Results After Fix

| Test Case | Before Fix | After Fix |
|-----------|-----------|-----------|
| Get channel by firebase_id | 404 | 200 |
| Get channel by numeric id | 200 | 200 |
| Get channel videos | 404 | 200 |
| Toggle subscription | 404 | 200 |
| Update channel | 404 | 200 |
| Delete channel | 404 | 200 |

---

## Troubleshooting

### Still Getting 404

1. **Check database**:
   ```bash
   php artisan tinker
   >>> \App\Models\PlatformChannel::where('status', 'approved')->first();
   >>> // Copy the firebase_id and try the API again
   ```

2. **Check API logs**:
   ```bash
   tail -100 storage/logs/laravel.log | grep -i channel
   ```

3. **Verify file was saved**:
   ```bash
   grep "firebase_id" JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php
   // Should show multiple matches
   ```

### Getting 502 Errors

1. **Check PHP errors**:
   ```bash
   # Terminal running Laravel
   # Look for PHP errors
   ```

2. **Check syntax**:
   ```bash
   php -l JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php
   // Should output "No syntax errors detected"
   ```

3. **Clear cache**:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

---

## Summary

- **5 methods** need updating in **1 file**
- Changes are **backward compatible** (numeric IDs still work)
- **No database** changes required
- **No Flutter app** changes needed
- Estimated **fix time: 15 minutes**
- Estimated **test time: 30 minutes**
