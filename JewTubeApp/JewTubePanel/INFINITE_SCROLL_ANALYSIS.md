# Infinite Scroll Pagination Implementation Analysis

## Overview
The home page implements infinite scroll pagination using a JavaScript scroll event listener that triggers AJAX requests to load additional content. This document provides the complete pattern to replicate on recent-videos and recent-channels pages.

---

## 1. JavaScript Pattern (Complete Implementation)

### Location in Code
File: `resources/views/platform/home.blade.php` (Lines 135-248)

### Key Components

#### 1.1 State Variables
```javascript
// Track current pagination state
let currentPage = {{ $videos->currentPage() }};          // Starting page (usually 1)
let lastPage = {{ $videos->lastPage() }};                // Total number of pages
let isLoading = false;                                    // Prevent duplicate requests during loading
let seed = new URLSearchParams(window.location.search).get('seed') || Date.now();
```

**Important Notes:**
- `currentPage` is initialized from Laravel's paginator
- `lastPage` determines when to stop loading
- `isLoading` flag prevents race conditions
- `seed` parameter is optional (used for consistent randomization but not required for recent-videos/channels)

#### 1.2 Helper Functions

```javascript
// Format view count
function formatViews(views) {
    if (views >= 1000000) {
        return (views / 1000000).toFixed(1) + 'M views';
    } else if (views >= 1000) {
        return (views / 1000).toFixed(1) + 'K views';
    } else {
        return views + ' views';
    }
}

// Format duration (video length)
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

// Initialize formatting on page load
document.querySelectorAll('[data-views]').forEach(el => {
    const views = parseInt(el.dataset.views);
    el.textContent = formatViews(views);
});

document.querySelectorAll('[data-duration]').forEach(el => {
    const duration = parseInt(el.dataset.duration);
    el.textContent = formatDuration(duration);
});
```

#### 1.3 Main Load Function

```javascript
function loadMoreVideos() {
    // Guard clauses: prevent loading if already loading or at last page
    if (isLoading || currentPage >= lastPage) return;

    // Set loading state
    isLoading = true;
    document.getElementById('loading-spinner').classList.remove('hidden');

    // Calculate next page
    const nextPage = currentPage + 1;
    
    // Build request URL with pagination and optional parameters
    const url = new URL(window.location.href);
    url.searchParams.set('page', nextPage);
    url.searchParams.set('seed', seed);

    // Make AJAX request
    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'  // Identifies as AJAX for Laravel
        }
    })
    .then(response => response.text())
    .then(html => {
        // Parse returned HTML
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html;

        // Extract new video cards
        const newVideos = tempDiv.querySelectorAll('.video-card');
        const videoContainer = document.getElementById('video-container');

        // Append new videos to container
        newVideos.forEach(video => {
            videoContainer.appendChild(video);
        });

        // Format newly loaded video data
        document.querySelectorAll('[data-views]').forEach(el => {
            if (!el.textContent.includes('views')) {
                const views = parseInt(el.dataset.views);
                el.textContent = formatViews(views);
            }
        });

        document.querySelectorAll('[data-duration]').forEach(el => {
            if (!el.textContent.includes(':')) {
                const duration = parseInt(el.dataset.duration);
                el.textContent = formatDuration(duration);
            }
        });

        // Update state and hide spinner
        currentPage = nextPage;
        isLoading = false;
        document.getElementById('loading-spinner').classList.add('hidden');
    })
    .catch(error => {
        console.error('Error loading more videos:', error);
        isLoading = false;
        document.getElementById('loading-spinner').classList.add('hidden');
    });
}
```

#### 1.4 Scroll Event Listener

```javascript
// Trigger loading when user scrolls near bottom
window.addEventListener('scroll', () => {
    // Trigger when user is 1000px from bottom
    if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
        loadMoreVideos();
    }
});
```

**Threshold Explanation:**
- `window.innerHeight`: Height of visible viewport
- `window.scrollY`: Current scroll position from top
- `document.body.offsetHeight`: Total page height
- `-1000`: Pixels from bottom to trigger loading (adjustable)

#### 1.5 URL Seed Management (Optional)

```javascript
// Update URL with seed parameter if not present
if (!new URLSearchParams(window.location.search).get('seed')) {
    const url = new URL(window.location.href);
    url.searchParams.set('seed', seed);
    window.history.replaceState(null, null, url);
}
```

---

## 2. Required HTML Structure

### 2.1 Container Element
```blade
<!-- Video Grid Container - MUST have id="video-container" -->
<div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @include('platform.partials.video-list')
</div>
```

**Requirements:**
- ID must be `video-container`
- Must contain grid layout class
- Uses Blade's @include for initial content

### 2.2 Loading Spinner
```blade
<!-- Loading spinner for infinite scroll -->
<div id="loading-spinner" class="hidden text-center py-8">
    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
</div>
```

**Requirements:**
- ID must be `loading-spinner`
- Must have `hidden` class initially
- Shows when content is loading, hidden when done

### 2.3 Video Card Elements (in partial)
Required data attributes for formatting:
```blade
<!-- Data attributes needed for JavaScript formatting -->
<span class="video-duration" data-duration="{{ $video->getDuration() }}">
    {{ $video->getFormattedDuration() }}
</span>

<span data-views="{{ $video->getViewsCount() }}">
    {{ $video->getFormattedViews() }} views
</span>
```

