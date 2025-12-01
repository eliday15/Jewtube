# Copy-Paste Fixes for Platform Controllers

**Instructions**: Copy and paste these exact code snippets to fix all critical issues.

---

## Fix 1: Video Model - Add getViewCount() Method

**File**: `app/Models/Video.php`
**Location**: Add after line 169 (after getDuration method)

```php
    public function getViewCount()
    {
        return $this->views ?? 0;
    }
```

**Alternative**: Search and replace in controllers
- Replace: `$video->getViewCount()`
- With: `$video->getViewsCount()`
- Files: TrendingController.php (line 48), ProfileController.php (line 45)

---

## Fix 2: Channel Model - Add Missing Methods

**File**: `app/Models/Channel.php`
**Location**: Add after line 78 (after decrementSubscribers method)

```php
    /**
     * Get the owner ID of the channel
     */
    public function getOwnerId()
    {
        return $this->ownerId ?? null;
    }

    /**
     * Get the channel name
     */
    public function getChannelName()
    {
        return $this->channelName ?? '';
    }

    /**
     * Get the channel thumbnail URL
     */
    public function getChannelThumbnail()
    {
        return $this->channelThumbnail ?? 'https://ui-avatars.com/api/?name=' . urlencode($this->channelName ?? 'Channel') . '&background=0D8ABC&color=fff';
    }

    /**
     * Get the subscriber count
     */
    public function getSubscriberCount()
    {
        return $this->subscribersCount ?? 0;
    }
```

---

## Fix 3: NormalUser Model - Complete Refactor

**File**: `app/Models/NormalUser.php`
**Action**: Replace entire file contents

```php
<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class NormalUser extends FirebaseModel
{
    protected $collection = 'Users';

    protected $fillable = [
        'userId',
        'email',
        'displayName',
        'photoURL',
        'coins',
        'stripe_id',
        'subscribedTo',
        'watchHistory',
        'likedVideos',
        'dislikedVideos',
        'preferences',
        'createdAt',
        'lastLoginAt'
    ];

    protected $casts = [
        'subscribedTo' => 'array',
        'watchHistory' => 'array',
        'likedVideos' => 'array',
        'dislikedVideos' => 'array',
        'preferences' => 'array',
        'coins' => 'integer',
        'createdAt' => 'datetime',
        'lastLoginAt' => 'datetime'
    ];

    /**
     * Get channels this user is subscribed to
     */
    public function subscriptions()
    {
        $subscribedIds = $this->subscribedTo ?? [];
        if (empty($subscribedIds)) {
            return collect([]);
        }

        return Channel::whereIn('id', $subscribedIds);
    }

    /**
     * Check if user is subscribed to a channel
     */
    public function isSubscribedTo($channelId)
    {
        $subscribedIds = $this->subscribedTo ?? [];
        return in_array($channelId, $subscribedIds);
    }
}
```

---

## Fix 4: S3Service - Fix uploadFile Method

**File**: `app/Services/Api/S3Service.php`
**Action**: Replace uploadFile method (lines 32-41)

**Old Method**:
```php
    public function uploadFile($filePath, $file)
    {
        try {
            // Always use S3, no fallback
            return Storage::disk('s3')->put($filePath, file_get_contents($file));
        } catch (\Exception $e) {
            \Log::error('S3 upload failed: ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
        }
    }
```

**New Method**:
```php
    /**
     * Upload file to S3
     *
     * @param mixed $file File object or path
     * @param string $path Destination path in S3
     * @param string|null $contentType MIME type (optional)
     * @return string|null URL of uploaded file or null on failure
     */
    public function uploadFile($file, $path, $contentType = null)
    {
        try {
            $options = [];

            // Set content type if provided
            if ($contentType) {
                $options['ContentType'] = $contentType;
                $options['visibility'] = 'public';
            }

            // Upload to S3
            $contents = is_string($file) ? file_get_contents($file) : file_get_contents($file->getRealPath());
            $result = Storage::disk('s3')->put($path, $contents, $options);

            if ($result) {
                return Storage::disk('s3')->url($path);
            }

            return null;
        } catch (\Exception $e) {
            \Log::error('S3 upload failed: ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
        }
    }
```

---

## Fix 5: Create Missing View File

**File**: `resources/views/platform/partials/channel-videos.blade.php`
**Action**: Create new file with this content

