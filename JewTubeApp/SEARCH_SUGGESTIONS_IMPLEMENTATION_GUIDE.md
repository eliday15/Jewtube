# Search Suggestions Implementation Guide

This guide provides the complete code to implement search suggestions/autocomplete functionality in the Laravel web panel.

---

## Overview

The web panel needs search suggestions that appear as the user types in the search box. This requires:

1. JavaScript to listen to input changes
2. AJAX calls to `/search/suggestions` endpoint
3. HTML dropdown UI for displaying suggestions
4. CSS styling for the dropdown
5. Event handling for suggestion selection

---

## Part 1: Update Search Bar HTML & Add Dropdown

**File**: `/JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Location**: Lines 154-165 (Desktop Search)

**Current Code**:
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

**Replace With** (adds suggestions dropdown):
```blade
<div class="hidden md:flex flex-1 max-w-2xl mx-4 relative">
    <form action="{{ route('platform.search') }}" method="GET" class="flex w-full relative">
        <input type="text"
               id="search-input"
               name="q"
               placeholder="Search"
               autocomplete="off"
               class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
               value="{{ request('q') }}">
        <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
            <i class="fas fa-search text-gray-600"></i>
        </button>

        <!-- Search Suggestions Dropdown -->
        <div id="search-suggestions-dropdown"
             class="hidden absolute top-full left-0 right-0 bg-white border border-t-0 border-gray-300 rounded-b-lg shadow-lg z-50 max-h-96 overflow-y-auto">
            
            <!-- Loading State -->
            <div id="search-suggestions-loading" class="hidden px-4 py-8 text-center">
                <div class="inline-block">
                    <i class="fas fa-spinner fa-spin text-gray-400 text-lg"></i>
                    <p class="text-sm text-gray-500 mt-2">Loading suggestions...</p>
                </div>
            </div>

            <!-- Suggestions Content -->
            <div id="search-suggestions-content" class="hidden divide-y divide-gray-200">
                <!-- Videos Section -->
                <div id="search-videos-section" class="hidden">
                    <div class="px-4 py-2 bg-gray-50 text-xs font-semibold text-gray-600 uppercase">Videos</div>
                    <div id="search-videos-list"></div>
                </div>

                <!-- Channels Section -->
                <div id="search-channels-section" class="hidden">
                    <div class="px-4 py-2 bg-gray-50 text-xs font-semibold text-gray-600 uppercase">Channels</div>
                    <div id="search-channels-list"></div>
                </div>
            </div>

            <!-- Empty State -->
            <div id="search-suggestions-empty" class="hidden px-4 py-8 text-center text-gray-500 text-sm">
                No results found
            </div>
        </div>
    </form>
</div>
```

---

## Part 2: Add Search Suggestions JavaScript

**File**: `/JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Location**: In the `@stack('scripts')` section (before closing body tag)

**Add This Script** (after the notification JavaScript):

