# Video Card Quick Reference - Copy & Paste Ready

## Standard Video Card - Complete Ready-to-Use Code

### Blade Template
```blade
@foreach($videos as $video)
    <div class="video-card group cursor-pointer" onclick="window.location.href='{{ route('platform.watch', $video->id) }}'">
        <div class="video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative">
            <img src="{{ $video->getThumbnailUrl() }}" alt="{{ $video->getTitle() }}" class="video-thumbnail transition-opacity duration-200" loading="lazy" decoding="async">
            @if($video->getDuration())
                <span class="video-duration" data-duration="{{ $video->getDuration() }}">{{ $video->getFormattedDuration() }}</span>
            @endif
            @if(isset($video->watchProgress) && $video->watchProgress > 0)
                <div class="video-progress" style="width: {{ $video->watchProgress }}%"></div>
            @endif
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
        </div>
        <div class="flex mt-3 px-1">
            <div class="flex-shrink-0 mr-3">
                <a href="{{ route('platform.channel', $video->getChannelId()) }}" onclick="event.stopPropagation();" class="block">
                    <img src="{{ $video->getChannelAvatarUrl() }}" alt="{{ $video->getChannelName() }}" class="channel-avatar hover:opacity-80 transition-opacity" loading="lazy" decoding="async">
                </a>
            </div>
            <div class="flex-1 pr-2">
                <h3 class="video-title mb-1">{{ $video->getTitle() }}</h3>
                <div class="video-metadata mb-0.5">
                    <a href="{{ route('platform.channel', $video->getChannelId()) }}" onclick="event.stopPropagation();" class="hover:text-gray-900">{{ $video->getChannelName() }}</a>
                    @if(isset($channels[$video->getChannelId()]) && $channels[$video->getChannelId()]->isVerified)
                        <svg class="inline-block w-3 h-3 ml-1 text-gray-600" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                    @endif
                </div>
                <div class="video-metadata">
                    <span data-views="{{ $video->getViewsCount() }}">{{ $video->getFormattedViews() }} views</span>
                    <span class="mx-1">•</span>
                    <span>{{ $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Unknown' }}</span>
                </div>
            </div>
            <div class="video-menu flex-shrink-0">
                <button class="p-1 hover:bg-gray-100 rounded-full" onclick="event.stopPropagation();">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
                </button>
            </div>
        </div>
    </div>
@endforeach
```

### CSS (add to @push('styles'))
```css
.video-thumbnail-container {
    position: relative;
    padding-bottom: 56.25%;
    background: #f0f0f0;
}

.video-thumbnail {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.video-duration {
    position: absolute;
    bottom: 4px;
    right: 4px;
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 2px 4px;
    font-size: 12px;
    font-weight: 500;
    border-radius: 2px;
}

.video-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 4px;
    background: #ff0000;
    transition: height 0.2s;
}

.video-card:hover .video-progress {
    height: 6px;
}

.channel-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
}

.video-title {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.25rem;
    max-height: 2.5rem;
    font-weight: 500;
    color: #030303;
}

.video-metadata {
    color: #606060;
    font-size: 14px;
    line-height: 1.2rem;
}

.video-card:hover .video-title {
    color: #030303;
}

.video-menu {
    opacity: 0;
    transition: opacity 0.2s;
}

.video-card:hover .video-menu {
    opacity: 1;
}

.video-card:hover .video-thumbnail {
    opacity: 0.85;
}
```

### JavaScript (add to @push('scripts'))
```javascript
function formatViews(views) {
    if (views >= 1000000) {
        return (views / 1000000).toFixed(1) + 'M views';
    } else if (views >= 1000) {
        return (views / 1000).toFixed(1) + 'K views';
    } else {
        return views + ' views';
    }
}

function formatDuration(milliseconds) {
    const seconds = Math.floor(milliseconds / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);

    if (hours > 0) {
        const mins = minutes % 60;
        const secs = seconds % 60;
        return `${hours}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    } else {
        const secs = seconds % 60;
        return `${minutes}:${secs.toString().padStart(2, '0')}`;
    }
}

document.querySelectorAll('[data-views]').forEach(el => {
    const views = parseInt(el.dataset.views);
    el.textContent = formatViews(views);
});

