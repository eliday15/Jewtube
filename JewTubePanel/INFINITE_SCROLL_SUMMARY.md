# Infinite Scroll Pagination - Implementation Summary

## Core JavaScript Pattern

### Complete Reusable Pattern (269 lines total)

```javascript
// 1. STATE VARIABLES
let currentPage = {{ $data->currentPage() }};          // Current page number
let lastPage = {{ $data->lastPage() }};                // Total pages
let isLoading = false;                                  // Prevent duplicate requests
let seed = new URLSearchParams(window.location.search).get('seed') || Date.now();

// 2. HELPER FUNCTIONS (Optional - for formatting views/duration)
function formatViews(views) {
    if (views >= 1000000) return (views / 1000000).toFixed(1) + 'M views';
    if (views >= 1000) return (views / 1000).toFixed(1) + 'K views';
    return views + ' views';
}

function formatDuration(milliseconds) {
    const seconds = Math.floor(milliseconds / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    
    if (hours > 0) {
        const mins = minutes % 60;
        const secs = seconds % 60;
        return `${hours}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    }
    const secs = seconds % 60;
    return `${minutes}:${secs.toString().padStart(2, '0')}`;
}

// 3. INITIALIZATION (Optional - format existing data on page load)
document.querySelectorAll('[data-views]').forEach(el => {
    el.textContent = formatViews(parseInt(el.dataset.views));
});

document.querySelectorAll('[data-duration]').forEach(el => {
    el.textContent = formatDuration(parseInt(el.dataset.duration));
});

// 4. MAIN LOAD FUNCTION
function loadMore() {
    if (isLoading || currentPage >= lastPage) return;  // Guard clauses
    
    isLoading = true;
    document.getElementById('loading-spinner').classList.remove('hidden');

    const nextPage = currentPage + 1;
    const url = new URL(window.location.href);
    url.searchParams.set('page', nextPage);
    url.searchParams.set('seed', seed);  // Optional: preserve seed

    fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.text())
    .then(html => {
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html;
        
        // Extract items (adjust selector as needed)
        const newItems = tempDiv.querySelectorAll('.video-card, .channel-card');
        const container = document.getElementById('video-container');
        
        newItems.forEach(item => container.appendChild(item));
        
        // Reformat new items (optional)
        document.querySelectorAll('[data-views]').forEach(el => {
            if (!el.textContent.includes('views')) {
                el.textContent = formatViews(parseInt(el.dataset.views));
            }
        });
        
        currentPage = nextPage;
        isLoading = false;
        document.getElementById('loading-spinner').classList.add('hidden');
    })
    .catch(error => {
        console.error('Load error:', error);
        isLoading = false;
        document.getElementById('loading-spinner').classList.add('hidden');
    });
}

// 5. SCROLL EVENT LISTENER
window.addEventListener('scroll', () => {
    // Trigger when 1000px from bottom
    if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
        loadMore();
    }
});
```

---

## Required HTML Elements

### Container Element (CRITICAL)
```html
<div id="video-container" class="grid ...">
    <!-- Initial content or @include partial -->
</div>
```

**Requirements:**
- ID must be `video-container`
- Can be any display type (grid, flex, block)
- Contains initial page content

### Loading Spinner (CRITICAL)
```html
<div id="loading-spinner" class="hidden text-center py-8">
    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
</div>
```

**Requirements:**
- ID must be `loading-spinner`
- Must have `hidden` class by default
- Custom spinner HTML can vary

### Item Selectors
```html
<!-- Each item needs identifying selector -->
<div class="video-card">...</div>    <!-- For videos -->
<div class="channel-card">...</div>  <!-- For channels -->
```

### Data Attributes (Optional)
```html
<span data-views="{{ $count }}">{{ formatCount }}</span>
<span data-duration="{{ $duration }}">{{ formatted }}</span>
```

---

## Controller Integration

### AJAX Detection
```php
if ($request->ajax()) {
    return view('platform.partials.item-list', compact('data'))->render();
}

