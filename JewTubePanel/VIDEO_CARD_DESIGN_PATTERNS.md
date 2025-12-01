# Video Card Design Patterns Analysis - JewTube Platform

**Document Date:** 2025-10-29  
**Analysis Scope:** Home, Category, Search, Trending, Channel pages, and Recent Videos page  
**Status:** Canonical video card pattern identified and documented

---

## Overview

The JewTube Laravel platform uses **two distinct video card design patterns** depending on the page context:

1. **Standard Video Card** - Used on most platform pages (Home, Category, Search, Trending, Channel)
2. **Recent Videos Card** - Used specifically on the Recent Videos admin page with enhanced design

Both patterns share core design elements but differ in layout, styling, and information hierarchy.

---

## Pattern 1: Standard Video Card (Grid Layout)

This is the **primary canonical pattern** used across most pages.

### Visual Hierarchy
- Video Thumbnail (16:9 aspect ratio)
- Duration Badge (bottom-right)
- Video Title (2-line clamp)
- Channel Avatar + Channel Name
- Metadata (Views, Upload Time)
- Three-dot Menu (hover-only)

### Complete HTML Structure

```blade
@foreach($videos as $video)
    <div class="video-card group cursor-pointer" onclick="window.location.href='{{ route('platform.watch', $video->id) }}'">
        <!-- Thumbnail Container -->
        <div class="video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative">
            <!-- Thumbnail Image -->
            <img src="{{ $video->getThumbnailUrl() }}"
                 alt="{{ $video->getTitle() }}"
                 class="video-thumbnail transition-opacity duration-200"
                 loading="lazy"
                 decoding="async">

            <!-- Video Duration -->
            @if($video->getDuration())
                <span class="video-duration" data-duration="{{ $video->getDuration() }}">
                    {{ $video->getFormattedDuration() }}
                </span>
            @endif

            <!-- Watch Progress Bar -->
            @if(isset($video->watchProgress) && $video->watchProgress > 0)
                <div class="video-progress" style="width: {{ $video->watchProgress }}%"></div>
            @endif

            <!-- Hover Preview (optional) -->
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
        </div>

        <!-- Video Info Container -->
        <div class="flex mt-3 px-1">
            <!-- Channel Avatar - Clickable -->
            <div class="flex-shrink-0 mr-3">
                <a href="{{ route('platform.channel', $video->getChannelId()) }}"
                   onclick="event.stopPropagation();"
                   class="block">
                    <img src="{{ $video->getChannelAvatarUrl() }}"
                         alt="{{ $video->getChannelName() }}"
                         class="channel-avatar hover:opacity-80 transition-opacity"
                         loading="lazy"
                         decoding="async">
                </a>
            </div>

            <!-- Video Details -->
            <div class="flex-1 pr-2">
                <!-- Video Title -->
                <h3 class="video-title mb-1">
                    {{ $video->getTitle() }}
                </h3>

                <!-- Channel Name & Verification - Clickable -->
                <div class="video-metadata mb-0.5">
                    <a href="{{ route('platform.channel', $video->getChannelId()) }}"
                       onclick="event.stopPropagation();"
                       class="hover:text-gray-900">
                        {{ $video->getChannelName() }}
                    </a>
                    @if(isset($channels[$video->getChannelId()]) && $channels[$video->getChannelId()]->isVerified)
                        <svg class="inline-block w-3 h-3 ml-1 text-gray-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                    @endif
                </div>

                <!-- View Count & Upload Time -->
                <div class="video-metadata">
                    <span data-views="{{ $video->getViewsCount() }}">{{ $video->getFormattedViews() }} views</span>
                    <span class="mx-1">•</span>
                    <span>{{ $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Unknown' }}</span>
                </div>
            </div>

            <!-- Three-dot Menu -->
            <div class="video-menu flex-shrink-0">
                <button class="p-1 hover:bg-gray-100 rounded-full" onclick="event.stopPropagation();">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
@endforeach
```

### CSS Styles for Standard Card

