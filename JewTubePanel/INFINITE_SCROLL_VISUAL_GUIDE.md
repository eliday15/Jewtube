# Infinite Scroll - Visual Implementation Guide

## Complete JavaScript Code (Copy & Paste Ready)

### Minimal Version (For channels, without formatters)
```javascript
@push('scripts')
<script>
    let currentPage = {{ $data->currentPage() }};
    let lastPage = {{ $data->lastPage() }};
    let isLoading = false;

    function loadMore() {
        if (isLoading || currentPage >= lastPage) return;
        
        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');
        
        const url = new URL(window.location.href);
        url.searchParams.set('page', currentPage + 1);
        
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                const div = document.createElement('div');
                div.innerHTML = html;
                document.getElementById('video-container').append(...div.querySelectorAll('.item-class'));
                currentPage++;
                isLoading = false;
                document.getElementById('loading-spinner').classList.add('hidden');
            })
            .catch(e => {
                console.error(e);
                isLoading = false;
                document.getElementById('loading-spinner').classList.add('hidden');
            });
    }

    window.addEventListener('scroll', () => {
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 1000) {
            loadMore();
        }
    });
</script>
@endpush
```

### Full Version (For videos, with formatters)
```javascript
@push('scripts')
<script>
    function formatViews(views) {
        if (views >= 1000000) return (views / 1000000).toFixed(1) + 'M views';
        if (views >= 1000) return (views / 1000).toFixed(1) + 'K views';
        return views + ' views';
    }

    function formatDuration(ms) {
        const s = Math.floor(ms / 1000);
        const m = Math.floor(s / 60);
        const h = Math.floor(m / 60);
        
        if (h > 0) {
            return `${h}:${(m % 60).toString().padStart(2, '0')}:${(s % 60).toString().padStart(2, '0')}`;
        }
        return `${m}:${(s % 60).toString().padStart(2, '0')}`;
    }

    // Format existing content
    document.querySelectorAll('[data-views]').forEach(el => {
        el.textContent = formatViews(parseInt(el.dataset.views));
    });
    document.querySelectorAll('[data-duration]').forEach(el => {
        el.textContent = formatDuration(parseInt(el.dataset.duration));
    });

    let currentPage = {{ $data->currentPage() }};
    let lastPage = {{ $data->lastPage() }};
    let isLoading = false;

    function loadMore() {
        if (isLoading || currentPage >= lastPage) return;
        
        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');
        
        const url = new URL(window.location.href);
        url.searchParams.set('page', currentPage + 1);
        
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                const div = document.createElement('div');
                div.innerHTML = html;
                
                div.querySelectorAll('.video-card').forEach(card => {
                    document.getElementById('video-container').appendChild(card);
                });
                
                document.querySelectorAll('[data-views]').forEach(el => {
                    if (!el.textContent.includes('views')) {
                        el.textContent = formatViews(parseInt(el.dataset.views));
                    }
                });
                document.querySelectorAll('[data-duration]').forEach(el => {
                    if (!el.textContent.includes(':')) {
                        el.textContent = formatDuration(parseInt(el.dataset.duration));
                    }
                });
                
                currentPage++;
                isLoading = false;
                document.getElementById('loading-spinner').classList.add('hidden');
            })
            .catch(e => {
                console.error(e);
                isLoading = false;
                document.getElementById('loading-spinner').classList.add('hidden');
            });
    }

    window.addEventListener('scroll', () => {
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 1000) {
            loadMore();
        }
    });
</script>
@endpush
```

## Complete HTML Structure (Copy & Paste Ready)

### For Videos
```blade
@if($videos && $videos->count() > 0)
    <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
        @include('platform.partials.video-list')
    </div>

    <div id="loading-spinner" class="hidden text-center py-8">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
    </div>
@else
    <div class="bg-white rounded-lg shadow-md border border-gray-200 py-16">
        <div class="text-center">
            <i class="fas fa-film text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-500 mb-2">No videos found</p>
        </div>
    </div>
@endif
```