document.querySelectorAll('[data-duration]').forEach(el => {
    const duration = parseInt(el.dataset.duration);
    el.textContent = formatDuration(duration);
});
```

### Grid Container
```blade
<div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @include('platform.partials.video-list')
</div>
```

---

## Alternative: Recent Videos Card (Enhanced Admin Version)

```blade
@foreach ($videos as $video)
    @php
        $channel = $channels->get($video->getChannelId());
        $uploadTime = $video->getUploadTimeCarbon();
    @endphp
    <div class="bg-white rounded-lg overflow-hidden shadow-md hover:shadow-xl transition-shadow duration-300 cursor-pointer"
         onclick="window.location='{{ route('platform.watch', $video->id) }}'">
        <div class="relative aspect-video bg-gray-200">
            <img src="{{ $video->getThumbnailUrl() }}" alt="{{ $video->getTitle() }}" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/640x360?text=No+Thumbnail'">
            @if($video->getFormattedDuration())
                <span class="absolute bottom-2 right-2 bg-black bg-opacity-80 text-white text-xs font-medium px-2 py-1 rounded">{{ $video->getFormattedDuration() }}</span>
            @endif
        </div>
        <div class="p-3">
            <div class="flex gap-3">
                <div class="flex-shrink-0">
                    <img src="{{ $channel ? $channel->getChannelThumbnail() : $video->getChannelAvatarUrl() }}" alt="{{ $video->getChannelName() }}" class="w-9 h-9 rounded-full object-cover" onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($video->getChannelName()) }}&background=dc2626&color=fff&size=64'">
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-semibold text-sm text-gray-900 line-clamp-2 mb-1">{{ $video->getTitle() }}</h3>
                    <div class="flex items-center gap-1 text-xs text-gray-600 mb-1">
                        <span>{{ $video->getChannelName() }}</span>
                        @if($channel && $channel->isVerified())
                            <i class="fas fa-check-circle text-blue-500" title="Verified"></i>
                        @endif
                    </div>
                    <div class="text-xs text-gray-500 space-y-0.5">
                        <div class="flex items-center gap-1"><i class="fas fa-eye"></i> <span>{{ $video->getFormattedViews() }}</span></div>
                        @if($uploadTime)
                            <div class="flex items-center gap-1"><i class="fas fa-clock"></i> <span>{{ $uploadTime->diffForHumans() }}</span></div>
                        @endif
                    </div>
                    @if($video->category)
                        <div class="mt-2"><span class="inline-block bg-gray-100 text-gray-700 text-xs px-2 py-1 rounded">{{ $video->category }}</span></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach
```

---

## Key CSS Classes Reference

| Element | Classes |
|---------|---------|
| Video Card | `video-card group cursor-pointer` |
| Thumbnail Container | `video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative` |
| Title | `video-title mb-1` |
| Metadata | `video-metadata mb-0.5` or `video-metadata` |
| Channel Avatar | `channel-avatar hover:opacity-80 transition-opacity` |
| Duration Badge | `video-duration` (data-duration) |
| Menu Button | `video-menu flex-shrink-0` |
| Grid | `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4` |

---

## Video Model Methods Reference

```php
$video->getThumbnailUrl()           // String - Image URL
$video->getTitle()                  // String - Video title
$video->getDuration()               // Integer - Milliseconds
$video->getFormattedDuration()      // String - "HH:MM:SS" or "MM:SS"
$video->getChannelId()              // String - Channel ID
$video->getChannelName()            // String - Channel name
$video->getChannelAvatarUrl()       // String - Avatar URL
$video->getViewsCount()             // Integer - View count
$video->getFormattedViews()         // String - "1M views", "5K views"
$video->getUploadTimeCarbon()       // Carbon - Upload datetime
$video->watchProgress               // Integer 0-100 (optional)
$video->category                    // String (optional, recent videos only)
```

---

## Usage Examples

### In Home Page
```blade
@extends('platform.layouts.app')

@section('content')
    <div class="p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @include('platform.partials.video-list')
        </div>
    </div>
@endsection

@push('styles')
    <!-- Include CSS from above -->
@endpush

@push('scripts')
    <!-- Include JS from above -->
@endpush
```

### In Custom Page
```blade
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @foreach($videos as $video)
        <!-- Paste standard video card HTML here -->
    @endforeach
</div>
```

---

## Responsive Grid Breakdown

| Breakpoint | Columns | When |
|-----------|---------|------|
| Default (0px) | 1 | Mobile phones |
| sm (640px) | 2 | Tablets in portrait |
| lg (1024px) | 3 | Tablets in landscape, small desktops |
| xl (1280px) | 4 | Desktop and larger |

---

## Color Palette

- **Primary Accent:** `#ff0000` (Red - progress bar, subscribe)
- **Dark Text:** `#030303` (Title)
- **Medium Text:** `#606060` (Metadata)
- **Light Background:** `#f0f0f0` (Thumbnail fallback)
- **White:** `#ffffff` (Cards, text)
- **Gray Shades:** `#e5e7eb`, `#d1d5db`, `#9ca3af`, `#6b7280`