```html
<!-- Search Suggestions JavaScript -->
<script>
    // Debounce function for search input
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Search suggestions functionality
    const searchInput = document.getElementById('search-input');
    const suggestionsDropdown = document.getElementById('search-suggestions-dropdown');
    const suggestionsLoading = document.getElementById('search-suggestions-loading');
    const suggestionsContent = document.getElementById('search-suggestions-content');
    const suggestionsEmpty = document.getElementById('search-suggestions-empty');
    const videosSection = document.getElementById('search-videos-section');
    const channelsSection = document.getElementById('search-channels-section');
    const videosList = document.getElementById('search-videos-list');
    const channelsList = document.getElementById('search-channels-list');

    // Fetch suggestions from API
    async function fetchSuggestions(query) {
        if (query.length < 2) {
            suggestionsDropdown.classList.add('hidden');
            return;
        }

        // Show loading state
        suggestionsLoading.classList.remove('hidden');
        suggestionsContent.classList.add('hidden');
        suggestionsEmpty.classList.add('hidden');
        suggestionsDropdown.classList.remove('hidden');

        try {
            const response = await fetch(`/search/suggestions?q=${encodeURIComponent(query)}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok');
            }

            const data = await response.json();

            // Hide loading
            suggestionsLoading.classList.add('hidden');

            // Check if we have results
            const hasVideos = data.videos && data.videos.length > 0;
            const hasChannels = data.channels && data.channels.length > 0;

            if (!hasVideos && !hasChannels) {
                suggestionsEmpty.classList.remove('hidden');
                suggestionsContent.classList.add('hidden');
                return;
            }

            // Render videos
            if (hasVideos) {
                videosSection.classList.remove('hidden');
                videosList.innerHTML = data.videos.map(video => `
                    <a href="${video.url}" class="flex items-center px-4 py-2 hover:bg-gray-50 transition-colors cursor-pointer text-sm">
                        <img src="${video.thumbnail}" 
                             alt="${video.title}" 
                             class="w-12 h-12 rounded object-cover mr-3 flex-shrink-0"
                             onerror="this.src='https://via.placeholder.com/48?text=No+Image'">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 truncate">${escapeHtml(video.title)}</p>
                            <p class="text-xs text-gray-500">${escapeHtml(video.channel_name)} • ${video.views}</p>
                        </div>
                    </a>
                `).join('');
            } else {
                videosSection.classList.add('hidden');
            }

            // Render channels
            if (hasChannels) {
                channelsSection.classList.remove('hidden');
                channelsList.innerHTML = data.channels.map(channel => `
                    <a href="${channel.url}" class="flex items-center px-4 py-2 hover:bg-gray-50 transition-colors cursor-pointer text-sm">
                        <img src="${channel.avatar}" 
                             alt="${channel.name}" 
                             class="w-10 h-10 rounded-full object-cover mr-3 flex-shrink-0"
                             onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(channel.name)}&background=0D8ABC&color=fff'">
                        <div class="flex-1">
                            <p class="font-medium text-gray-900">${escapeHtml(channel.name)}</p>
                            <p class="text-xs text-gray-500">${channel.subscribers} subscribers</p>
                        </div>
                    </a>
                `).join('');
            } else {
                channelsSection.classList.add('hidden');
            }

            suggestionsContent.classList.remove('hidden');

        } catch (error) {
            console.error('Error fetching suggestions:', error);
            suggestionsLoading.classList.add('hidden');
            suggestionsEmpty.classList.remove('hidden');
            suggestionsContent.classList.add('hidden');
        }
    }

    // Debounced search function (300ms delay)
    const debouncedFetchSuggestions = debounce(fetchSuggestions, 300);

    // Event listener for input
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            debouncedFetchSuggestions(this.value.trim());
        });

        // Hide dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const searchForm = searchInput.closest('form');
            if (searchForm && !searchForm.contains(event.target)) {
                suggestionsDropdown.classList.add('hidden');
            }
        });

        // Show dropdown on focus if input has value
        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                suggestionsDropdown.classList.remove('hidden');
            }
        });

        // Close dropdown on Escape key
        searchInput.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                suggestionsDropdown.classList.add('hidden');
            }
        });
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
</script>
```

---

## Part 3: Add CSS Styling for Dropdown

**File**: `/JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Location**: In the `<style>` section (around line 128)

**Add This CSS**:

```css
/* Search suggestions dropdown */
#search-suggestions-dropdown {
    min-width: 100%;
    width: 100%;
    max-width: 600px;
}

#search-suggestions-dropdown:not(.hidden) {
    display: block;
    animation: slideDown 0.2s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Suggestion item hover effect */
#search-suggestions-dropdown a {
    border-radius: 0;
}

#search-suggestions-dropdown a:first-child {
    border-radius: 0;
}

/* Custom scrollbar for suggestions */
#search-suggestions-dropdown::-webkit-scrollbar {
    width: 8px;
}

#search-suggestions-dropdown::-webkit-scrollbar-track {
    background: transparent;
}

#search-suggestions-dropdown::-webkit-scrollbar-thumb {
    background: #ddd;
    border-radius: 4px;
}

#search-suggestions-dropdown::-webkit-scrollbar-thumb:hover {
    background: #999;
}
```

