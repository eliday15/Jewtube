# Search Autocomplete - Implementation Reference

## Overview
This document provides exact code locations and implementation details needed to fix the search functionality.

---

## Current State Analysis

### Route Configuration ✓
**File**: `JewTubePanel/routes/web.php`

```php
// Line 176 - Full search results page
Route::get('/search', [App\Http\Controllers\Platform\SearchController::class, 'index'])->name('platform.search');

// Line 177 - Autocomplete suggestions API
Route::get('/search/suggestions', [App\Http\Controllers\Platform\SearchController::class, 'suggestions'])->name('platform.search.suggestions');
```

**Route Name**: `platform.search` and `platform.search.suggestions`  
**HTTP Method**: GET (correct for both)  
**Auth**: Not required (public search)  

---

### Backend Controller ✓
**File**: `JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

#### Suggestions Method (Lines 147-236)
```php
public function suggestions(Request $request)
{
    $query = $request->get('q', '');

    // Minimum 2 characters
    if (empty($query) || strlen($query) < 2) {
        return response()->json([
            'videos' => [],
            'channels' => [],
        ]);
    }

    try {
        // ALGOLIA SEARCH - Primary method
        $videoResults = PlatformVideo::search($query)
            ->take(5)
            ->get();

        $videos = $videoResults->map(function ($video) {
            return [
                'id' => $video->id,
                'title' => $video->video_title,
                'channel_name' => $video->getChannelName(),
                'thumbnail' => $video->getThumbNail(),
                'views' => $video->getFormattedViews(),
                'url' => route('platform.video', $video->id),
            ];
        });

        $channelResults = PlatformChannel::search($query)
            ->take(3)
            ->get();

        $channels = $channelResults->map(function ($channel) {
            return [
                'id' => $channel->id,
                'name' => $channel->channel_name,
                'avatar' => $channel->getProfileImageUrl(),
                'subscribers' => number_format($channel->subscriber_count ?? 0),
                'url' => route('platform.channel', $channel->id),
            ];
        });

        return response()->json([
            'videos' => $videos,
            'channels' => $channels,
        ]);

    } catch (\Exception $e) {
        // MYSQL FALLBACK - If Algolia fails
        \Log::error('Suggestions error: ' . $e->getMessage());
        
        // ... fallback database search ...
        
        return response()->json([
            'videos' => $videos,
            'channels' => $channels,
        ]);
    }
}
```

**Features**:
- Algolia search with fallback
- 5 video suggestions max
- 3 channel suggestions max
- Returns formatted URLs
- Error logging

**Response Format**:
```json
{
  "videos": [
    {
      "id": "string",
      "title": "string",
      "channel_name": "string",
      "thumbnail": "url",
      "views": "formatted string",
      "url": "/watch/{id}"
    }
  ],
  "channels": [
    {
      "id": "string",
      "name": "string",
      "avatar": "url",
      "subscribers": "formatted number",
      "url": "/channel/{id}"
    }
  ]
}
```

---

### Frontend Form - Desktop ✗
**File**: `JewTubePanel/resources/views/platform/layouts/app.blade.php`  
**Lines**: 154-164

```blade
<div class="hidden md:flex flex-1 max-w-2xl mx-4">
    <form action="{{ route('platform.search') }}" method="GET" class="flex w-full">
        <input type="text"
               name="q"
               placeholder="Search"
               class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
               value="{{ request('q') }}">
        <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
            <i class="fas fa-search text-gray-600"></i>
        </button>
    </form>