```css
/* Video thumbnail hover effects */
.video-thumbnail-container {
    position: relative;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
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

/* Video duration badge */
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

/* Video progress bar */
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

/* Channel avatar */
.channel-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
}

/* Video title */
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

/* Video metadata */
.video-metadata {
    color: #606060;
    font-size: 14px;
    line-height: 1.2rem;
}

.video-card:hover .video-title {
    color: #030303;
}

/* Three-dot menu */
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

### Grid Layout

```html
<div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @include('platform.partials.video-list')
</div>
```

**Responsive Breakpoints:**
- Mobile: 1 column (full width)
- Tablet (sm): 2 columns
- Desktop (lg): 3 columns
- Large Desktop (xl): 4 columns
- Gap: 16px (1rem)

### Pages Using Standard Card Pattern

1. **Home Page** - `resources/views/platform/home.blade.php`
2. **Category Page** - `resources/views/platform/category.blade.php`
3. **Search Results** - `resources/views/platform/search.blade.php`
4. **Trending Page** - `resources/views/platform/trending.blade.php`
5. **Channel Page** - `resources/views/platform/channel.blade.php`

### Reusable Partial

The standard card is defined in:
- **File:** `/resources/views/platform/partials/video-list.blade.php`
- **Usage:** Included via `@include('platform.partials.video-list')`

---

## Pattern 2: Recent Videos Card (Enhanced Admin Card)

This is an **alternative, enhanced pattern** used on the Recent Videos admin page.

### Visual Differences
- Card has visible white background with shadow
- Thumbnail uses `aspect-video` class (standard 16:9)
- Information layout: Channel Avatar + Text (no separate click area)
- More compact spacing
- Includes category badge at bottom
- Uses icons for metadata (eye icon for views, clock icon for time)
- Enhanced hover shadow effect

### Complete HTML Structure

```blade
@foreach ($videos as $video)
    @php
        $channel = $channels->get($video->getChannelId());
        $uploadTimeRaw = $video->getUploadTimeCarbon();

        // Convert to Carbon safely
        if ($uploadTimeRaw instanceof \Google\Cloud\Firestore\Timestamp) {
            $uploadTime = \Carbon\Carbon::createFromTimestamp($uploadTimeRaw->get()->getTimestamp());
        } elseif ($uploadTimeRaw instanceof \DateTime) {
            $uploadTime = \Carbon\Carbon::instance($uploadTimeRaw);
        } elseif ($uploadTimeRaw instanceof \Carbon\Carbon) {
            $uploadTime = $uploadTimeRaw;
        } elseif (is_numeric($uploadTimeRaw)) {
            $uploadTime = \Carbon\Carbon::createFromTimestamp($uploadTimeRaw);
        } elseif (is_string($uploadTimeRaw)) {
            $uploadTime = \Carbon\Carbon::parse($uploadTimeRaw);
        } else {
            $uploadTime = null;
        }
    @endphp
    <div class="bg-white rounded-lg overflow-hidden shadow-md hover:shadow-xl transition-shadow duration-300 cursor-pointer"
         onclick="window.location='{{ route('platform.watch', $video->id) }}'">
        <!-- Thumbnail -->
        <div class="relative aspect-video bg-gray-200">
            <img src="{{ $video->getThumbnailUrl() }}"
                 alt="{{ $video->getTitle() }}"
                 class="w-full h-full object-cover"
                 onerror="this.src='https://via.placeholder.com/640x360?text=No+Thumbnail'">
            @if($video->getFormattedDuration())
                <span class="absolute bottom-2 right-2 bg-black bg-opacity-80 text-white text-xs font-medium px-2 py-1 rounded">
                    {{ $video->getFormattedDuration() }}
                </span>
            @endif
        </div>

        <!-- Video Info -->
        <div class="p-3">
            <div class="flex gap-3">
                <!-- Channel Avatar -->
                <div class="flex-shrink-0">
                    <img src="{{ $channel ? $channel->getChannelThumbnail() : $video->getChannelAvatarUrl() }}"
                         alt="{{ $video->getChannelName() }}"
                         class="w-9 h-9 rounded-full object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($video->getChannelName()) }}&background=dc2626&color=fff&size=64'">
                </div>

                <!-- Video Details -->
                <div class="flex-1 min-w-0">
                    <h3 class="font-semibold text-sm text-gray-900 line-clamp-2 mb-1">
                        {{ $video->getTitle() }}
                    </h3>

                    <div class="flex items-center gap-1 text-xs text-gray-600 mb-1">
                        <span>{{ $video->getChannelName() }}</span>
                        @if($channel && $channel->isVerified())
                            <i class="fas fa-check-circle text-blue-500" title="Verified"></i>
                        @endif
                    </div>

                    <div class="text-xs text-gray-500 space-y-0.5">
                        <div class="flex items-center gap-1">
                            <i class="fas fa-eye"></i>
                            <span>{{ $video->getFormattedViews() }}</span>
                        </div>
                        @if($uploadTime)
                            <div class="flex items-center gap-1">
                                <i class="fas fa-clock"></i>
                                <span>{{ $uploadTime->diffForHumans() }}</span>
                            </div>
                        @endif
                    </div>

                    @if($video->category)
                        <div class="mt-2">
                            <span class="inline-block bg-gray-100 text-gray-700 text-xs px-2 py-1 rounded">
                                {{ $video->category }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach
```

### CSS Styles for Recent Videos Card

```css
/* Line clamp utility */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
```

### Grid Layout

```html
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
    @foreach ($videos as $video)
        <!-- card content -->
    @endforeach
</div>
```

**Responsive Breakpoints:**
- Same as standard pattern
- Mobile: 1 column
- Tablet: 2 columns
- Desktop: 3 columns
- Large Desktop: 4 columns

---

## Key Design Elements Breakdown

### 1. Thumbnail Container
- **Aspect Ratio:** 16:9 (56.25% padding-bottom technique)
- **Background Color:** `#f0f0f0` (light gray fallback)
- **Rounded Corners:** 8px (Tailwind `rounded-lg`)
- **Image Properties:**
  - `object-fit: cover` - Maintains aspect ratio, crops excess
  - `loading="lazy"` - Performance optimization
  - `decoding="async"` - Non-blocking image decoding

### 2. Duration Badge
**Position:** Absolute, bottom-right  
**Styling:**
- Background: `rgba(0, 0, 0, 0.8)` (80% opacity black)
- Text: White, 12px, semi-bold
- Padding: 2px horizontal, 4px vertical
- Border radius: 2px

### 3. Video Title
- **Line Clamp:** 2 lines max
- **Font Weight:** 500 (medium)
- **Color:** `#030303` (dark gray, not pure black)
- **Line Height:** 1.25rem (20px)
- **Max Height:** 2.5rem (40px)
- **Text Overflow:** Ellipsis with hidden overflow

### 4. Channel Avatar
- **Size:** 36px x 36px
- **Border Radius:** 50% (perfect circle)
- **Object Fit:** Cover
- **Hover Effect:** Opacity transition to 80%

### 5. Metadata Text
- **Color:** `#606060` (medium gray)
- **Font Size:** 14px
- **Line Height:** 1.2rem (19.2px)
- **Separator:** Bullet point (•) with margin

### 6. Verification Icon
- **Type:** SVG checkmark in circle
- **Size:** 12px x 12px (w-3 h-3 in Tailwind)
- **Color:** `#606060` (gray-600)
- **Display:** Inline-block with 4px left margin

### 7. Three-Dot Menu
- **Default State:** Opacity 0 (hidden)
- **Hover State:** Opacity 1 (visible)
- **Transition:** 200ms ease
- **Button Style:** 4px padding, rounded-full, hover:bg-gray-100

### 8. Progress Bar (Optional)
- **Position:** Absolute, bottom-left
- **Height:** 4px (increases to 6px on hover)
- **Width:** Dynamic (percentage-based from `watchProgress` property)
- **Color:** `#ff0000` (YouTube red)
- **Transition:** 200ms

---

## Watch Page Link Pattern

**Click Handler:**
```blade
onclick="window.location.href='{{ route('platform.watch', $video->id) }}';"
```

**Event Propagation:**
- Parent card: Navigates on click
- Channel avatar/name link: `event.stopPropagation()` prevents parent click
- Three-dot menu: `event.stopPropagation()` prevents parent click

---

## Data Methods Used

All data comes through video model getter methods:

| Method | Returns | Example |
|--------|---------|---------|
| `getThumbnailUrl()` | String (URL) | CDN image URL |
| `getTitle()` | String | Video title text |
| `getDuration()` | Integer (milliseconds) | 300000 |
| `getFormattedDuration()` | String (HH:MM:SS or MM:SS) | "5:00" |
| `getChannelId()` | String | Channel document ID |
| `getChannelName()` | String | Channel name text |
| `getChannelAvatarUrl()` | String (URL) | Avatar image URL |
| `getViewsCount()` | Integer | 1000000 |
| `getFormattedViews()` | String | "1M views" |
| `getUploadTimeCarbon()` | Carbon instance | Carbon datetime |
| `watchProgress` | Integer (0-100) | 45 (optional) |
| `category` | String | "Torah Study" (recent videos page) |

---

## Hover Effects

### Thumbnail
```css
.video-card:hover .video-thumbnail {
    opacity: 0.85;
}
```

### Overlay
```html
<div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
```

### Title
```css
.video-card:hover .video-title {
    color: #030303;
}
```

### Menu
```css
.video-card:hover .video-menu {
    opacity: 1;
}
```

### Progress Bar
```css
.video-card:hover .video-progress {
    height: 6px;
}
```

### Recent Videos Card
```css
hover:shadow-xl transition-shadow duration-300
```

---

## JavaScript Functions

### View Count Formatter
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
```

### Duration Formatter
```javascript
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
```

### Initialization
```javascript
// Format views on load
document.querySelectorAll('[data-views]').forEach(el => {
    const views = parseInt(el.dataset.views);
    el.textContent = formatViews(views);
});

// Format duration on load
document.querySelectorAll('[data-duration]').forEach(el => {
    const duration = parseInt(el.dataset.duration);
    el.textContent = formatDuration(duration);
});
```

---

## Tailwind Classes Used

### Layout & Spacing
- `group` - Enables group-hover effects
- `cursor-pointer` - Shows clickable cursor
- `flex`, `flex-1`, `flex-shrink-0` - Flexbox utilities
- `gap-4`, `gap-3`, `space-y-0.5` - Spacing utilities
- `mt-3`, `mb-1`, `px-1`, `p-3` - Margin/padding
- `min-w-0` - Prevents flex children from overflowing

### Sizing
- `w-3`, `h-3` - Icon sizing (12px)
- `w-9`, `h-9` - Small avatar (36px)
- `w-24`, `h-24` - Large avatar (96px)
- `w-full`, `h-full` - 100% sizing

### Colors & Backgrounds
- `bg-white`, `bg-gray-200`, `bg-gray-100` - Background colors
- `text-gray-900`, `text-gray-600`, `text-gray-500` - Text colors
- `text-red-600` - Accent color
- `bg-opacity-*` - Opacity modifiers

### Borders & Shadows
- `rounded-lg`, `rounded-full` - Border radius
- `shadow-md`, `shadow-xl` - Shadow elevation
- `border border-gray-200` - Border styling
- `overflow-hidden` - Clip overflow

### Responsive
- `sm:`, `lg:`, `xl:` - Breakpoint prefixes
- `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4` - Grid system

### Hover & Transitions
- `hover:opacity-80`, `hover:text-gray-900`, `hover:bg-gray-100` - Hover states
- `transition-opacity`, `transition-all`, `transition-shadow` - Transition types
- `duration-200`, `duration-300` - Duration modifiers
- `group-hover:*` - Group hover effects

---

## Implementation Checklist for Recent Videos Page

When implementing the canonical video card pattern on a new page, ensure:

- [ ] Use standard video card partial (`video-list.blade.php`) when possible
- [ ] Grid layout: `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4`
- [ ] Video methods: Use getter methods from model (getThumbnailUrl, getTitle, etc.)
- [ ] Include CSS styles for:
  - `.video-thumbnail-container` (16:9 aspect ratio)
  - `.video-thumbnail` (positioning, sizing)
  - `.video-duration` (badge styling)
  - `.video-title` (line clamping)
  - `.video-metadata` (text styling)
  - `.channel-avatar` (circular image)
  - `.video-menu` (hover effects)
- [ ] Include JavaScript functions for:
  - `formatViews()` - View count formatting
  - `formatDuration()` - Duration formatting
  - Initialize formatters on document ready
- [ ] Test hover effects:
  - Thumbnail opacity change (0.85)
  - Menu visibility toggle
  - Progress bar height increase (4px to 6px)
  - Overlay darkening (opacity 0 to 10)
- [ ] Verify responsive behavior at all breakpoints
- [ ] Test click handlers and event propagation
- [ ] Ensure lazy loading with `loading="lazy"`
- [ ] Verify timezone-correct time display with `diffForHumans()`

---

## Differences Summary

| Feature | Standard Card | Recent Videos Card |
|---------|---------------|-------------------|
| Container | No background | White bg, shadow |
| Thumbnail | Container div | Aspect-video div |
| Channel Avatar | Clickable link | Static image |
| Title Style | Font 500 | Font semibold |
| Metadata Icons | No icons | Eye, Clock icons |
| Category Badge | No | Yes, inline at bottom |
| Menu Button | Yes (three-dot) | No |
| Hover Effect | Opacity change | Shadow expansion |
| Verification | SVG icon | Font-awesome icon |

---

## File References

| File | Purpose |
|------|---------|
| `/resources/views/platform/partials/video-list.blade.php` | Standard card partial |
| `/resources/views/platform/home.blade.php` | Home page (uses partial) |
| `/resources/views/platform/category.blade.php` | Category page (uses partial) |
| `/resources/views/platform/search.blade.php` | Search page (uses partial) |
| `/resources/views/platform/trending.blade.php` | Trending page (uses partial) |
| `/resources/views/platform/channel.blade.php` | Channel page (inline card) |
| `/resources/views/platform/recent-videos.blade.php` | Recent Videos (enhanced card) |

---

## Performance Considerations

1. **Lazy Loading:** All images use `loading="lazy"` for viewport-based loading
2. **Async Decoding:** Images use `decoding="async"` to prevent layout blocking
3. **Data Attributes:** View counts stored in `data-views` for client-side formatting
4. **Duration Attributes:** Duration stored in `data-duration` for client-side formatting
5. **Click Handler:** Direct `window.location.href` without loading indicator
6. **CSS Classes:** Minimal class usage, leverages Tailwind utilities

---

## Accessibility Notes

1. **Alt Text:** All images include proper alt text
2. **Semantic HTML:** Uses appropriate heading hierarchy (h3 for titles)
3. **Link Targets:** Channel avatars and names are proper links
4. **Keyboard:** Menu button is accessible but may need keyboard interaction
5. **Icons:** Three-dot menu uses semantic SVG
6. **Color Contrast:** Title color (#030303) meets WCAG standards
7. **Focus States:** Could benefit from added `focus:ring-*` states

---

## Known Issues/Future Improvements

1. **Three-dot Menu:** Currently hidden, needs click handler implementation
2. **Channel Verification:** Icon changes between SVG and Font-awesome (inconsistent)
3. **Watch Progress:** Optional property, not always populated
4. **Category Badge:** Only on Recent Videos page, not on other pages
5. **Error Handling:** Recent Videos has fallback avatar, standard card does not
6. **Timestamp Handling:** Requires careful conversion from Firestore Timestamp