### For Channels
```blade
@if($channels && $channels->count() > 0)
    <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-6">
        @include('platform.partials.channels-list')
    </div>

    <div id="loading-spinner" class="hidden text-center py-8">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
    </div>
@else
    <div class="bg-white rounded-lg shadow-md border border-gray-200 py-16">
        <div class="text-center">
            <i class="fas fa-play-circle text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-500 mb-2">No channels found</p>
        </div>
    </div>
@endif
```

## State Machine Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                     INITIAL STATE                               │
│  currentPage = 1                                                │
│  lastPage = 5                                                   │
│  isLoading = false                                              │
└─────────────────────────────────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│              USER SCROLLS TO TRIGGER POINT                      │
│  window.innerHeight + window.scrollY >= offsetHeight - 1000     │
└─────────────────────────────────────────────────────────────────┘
                            │
                            ▼
                   ┌─────────────────┐
                   │  Check Guards   │
                   └─────────────────┘
                      │           │
        isLoading?    │           │    currentPage >= lastPage?
         YES    ──────┘           └──── YES
         │                              │
         ▼                              ▼
    RETURN (STOP)               RETURN (STOP)
                                  
         NO                           NO
         │                            │
         └────────────────┬───────────┘
                          ▼
        ┌──────────────────────────────────────┐
        │  Set isLoading = true                │
        │  Show loading-spinner                │
        │  Fetch next page (AJAX)              │
        └──────────────────────────────────────┘
                          │
                          ▼
                   ┌─────────────────┐
                   │  Receive HTML   │
                   └─────────────────┘
                          │
                          ▼
        ┌──────────────────────────────────────┐
        │  Parse HTML                          │
        │  Extract items                       │
        │  Append to container                 │
        │  Format new content                  │
        └──────────────────────────────────────┘
                          │
                          ▼
        ┌──────────────────────────────────────┐
        │  currentPage++                       │
        │  Set isLoading = false               │
        │  Hide loading-spinner                │
        └──────────────────────────────────────┘
                          │
                          ▼
                  ┌─────────────────┐
                  │  Ready for next │
                  │  scroll event   │
                  └─────────────────┘
```

## Scroll Calculation Visualization

```
┌────────────────────────────────────────────────────────────────┐
│ VIEWPORT (what you see)                                        │
│ ┌──────────────────────────────────────────────────────────┐  │
│ │ Page content visible in browser window                  │  │
│ │ (innerHeight = 800px)                                   │  │
│ └──────────────────────────────────────────────────────────┘  │
└────────────────────────────────────────────────────────────────┘
                           ▼ scrollY = 2500px
                      
┌────────────────────────────────────────────────────────────────┐
│ SCROLLABLE CONTENT (above viewport, already scrolled past)    │
│ ┌──────────────────────────────────────────────────────────┐  │
│ │ 2500px of content scrolled up and out of view           │  │
│ └──────────────────────────────────────────────────────────┘  │
│                                                                │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  TOTAL DISTANCE FROM TOP:                                     │
│  innerHeight (800) + scrollY (2500) = 3300px                │
│                                                                │
│  TOTAL PAGE HEIGHT: 5200px                                    │
│                                                                │
│  TRIGGER POINT: 5200 - 1000 = 4200px                         │
│                                                                │
│  CHECK: 3300 >= 4200? NO ✗                                   │
│  (User still 900px from trigger)                             │
│                                                                │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  USER SCROLLS MORE...                                         │
│  New scrollY = 3400px                                         │
│                                                                │
│  TOTAL DISTANCE: 800 + 3400 = 4200px                         │
│  TRIGGER POINT: 4200px                                       │
│                                                                │
│  CHECK: 4200 >= 4200? YES ✓                                  │
│  (Exactly at trigger point!)                                 │
│  LOAD NEXT PAGE!                                             │
│                                                                │
└────────────────────────────────────────────────────────────────┘
```

## Request/Response Cycle

```
CLIENT SIDE                              SERVER SIDE
═══════════════════════════════════════════════════════════════════

1. Page Load
   GET /recent-videos
                                         ▶ Render full page
                                         ▶ Include initial items
                                         ▶ Pass pagination info
                     ◀ HTML (full page)

2. User Scrolls
   Set isLoading = true
   Show spinner

3. AJAX Request
   Fetch /recent-videos?page=2
   Header: X-Requested-With: XMLHttpRequest
                                         ▶ Detect AJAX header
                                         ▶ Fetch page 2 items
                                         ▶ Return ONLY partial
                     ◀ HTML (items only)