return view('platform.page', compact('data'));
```

### Key Points
- Laravel detects AJAX via `X-Requested-With: XMLHttpRequest` header
- Returns only partial view (just items, no layout)
- Supports pagination data in Blade

---

## Implementation Checklist

### For Each Page (recent-videos, recent-channels, etc.)

- [ ] HTML Structure
  - [ ] Container with `id="video-container"`
  - [ ] Loading spinner with `id="loading-spinner"`
  - [ ] Item selectors (`.video-card` or `.channel-card`)
  - [ ] Data attributes if formatting needed

- [ ] JavaScript
  - [ ] Initialize state variables
  - [ ] Define load function
  - [ ] Attach scroll event listener
  - [ ] Handle formatting (optional)

- [ ] Controller
  - [ ] Support AJAX detection
  - [ ] Return partial view for AJAX
  - [ ] Support pagination

- [ ] Testing
  - [ ] Scroll triggers loading
  - [ ] Spinner appears/disappears
  - [ ] Items append correctly
  - [ ] Stops at last page
  - [ ] No console errors

---

## Common Customizations

### Change Scroll Threshold
```javascript
// Current: 1000px from bottom
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {

// Change to 500px from bottom
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 500) {

// Change to 2000px from bottom
if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 2000) {
```

### Preserve Query Parameters
```javascript
const params = new URLSearchParams(window.location.search);
const search = params.get('search');
const perPage = params.get('perPage');

// In load function:
if (search) url.searchParams.set('search', search);
if (perPage) url.searchParams.set('perPage', perPage);
```

### Different Item Selector
```javascript
// For videos
const newItems = tempDiv.querySelectorAll('.video-card');

// For channels
const newItems = tempDiv.querySelectorAll('.channel-card');

// For custom classes
const newItems = tempDiv.querySelectorAll('.your-item-class');
```

### Debounce Scroll Events (Optional)
```javascript
let scrollTimeout;
window.addEventListener('scroll', () => {
    clearTimeout(scrollTimeout);
    scrollTimeout = setTimeout(() => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
            loadMore();
        }
    }, 100);
});
```

---

## Troubleshooting

### Loading spinner never appears
- Check if `isLoading` flag is being set
- Verify `X-Requested-With` header is sent
- Check network tab in DevTools

### Items don't append
- Verify selector matches item classes (`.video-card`, `.channel-card`)
- Check if partial returns valid HTML
- Inspect parsed HTML in DevTools

### Scrolls to last page too quickly
- Increase scroll threshold (e.g., 2000px instead of 1000px)
- Check `lastPage` value is correct
- Verify item count is accurate

### Parameters lost on next page
- Ensure `URLSearchParams` captures them
- Set them on request URL: `url.searchParams.set(key, value)`
- Test with DevTools network tab

---

## Performance Notes

1. **Memory**: Keep in mind very long sessions load many items
   - Consider virtual scrolling for 1000+ items
   - Current approach suitable for typical usage

2. **Scroll Detection**: 
   - `isLoading` flag prevents duplicate requests
   - For very fast scrolling, add debounce/throttle

3. **Caching**:
   - Controllers should cache pages
   - Reduces database queries
   - Improves response time

4. **Request Headers**:
   - AJAX header tells Laravel to return partial view
   - Reduces response size
   - Faster parsing and rendering

---

## Files Created/Modified

For recent-videos:
- `resources/views/platform/recent-videos.blade.php` - Update template
- No controller changes needed (already supports AJAX)

For recent-channels:
- `resources/views/platform/recent-channels.blade.php` - Update template
- `resources/views/platform/partials/channels-list.blade.php` - Create new partial
- `app/Http/Controllers/Platform/HomeController.php` - Add AJAX detection

---

## Comparison: Home vs Recent Pages

| Feature | Home | Recent-Videos | Recent-Channels |
|---------|------|---------------|-----------------|
| Uses infinite scroll | Yes | No (has pagination) | No (has pagination) |
| Item selector | `.video-card` | `.video-card` | `.channel-card` |
| Partial template | `video-list` | `video-list` | New: `channels-list` |
| Preserves seed | Yes | No | No |
| Preserves search | No | Yes | Yes |
| Cache duration | 15 min | 5 min | 5 min |

---

## Files to Reference

- **Working example**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/home.blade.php` (Lines 135-248)
- **Controller pattern**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/HomeController.php` (Lines 173-176, 253-255)
- **Item template**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/partials/video-list.blade.php`

---

## Testing with Browser DevTools

1. Open DevTools (F12)
2. Go to Network tab
3. Scroll to bottom of page
4. Should see new request with `page=2`
5. Response should contain item HTML
6. Items should append to container