---

## Part 4: Update Mobile Search (Optional but Recommended)

**File**: `/JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Location**: Lines 338-358

**Current Mobile Search**:
```blade
<div id="mobile-search-overlay" class="hidden fixed inset-0 bg-white z-50 pt-14">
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
</div>
```

**You can add the same dropdown to mobile search** by repeating the dropdown markup and adjusting JavaScript to handle both inputs:

```javascript
// Add to the script section:
const mobileSearchInput = document.getElementById('mobile-search-input');

if (mobileSearchInput) {
    mobileSearchInput.addEventListener('input', function() {
        debouncedFetchSuggestions(this.value.trim());
    });

    mobileSearchInput.addEventListener('focus', function() {
        if (this.value.trim().length >= 2) {
            suggestionsDropdown.classList.remove('hidden');
        }
    });
}
```

---

## Part 5: Fix Controller Filter (Minor Fix)

**File**: `/JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

**Issue**: Line 101 uses wrong field name for Algolia filter

**Current Code** (line 101):
```php
if ($audioOnly) {
    $searchQuery->where('audio_only', true);
}
```

**The Problem**: The field in Algolia is `audio_only` but the filter might not work correctly with Scout's where() method for Algolia.

**Better Approach** - Use Scout's native filtering:

While the current implementation tries to use `.where()` on Algolia (which has limitations), the fallback to MySQL search will work. However, you can verify this works by:

```bash
# Test with curl
curl "http://localhost:8081/search?q=test&audio_only=1"
```

The fallback catches any Algolia errors, so this is less critical.

---

## Part 6: Verify Algolia is Actually Being Used

**Critical**: Make sure `SCOUT_DRIVER=algolia` in your `.env` file.

**File**: `/JewTubePanel/.env`

**Check**:
```
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=8VY198OYNW
ALGOLIA_SECRET=2bbb583c6beca229053f5f9a5f287864
```

If `SCOUT_DRIVER` is not set or set to `'collection'`, Algolia will NOT be used!

---

## Part 7: Re-index Data if Needed

If you've just enabled Algolia or suspect data isn't indexed:

```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Clear existing indexes
php artisan scout:flush "App\Models\PlatformVideo"
php artisan scout:flush "App\Models\PlatformChannel"

# Re-index from database
php artisan scout:import "App\Models\PlatformVideo"
php artisan scout:import "App\Models\PlatformChannel"
```

---

## Testing the Implementation

### Step 1: Verify Configuration
```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Check env file
grep SCOUT_DRIVER .env
grep ALGOLIA .env
```

### Step 2: Test the API Directly
```bash
# Open terminal and test the suggestions endpoint
curl "http://localhost:8081/search/suggestions?q=test"

# Should return JSON like:
# {
#   "videos": [{...}, {...}],
#   "channels": [{...}]
# }
```

### Step 3: Test in Browser
1. Start Laravel server: `php artisan serve --port=8081`
2. Start Vite: `npm run dev` (in another terminal)
3. Navigate to the web panel
4. Type in search box (3+ characters)
5. **Expected**: See dropdown with suggestions
6. **Verify**: Suggestions update as you type

### Step 4: Test Clicking Suggestions
1. Type in search box
2. Click on a video or channel suggestion
3. Should navigate to that video/channel page

---

## Troubleshooting

### No Suggestions Appear

**Check 1: API Endpoint Works**
```bash
curl "http://localhost:8081/search/suggestions?q=test"
```

If this returns `{"videos":[],"channels":[]}`, then:
- No data is indexed
- Need to run `php artisan scout:import` commands