4. JavaScript Process
   Parse HTML
   Extract items
   Append to container
   Format content
   Set isLoading = false
   Hide spinner
   
5. Ready for Next Load
   If scroll continues...
   Repeat step 3
```

## HTML Structure Breakdown

### Container with IDs
```
<div id="video-container" class="grid ...">
    ↑ MUST be "video-container"
    ↑ Contains all items
    ↑ Each item appended here on scroll
    
    <div class="video-card">...</div>   ← Item 1
    <div class="video-card">...</div>   ← Item 2
    <div class="video-card">...</div>   ← Item 3
    
    After scroll:
    <div class="video-card">...</div>   ← Item 4 (appended)
    <div class="video-card">...</div>   ← Item 5 (appended)
</div>

<div id="loading-spinner" class="hidden ...">
    ↑ MUST be "loading-spinner"
    ↑ Starts with "hidden" class
    ↑ Shown when loading, hidden when done
    
    <div class="inline-block animate-spin ..."></div>
</div>
```

## Essential Selectors

| Selector | Used For | Purpose |
|----------|----------|---------|
| `#video-container` | Container | Where items are appended |
| `#loading-spinner` | Spinner | Shows while loading |
| `.video-card` | Items (videos) | What to extract and append |
| `.channel-card` | Items (channels) | What to extract and append |
| `[data-views]` | View counts | Optional formatting |
| `[data-duration]` | Durations | Optional formatting |

## Quick Copy-Paste Locations

### Recent Videos Implementation
1. HTML: Replace lines 16-32 in `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/recent-videos.blade.php`
2. JavaScript: Replace lines 136-176
3. State: Use `$videos->currentPage()` and `$videos->lastPage()`
4. Selector: `.video-card`

### Recent Channels Implementation
1. HTML: Replace lines 16-125 in `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/recent-channels.blade.php`
2. JavaScript: Add new @push('scripts') section
3. State: Use `$channels->currentPage()` and `$channels->lastPage()`
4. Selector: `.channel-card`
5. Partial: Create new `platform/partials/channels-list.blade.php`

## Parameter Preservation Example

```javascript
// Preserve search parameter
const params = new URLSearchParams(window.location.search);
const search = params.get('search');

// In loadMore() function:
const url = new URL(window.location.href);
url.searchParams.set('page', currentPage + 1);

if (search) {
    url.searchParams.set('search', search);
}

// Result URL: /recent-videos?page=2&search=laravel
```

## Error Handling Visualization

```
loadMore()
    │
    ├─► Guard check fails? → RETURN (no action)
    │
    ├─► Network request
    │       │
    │       ├─► Success ─► Parse and append
    │       │
    │       └─► Error ─┐
    │                   │
    │                   ├─► console.error(message)
    │                   ├─► isLoading = false
    │                   └─► Hide spinner
    │
    └─► Ready for next scroll
```

## Debugging Checklist

When infinite scroll doesn't work:

```
1. Check HTML
   □ <div id="video-container"> exists?
   □ <div id="loading-spinner"> exists?
   □ Spinner has class="hidden"?

2. Check JavaScript
   □ currentPage initialized?
   □ lastPage initialized?
   □ loadMore function defined?
   □ Scroll listener attached?

3. Check Network
   □ Fetch request being sent?
   □ AJAX header present?
   □ Server returns HTML?
   □ Status 200 OK?

4. Check Console
   □ Any JavaScript errors?
   □ loadMore() being called?
   □ Items being extracted?
   □ Items being appended?

5. Check DOM
   □ Spinner visibility toggled?
   □ New items in container?
   □ Items have correct class?

6. Check Controller
   □ AJAX detection working?
   □ Partial view returned?
   □ Pagination info correct?
```

## Common Threshold Values

```javascript
// Very early (1500px from bottom)
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1500)

// Default (1000px from bottom) - RECOMMENDED
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000)

// Late (500px from bottom)
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 500)

// Very late (100px from bottom)
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 100)
```

Choose based on:
- Smaller = Earlier loading (better UX)
- Larger = Fewer requests (better performance)
- Recommended: 1000px