---

## 3. Controller AJAX Response Handling

### Current Implementation
File: `app/Http/Controllers/Platform/HomeController.php` (Lines 173-176)

```php
// Check if it's an AJAX request for infinite scroll
if ($request->ajax()) {
    return view('platform.partials.video-list', compact('videos', 'channels'))->render();
}

return view('platform.home', compact('videos', 'channels', 'categories', 'selectedCategory'));
```

**How It Works:**
1. Controller detects AJAX request via `X-Requested-With: XMLHttpRequest` header
2. Returns only the partial view (just video cards)
3. JavaScript parses this HTML and appends to container

### Key Points for recent-videos and recent-channels:
- Both controllers already support AJAX responses
- They already append query parameters to pagination
- They use manual pagination compatible with AJAX

---

## 4. Implementation Pattern Summary

### Step 1: Blade Template Structure
```blade
@section('content')
    <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @include('platform.partials.video-list')  <!-- or custom partial for channels -->
    </div>
    
    <div id="loading-spinner" class="hidden text-center py-8">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
    </div>
@endsection
```

### Step 2: JavaScript Implementation
```javascript
@push('scripts')
<script>
    let currentPage = {{ $videos->currentPage() }};
    let lastPage = {{ $videos->lastPage() }};
    let isLoading = false;

    function loadMore() {
        if (isLoading || currentPage >= lastPage) return;

        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', nextPage);
        // Preserve other query params like 'search', 'perPage', etc
        for (const [key, value] of Object.entries(urlParams)) {
            url.searchParams.set(key, value);
        }

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;
            
            const newItems = tempDiv.querySelectorAll('.video-card'); // or appropriate selector
            const container = document.getElementById('video-container');
            
            newItems.forEach(item => {
                container.appendChild(item);
            });
            
            currentPage = nextPage;
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        })
        .catch(error => {
            console.error('Error loading more:', error);
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        });
    }

    window.addEventListener('scroll', () => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
            loadMore();
        }
    });
</script>
@endpush
```

### Step 3: Controller AJAX Detection
```php
public function recentVideos(Request $request)
{
    // ... existing logic ...
    
    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos', 'channels'))->render();
    }
    
    return view('platform.recent-videos', compact('videos', 'channels', ...));
}
```

---

## 5. Key Differences for recent-videos vs recent-channels

### recent-videos Page
- Uses video-list partial (already compatible)
- Preserves search parameter in AJAX requests
- Current implementation: Uses traditional pagination buttons

### recent-channels Page
- Uses custom channel cards (not video-list partial)
- Would need custom selector for channel cards
- Preserves search and perPage parameters

### Required HTML Selector Adjustments
For **recent-channels**, change:
```javascript
// Instead of:
const newItems = tempDiv.querySelectorAll('.video-card');

// Use:
const newItems = tempDiv.querySelectorAll('div.bg-white.rounded-lg.shadow-md');
// Or add a class to channel cards in the template
```

---

## 6. Query Parameters Preservation

The home page doesn't preserve query parameters, but recent pages should:

```javascript
// Capture current query parameters
const urlParams = new URLSearchParams(window.location.search);

// When making next request:
const url = new URL(window.location.href);
url.searchParams.set('page', nextPage);

// For search parameter:
if (urlParams.get('search')) {
    url.searchParams.set('search', urlParams.get('search'));
}

// For perPage parameter:
if (urlParams.get('perPage')) {
    url.searchParams.set('perPage', urlParams.get('perPage'));
}
```

---

## 7. Testing Checklist

- [ ] Scroll to bottom of first page
- [ ] Loading spinner appears
- [ ] New content loads and appends
- [ ] Scroll continues to work for subsequent pages
- [ ] Stops loading at last page
- [ ] Search filter preserved across pagination
- [ ] No duplicate content loaded
- [ ] No JavaScript errors in console

---

## 8. Browser Compatibility

The implementation uses:
- `fetch()` API - IE 11 not supported (use polyfill if needed)
- `URL` API - IE not fully supported (consider compatibility)
- Modern DOM methods - Modern browsers supported

For IE 11 support, would need XMLHttpRequest fallback instead of fetch.

---

## 9. Performance Considerations

1. **Scroll Threshold**: Currently 1000px from bottom
   - Adjust based on item height and desired preload
   - Smaller = earlier loading (better UX)
   - Larger = less requests

2. **Request Debouncing**: Current implementation prevents duplicate with `isLoading` flag
   - Works well for typical scroll speeds
   - Consider throttling for very fast scrolling

3. **Memory**: Each append keeps HTML in memory
   - For very long sessions, consider virtual scrolling
   - Current approach suitable for typical usage

4. **Caching**: Already handled by controllers
   - Recent-videos: 5 minute cache
   - Recent-channels: 5 minute cache

---

## 10. Common Issues & Debugging

### Issue: Loading spinner stays visible
**Solution**: Check network request in DevTools, ensure AJAX header is sent

### Issue: New content doesn't append
**Solution**: Verify selector matches video-card or channel elements

### Issue: Parameters lost on next page
**Solution**: Ensure URL building preserves all query parameters

### Issue: Page stops loading before end
**Solution**: Check `lastPage` value and scroll threshold