</div>
```

**Issues**:
1. Input has no `id` attribute
2. Input has no `class` to identify it as search
3. No dropdown container
4. No event listeners
5. Form submits on any action (not AJAX)

**Needed Changes**:
- Add `id="search-input"` to input
- Add `autocomplete="off"` to input
- Wrap form in div with `position: relative`
- Add dropdown div after form
- Create JavaScript handler

---

### Frontend Form - Mobile ✗
**File**: `JewTubePanel/resources/views/platform/layouts/app.blade.php`  
**Lines**: 345-356

```blade
<div class="p-4">
    <div class="flex items-center space-x-2">
        <button id="mobile-search-close" class="p-2 hover:bg-gray-100 rounded-full">
            <i class="fas fa-arrow-left text-gray-700"></i>
        </button>
        <form action="{{ route('platform.search') }}" method="GET" class="flex flex-1">
            <input type="text"
                   name="q"
                   id="mobile-search-input"
                   placeholder="Search"
                   class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
                   value="{{ request('q') }}">
            <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
                <i class="fas fa-search text-gray-600"></i>
            </button>
        </form>
    </div>
</div>
```

**Status**:
- Has `id="mobile-search-input"` ✓
- Still needs dropdown
- Still needs event listener

---

## Missing Implementation Components

### 1. JavaScript Event Handler (MISSING)
**Should be in**: `JewTubePanel/resources/js/search-suggestions.js` (new file)

**Functionality**:
```javascript
// Debounce timer
let debounceTimer;

// Get search input elements
const desktopSearchInput = document.querySelector('input[name="q"][class*="px-4"]');
const mobileSearchInput = document.getElementById('mobile-search-input');

// Attach event listeners
[desktopSearchInput, mobileSearchInput].forEach(input => {
  if (input) {
    input.addEventListener('input', function(e) {
      clearTimeout(debounceTimer);
      
      const query = e.target.value.trim();
      
      // Don't search if less than 2 characters
      if (query.length < 2) {
        hideSuggestions();
        return;
      }
      
      // Debounce AJAX request
      debounceTimer = setTimeout(() => {
        fetchSuggestions(query);
      }, 300); // 300ms delay
    });
    
    // Close suggestions on escape
    input.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        hideSuggestions();
      }
    });
  }
});

// Fetch suggestions from API
async function fetchSuggestions(query) {
  try {
    const response = await fetch(`/search/suggestions?q=${encodeURIComponent(query)}`);
    const data = await response.json();
    renderSuggestions(data, query);
  } catch (error) {
    console.error('Error fetching suggestions:', error);
  }
}

// Render suggestions dropdown
function renderSuggestions(data, query) {
  const dropdown = document.getElementById('search-suggestions');
  
  if (!data.videos.length && !data.channels.length) {
    hideSuggestions();
    return;
  }
  
  let html = '';
  
  // Videos section
  if (data.videos.length > 0) {
    html += '<div class="suggestions-section"><h4 class="suggestions-header">Videos</h4>';
    data.videos.forEach(video => {
      html += `
        <a href="${video.url}" class="suggestion-item video-suggestion">
          <img src="${video.thumbnail}" class="suggestion-thumbnail" alt="">
          <div class="suggestion-info">
            <p class="suggestion-title">${escapeHtml(video.title)}</p>
            <p class="suggestion-channel">${escapeHtml(video.channel_name)}</p>
            <p class="suggestion-views">${video.views}</p>
          </div>
        </a>
      `;
    });
    html += '</div>';
  }
  
  // Channels section
  if (data.channels.length > 0) {
    html += '<div class="suggestions-section"><h4 class="suggestions-header">Channels</h4>';
    data.channels.forEach(channel => {
      html += `
        <a href="${channel.url}" class="suggestion-item channel-suggestion">
          <img src="${channel.avatar}" class="suggestion-avatar" alt="">
          <div class="suggestion-info">
            <p class="suggestion-name">${escapeHtml(channel.name)}</p>
            <p class="suggestion-subscribers">${channel.subscribers} subscribers</p>
          </div>
        </a>
      `;
    });
    html += '</div>';
  }
  
  // View all results link
  html += `<div class="suggestion-footer"><a href="/search?q=${encodeURIComponent(query)}" class="see-all-results">See all results for "${escapeHtml(query)}"</a></div>`;
  
  dropdown.innerHTML = html;
  showSuggestions();
}