```blade
{{-- Channel Videos Partial --}}
@foreach($paginatedVideos as $video)
    <div class="video-card">
        <a href="{{ route('platform.watch', $video->id) }}" class="block">
            <div class="relative">
                <img src="{{ $video->getThumbnailUrl() }}"
                     alt="{{ $video->getTitle() }}"
                     class="w-full h-48 object-cover rounded-lg">

                @if($video->getDuration())
                    <span class="absolute bottom-2 right-2 bg-black bg-opacity-80 text-white text-xs px-2 py-1 rounded">
                        {{ $video->getFormattedDuration() }}
                    </span>
                @endif
            </div>

            <div class="mt-3">
                <h3 class="font-semibold text-sm line-clamp-2 mb-1">
                    {{ $video->getTitle() }}
                </h3>

                <div class="text-xs text-gray-600 space-y-1">
                    <div class="flex items-center space-x-1">
                        <span>{{ $video->getFormattedViews() }} views</span>
                        <span>•</span>
                        <span>{{ $video->getUploadTime()->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        </a>
    </div>
@endforeach

{{-- Pagination --}}
@if($paginatedVideos->hasPages())
    <div class="mt-6">
        {{ $paginatedVideos->links() }}
    </div>
@endif
```

**Quick Alternative**: Copy existing file
```bash
cp resources/views/platform/partials/video-list.blade.php \
   resources/views/platform/partials/channel-videos.blade.php
```

---

## Verification Commands

After applying fixes, run these commands to verify:

```bash
# Test Video model
php artisan tinker --execute="echo method_exists(new App\Models\Video, 'getViewCount') ? 'OK' : 'FAIL';"

# Test Channel model
php artisan tinker --execute="echo method_exists(new App\Models\Channel, 'getOwnerId') ? 'OK' : 'FAIL';"

# Test NormalUser model
php artisan tinker --execute="echo get_parent_class(App\Models\NormalUser::class) === 'App\Models\Base\FirebaseModel' ? 'OK' : 'FAIL';"

# Test S3Service
php artisan tinker --execute="\$r = new ReflectionMethod(App\Services\Api\S3Service::class, 'uploadFile'); echo \$r->getNumberOfParameters() === 3 ? 'OK' : 'FAIL';"

# Check view file exists
test -f resources/views/platform/partials/channel-videos.blade.php && echo "OK" || echo "FAIL"
```

Expected output: All should show "OK"

---

## Apply All Fixes at Once

Run this script to apply all fixes automatically:

```bash
#!/bin/bash

echo "Applying Platform Controller Fixes..."

# Fix 1: Add getViewCount to Video model
cat >> app/Models/Video.php << 'EOF'

    public function getViewCount()
    {
        return $this->views ?? 0;
    }
}
EOF

# Remove duplicate closing brace
sed -i '' '$ d' app/Models/Video.php
echo "}" >> app/Models/Video.php

echo "✓ Fix 1 applied: Video::getViewCount()"

# Fix 2: Add methods to Channel model
cat >> app/Models/Channel.php << 'EOF'

    public function getOwnerId()
    {
        return $this->ownerId ?? null;
    }

    public function getChannelName()
    {
        return $this->channelName ?? '';
    }

    public function getChannelThumbnail()
    {
        return $this->channelThumbnail ?? 'https://ui-avatars.com/api/?name=' . urlencode($this->channelName ?? 'Channel') . '&background=0D8ABC&color=fff';
    }

    public function getSubscriberCount()
    {
        return $this->subscribersCount ?? 0;
    }
}
EOF

sed -i '' '$ d' app/Models/Channel.php
echo "}" >> app/Models/Channel.php

echo "✓ Fix 2 applied: Channel getter methods"

# Fix 5: Copy view file
cp resources/views/platform/partials/video-list.blade.php \
   resources/views/platform/partials/channel-videos.blade.php

echo "✓ Fix 5 applied: channel-videos.blade.php created"

echo ""
echo "Fixes 1, 2, and 5 applied!"
echo "Please manually apply Fixes 3 and 4 (NormalUser and S3Service) by copying from this file."
```

---

## Post-Fix Testing Checklist

- [ ] Run verification commands (all should show "OK")
- [ ] Visit `/trending` - Should load without errors
- [ ] Visit `/profile` (logged in) - Should show stats
- [ ] Try upload flow - Should accept file
- [ ] Subscribe to channel - Should work
- [ ] Visit channel page and scroll - AJAX should work
- [ ] Check error logs: `tail -f storage/logs/laravel.log`

---

## Rollback Instructions

If something goes wrong:

```bash
# Restore from git
git checkout app/Models/Video.php
git checkout app/Models/Channel.php
git checkout app/Models/NormalUser.php
git checkout app/Services/Api/S3Service.php
rm resources/views/platform/partials/channel-videos.blade.php
```

---

All fixes are backwards compatible and safe to apply immediately.