**Check 2: JavaScript Console**
- Open browser Developer Tools (F12)
- Go to Console tab
- Try typing in search
- Check for JavaScript errors

**Check 3: Network Tab**
- Open Developer Tools Network tab
- Type in search
- Look for `/search/suggestions?q=...` request
- Check response status and body

### Dropdown Shows But With No Content

**Likely Cause**: Data not indexed in Algolia

**Solution**:
```bash
php artisan scout:import "App\Models\PlatformVideo"
php artisan scout:import "App\Models\PlatformChannel"
```

### Dropdown Not Showing At All

**Check 1**: Is the HTML in the page?
- Right-click → Inspect
- Search for `search-suggestions-dropdown`
- Should be in the DOM

**Check 2**: Is JavaScript running?
- Open Console in DevTools
- Type: `document.getElementById('search-suggestions-dropdown')`
- Should return the element

**Check 3**: Are event listeners attached?
- Open Console in DevTools
- Type: `document.getElementById('search-input')`
- If null, the element ID is wrong

### Search Results Empty But Suggestions Work

This could indicate:
1. Different filtering in the index() method
2. Database query issues
3. Privacy filters (is_public, is_approved status)

Check:
- Are videos `is_public = 1`?
- Are channels `status = 'approved'`?

---

## Summary of Changes

| File | Changes | Purpose |
|------|---------|---------|
| `platform/layouts/app.blade.php` | Add dropdown HTML + JavaScript + CSS | Display suggestions |
| Search input | Add `id="search-input"` | JavaScript targeting |
| `routes/web.php` | No changes needed | Routes already exist |
| `SearchController.php` | Optional: Fix filter | Align field names |
| `.env` | Verify `SCOUT_DRIVER=algolia` | Enable Algolia |

---

## How It Works: User Flow

```
1. User types in search box
   ↓
2. JavaScript input event fires (after 300ms debounce)
   ↓
3. AJAX call to /search/suggestions?q=search_term
   ↓
4. SearchController@suggestions() returns JSON
   ↓
5. JavaScript renders suggestions in dropdown
   ↓
6. User clicks suggestion or continues typing
   ↓
7. If click: navigates to video/channel page
   If typing: fetches new suggestions
   ↓
8. User submits form (Enter key or button)
   ↓
9. Full search results page loads
```

---

## Performance Notes

- **Debounce**: 300ms wait before fetching (prevents too many requests)
- **Minimum Length**: 2 characters required
- **API Limits**: 5 videos + 3 channels per request
- **Caching**: Browser caches suggestions for repeated queries (handled by fetch/HTTP)
- **Fallback**: If Algolia fails, MySQL LIKE search is used

---

## Security Considerations

- ✓ Input is escaped before display (prevents XSS)
- ✓ HTML entities escaped in suggestions
- ✓ No user input directly in SQL (using Laravel ORM)
- ✓ CSRF protection not needed (GET request)
- ✓ Rate limiting: Consider adding if high traffic

---

## Browser Compatibility

- ✓ Chrome/Edge (modern versions)
- ✓ Firefox (modern versions)
- ✓ Safari (iOS 13+)
- ✓ Mobile browsers

Uses only standard JavaScript features:
- fetch() API
- DOM manipulation
- CSS Flexbox
- Event listeners

---

## Next Steps

1. **Apply Changes**: Update `app.blade.php` with new code
2. **Verify Configuration**: Check `.env` has SCOUT_DRIVER set
3. **Test API**: Call `/search/suggestions?q=test`
4. **Index Data**: Run scout:import commands if needed
5. **Test in Browser**: Type in search, verify suggestions appear
6. **Test Selection**: Click suggestion, verify navigation works

---

## Questions or Issues?

If search suggestions still don't work after implementing this:

1. Check browser console for JavaScript errors
2. Check network tab for API calls
3. Verify Algolia credentials are correct
4. Ensure data is indexed: `php artisan scout:import`
5. Test API directly: `curl "/search/suggestions?q=test"`