// Show dropdown
function showSuggestions() {
  const dropdown = document.getElementById('search-suggestions');
  dropdown.style.display = 'block';
}

// Hide dropdown
function hideSuggestions() {
  const dropdown = document.getElementById('search-suggestions');
  dropdown.style.display = 'none';
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
  const map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  };
  return text.replace(/[&<>"']/g, m => map[m]);
}

// Close suggestions when clicking outside
document.addEventListener('click', function(e) {
  const dropdown = document.getElementById('search-suggestions');
  const searchForm = document.querySelector('form[action*="search"]');
  
  if (!searchForm.contains(e.target) && !dropdown.contains(e.target)) {
    hideSuggestions();
  }
});
```

**Key Points**:
- 300ms debounce to avoid excessive API calls
- Minimum 2 character validation
- HTML escaping for security (XSS prevention)
- Click-outside handler to close dropdown
- Escape key support
- Direct links to suggestions

---

### 2. Dropdown HTML (MISSING)
**Should be in**: `JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Add after the search form** (around line 165):
```blade
<!-- Search Suggestions Dropdown -->
<div id="search-suggestions" class="search-suggestions-dropdown" style="display: none;">
    <!-- Suggestions will be rendered here by JavaScript -->
</div>
```

**Wrapper structure** (replace lines 154-164):
```blade
<!-- Center section - Search (hidden on mobile) -->
<div class="hidden md:flex flex-1 max-w-2xl mx-4 relative">
    <form action="{{ route('platform.search') }}" method="GET" class="flex w-full">
        <input type="text"
               name="q"
               placeholder="Search"
               class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
               value="{{ request('q') }}"
               autocomplete="off">
        <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
            <i class="fas fa-search text-gray-600"></i>
        </button>
    </form>
    
    <!-- Search Suggestions Dropdown -->
    <div id="search-suggestions" class="search-suggestions-dropdown" style="display: none;">
        <!-- Suggestions rendered by JavaScript -->
    </div>
</div>
```

---

### 3. CSS Styling (MISSING)
**Should be in**: `JewTubePanel/resources/css/search-suggestions.css` (new file)

Or add to `JewTubePanel/resources/css/app.css`:

```css
/* Search Suggestions Dropdown */
.search-suggestions-dropdown {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e5e5e5;
    border-radius: 8px;
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Suggestion sections */
.suggestions-section {
    border-bottom: 1px solid #f0f0f0;
}

.suggestions-section:last-of-type {
    border-bottom: none;
}

/* Section header */
.suggestions-header {
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 600;
    color: #606060;
    text-transform: uppercase;
    background-color: #f5f5f5;
    margin: 0;
}

/* Individual suggestion item */
.suggestion-item {
    display: flex;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    transition: background-color 0.2s;
}

.suggestion-item:hover {
    background-color: #f9f9f9;
}

.suggestion-item:active {
    background-color: #f0f0f0;
}

/* Video suggestion thumbnail */
.video-suggestion .suggestion-thumbnail {
    width: 60px;
    height: 45px;
    object-fit: cover;
    border-radius: 4px;
    background: #e0e0e0;
    flex-shrink: 0;
}

/* Channel suggestion avatar */
.channel-suggestion .suggestion-avatar {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 50%;
    background: #e0e0e0;
    flex-shrink: 0;
}

/* Suggestion info section */
.suggestion-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
}

/* Suggestion title/name */
.suggestion-title,
.suggestion-name {
    margin: 0;
    font-size: 14px;
    font-weight: 500;
    color: #030303;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Suggestion metadata */
.suggestion-channel,
.suggestion-views,
.suggestion-subscribers {
    margin: 4px 0 0 0;
    font-size: 12px;
    color: #606060;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Suggestion footer */
.suggestion-footer {
    padding: 12px 16px;
    background-color: #f5f5f5;
    border-top: 1px solid #f0f0f0;
}

.see-all-results {
    display: block;
    color: #065fd4;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
}

.see-all-results:hover {
    color: #0a47a3;
}

/* Mobile adjustments */
@media (max-width: 768px) {
    .search-suggestions-dropdown {
        position: fixed;
        top: auto;
        left: 16px;
        right: 16px;
        max-height: 60vh;
    }
}

/* Scrollbar styling */
.search-suggestions-dropdown::-webkit-scrollbar {
    width: 8px;
}

.search-suggestions-dropdown::-webkit-scrollbar-track {
    background: transparent;
}

.search-suggestions-dropdown::-webkit-scrollbar-thumb {
    background: #d0d0d0;
    border-radius: 4px;
}

.search-suggestions-dropdown::-webkit-scrollbar-thumb:hover {
    background: #b0b0b0;
}
```

---

### 4. JavaScript Import (MISSING)
**File**: `JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Add at bottom** (before closing `</body>`):
```blade
@push('scripts')
<script>
    // Include search suggestions handler inline or via @vite
    @include('platform.partials.search-suggestions-js')
</script>
@endpush
```

Or if using Vite:
```blade
@vite(['resources/js/search-suggestions.js'])
```

---

## API Testing

### Manual API Test
```bash
# Test suggestions endpoint
curl "http://localhost:8081/search/suggestions?q=test"

# Expected response
{
  "videos": [
    {
      "id": "123",
      "title": "Test Video",
      "channel_name": "Test Channel",
      "thumbnail": "https://...",
      "views": "1.5K views",
      "url": "/watch/123"
    }
  ],
  "channels": [
    {
      "id": "456",
      "name": "Test Channel",
      "avatar": "https://...",
      "subscribers": "5K",
      "url": "/channel/456"
    }
  ]
}
```

### AJAX Test in Console
```javascript
fetch('/search/suggestions?q=test')
  .then(r => r.json())
  .then(d => console.log(d))
```

---

## Configuration Checklist

- [ ] Algolia configured in `config/scout.php`
- [ ] Search input has correct structure
- [ ] Dropdown HTML added after form
- [ ] CSS file imported in layout
- [ ] JavaScript handler imported or inline
- [ ] API endpoint responds correctly
- [ ] MySQL fallback tested
- [ ] XSS prevention verified
- [ ] Mobile view tested
- [ ] Keyboard navigation verified

---

## File Summary

| File | Status | Action |
|------|--------|--------|
| `routes/web.php` | ✓ Complete | No changes needed |
| `SearchController.php` | ✓ Complete | No changes needed |
| `platform/layouts/app.blade.php` | ✗ Incomplete | Add ID, dropdown, script |
| `resources/js/search-suggestions.js` | ✗ Missing | Create new file |
| `resources/css/search-suggestions.css` | ✗ Missing | Create new file or add to app.css |

---

## Implementation Steps

1. **Update HTML** (app.blade.php)
   - Add `autocomplete="off"` to input
   - Add `id="search-suggestions"` div
   - Make parent `position: relative`

2. **Create JavaScript** (search-suggestions.js)
   - Event listener on input
   - Debounce logic
   - AJAX fetch to `/search/suggestions`
   - Render suggestions function
   - Show/hide dropdown

3. **Create CSS** (search-suggestions.css)
   - Style dropdown container
   - Style suggestion items
   - Hover states
   - Mobile responsive

4. **Import/Include Files**
   - Add @vite or @include for JS
   - Add link or @import for CSS

5. **Test**
   - Type in search input
   - Verify suggestions appear
   - Click suggestion
   - Test on mobile
   - Test keyboard navigation

---

## Expected Results

✓ Type "j" → Nothing (< 2 chars)  
✓ Type "je" → Suggestions appear with videos + channels  
✓ Type "jew" → More suggestions  
✓ Click video → Navigate to `/watch/{id}`  
✓ Click channel → Navigate to `/channel/{id}`  
✓ Press Escape → Dropdown closes  
✓ Click outside → Dropdown closes  
✓ Submit form → Search page loads  

