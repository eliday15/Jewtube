# Video Card Visual Breakdown & Component Architecture

## Standard Video Card - Component Hierarchy

```
┌─────────────────────────────────────────┐
│ .video-card (group, cursor-pointer)     │  [onclick: navigate to watch page]
│                                         │
│  ┌───────────────────────────────────┐ │
│  │ .video-thumbnail-container        │ │  [position: relative]
│  │ (rounded-lg, overflow-hidden)     │ │  [padding-bottom: 56.25% - aspect ratio]
│  │                                   │ │  [background: #f0f0f0]
│  │  ┌─────────────────────────────┐ │ │
│  │  │ <img .video-thumbnail>      │ │ │  [position: absolute]
│  │  │ (object-fit: cover)         │ │ │  [width: 100%, height: 100%]
│  │  │ [lazy, async]               │ │ │  [hover: opacity 0.85]
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  │  ┌─────────────────────────────┐ │ │  [position: absolute]
│  │  │ <span .video-duration>      │ │ │  [bottom: 4px, right: 4px]
│  │  │ data-duration={{duration}}  │ │ │  [bg: rgba(0,0,0,0.8)]
│  │  │ {{formatted_duration}}      │ │ │  [color: white, 12px]
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  │  ┌─────────────────────────────┐ │ │  [position: absolute]
│  │  │ <div .video-progress>       │ │ │  [bottom: 0, left: 0]
│  │  │ width: {{watchProgress}}%   │ │ │  [height: 4px -> 6px on hover]
│  │  │ [if watchProgress > 0]      │ │ │  [background: #ff0000]
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  │  [group-hover overlay]            │ │  [position: absolute, inset-0]
│  │  [opacity: 0 -> 0.1 on hover]    │ │
│  └───────────────────────────────────┘ │
│                                         │
│  ┌───────────────────────────────────┐ │
│  │ <div class="flex mt-3 px-1">      │ │  [margin-top: 12px, padding: 4px]
│  │                                   │ │
│  │  ┌─────────────────────────────┐ │ │
│  │  │ <div> [Channel Avatar Link] │ │ │  [flex-shrink-0, margin-right: 12px]
│  │  │   <a onclick: stop propagate│ │ │
│  │  │   <img .channel-avatar>     │ │ │  [36x36px, border-radius: 50%]
│  │  │                             │ │ │  [hover: opacity 80%]
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  │  ┌─────────────────────────────┐ │ │
│  │  │ <div class="flex-1 pr-2">   │ │ │  [flex-grow, padding-right: 8px]
│  │  │                             │ │ │
│  │  │  <h3 .video-title>          │ │ │  [2-line clamp]
│  │  │    {{title}}                │ │ │  [font-weight: 500, color: #030303]
│  │  │  </h3>                      │ │ │
│  │  │                             │ │ │
│  │  │  <div .video-metadata>      │ │ │  [color: #606060, font-size: 14px]
│  │  │    <a [channel link]>       │ │ │  [onclick: stop propagate]
│  │  │      {{channel_name}}       │ │ │
│  │  │    </a>                     │ │ │
│  │  │    [if verified]            │ │ │
│  │  │      <svg>checkmark</svg>   │ │ │  [12x12px, inline]
│  │  │    [/if]                    │ │ │
│  │  │  </div>                     │ │ │
│  │  │                             │ │ │
│  │  │  <div .video-metadata>      │ │ │
│  │  │    <span data-views>        │ │ │  [JavaScript formatted]
│  │  │      {{formatted_views}}    │ │ │
│  │  │    </span>                  │ │ │
│  │  │    <span> • </span>         │ │ │
│  │  │    <span>                  │ │ │
│  │  │      {{time_ago}}           │ │ │  [diffForHumans()]
│  │  │    </span>                  │ │ │
│  │  │  </div>                     │ │ │
│  │  │                             │ │ │
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  │  ┌─────────────────────────────┐ │ │
│  │  │ <div .video-menu>           │ │ │  [flex-shrink-0]
│  │  │ [opacity: 0 -> 1 on hover] │ │ │  [transition: 200ms]
│  │  │                             │ │ │
│  │  │  <button onclick: stop>     │ │ │  [padding: 4px, rounded-full]
│  │  │    <svg> three-dots </svg>  │ │ │  [hover: bg-gray-100]
│  │  │  </button>                  │ │ │
│  │  │                             │ │ │
│  │  └─────────────────────────────┘ │ │
│  │                                   │ │
│  └───────────────────────────────────┘ │
│                                         │
└─────────────────────────────────────────┘

Card Container (padding: 0, no background)
```

---

## Dimension Reference (in pixels)

### Thumbnail
```
┌─────────────────────────────────┐
│                                 │
│  Video Thumbnail                │  Height = width * 56.25%
│  16:9 Aspect Ratio              │
│  (Responsive to container)      │
│                                 │
└─────────────────────────────────┘
    ↑
 Duration Badge
 (Bottom-Right)
 28x16px area
```

### Channel Avatar
```
┌────┐
│    │ 36x36px
│ Avatar │ border-radius: 50%
│    │
└────┘
```

### Typography

```
TITLE (Video Title)
─────────────────────────────────
This is a Video Title That Can...
(2 lines max, 1.25rem line-height, 500 weight)

Channel Name                    [Verified Icon]
─────────────────────────────────
(14px, #606060)                (12x12px)

1M views • 2 days ago
─────────────────────────────────
(14px, #606060)
```

---

## Hover State Transitions

### Thumbnail Opacity
```
Normal:     opacity: 1
Hover:      opacity: 0.85
Duration:   200ms
Easing:     ease (default)

Visual Effect: Darkens slightly when hovering over card
```

### Progress Bar Height
```
Normal:     height: 4px
Hover:      height: 6px
Duration:   200ms
Easing:     ease (default)

Visual Effect: Expands upward on hover
```

### Menu Button Visibility
```
Normal:     opacity: 0
Hover:      opacity: 1
Duration:   200ms
Easing:     ease (default)

Visual Effect: Fades in when hovering over card
```

### Overlay Darkening
```
Normal:     opacity: 0
Hover:      opacity: 0.1 (10% black)
Duration:   200ms
Easing:     ease (default)

Visual Effect: Subtle dark overlay appears on hover
```

---

## Responsive Behavior

### Mobile (Default)
```
┌──────────┐
│ Thumbnail│ Width: 100vw - 48px (padding)
├──────────┤ Single Column Layout
│ Title    │
│ Channel  │
│ Metadata │
└──────────┘
```

### Tablet (sm: 640px)
```
┌──────────┐ ┌──────────┐
│Thumbnail │ │Thumbnail │ 2 Columns
├──────────┤ ├──────────┤ Width: 50% - 8px (gap)
│ Title    │ │ Title    │
│ Channel  │ │ Channel  │
│ Metadata │ │ Metadata │
└──────────┘ └──────────┘
```

### Desktop (lg: 1024px)
```
┌──────────┐ ┌──────────┐ ┌──────────┐
│Thumbnail │ │Thumbnail │ │Thumbnail │ 3 Columns
├──────────┤ ├──────────┤ ├──────────┤ Width: 33.333% - 10.67px (gap)
│ Title    │ │ Title    │ │ Title    │
│ Channel  │ │ Channel  │ │ Channel  │
│ Metadata │ │ Metadata │ │ Metadata │
└──────────┘ └──────────┘ └──────────┘
```

### Large Desktop (xl: 1280px)
```
┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐
│Thumbnail │ │Thumbnail │ │Thumbnail │ │Thumbnail │ 4 Columns
├──────────┤ ├──────────┤ ├──────────┤ ├──────────┤ Width: 25% - 12px (gap)
│ Title    │ │ Title    │ │ Title    │ │ Title    │
│ Channel  │ │ Channel  │ │ Channel  │ │ Channel  │
│ Metadata │ │ Metadata │ │ Metadata │ │ Metadata │
└──────────┘ └──────────┘ └──────────┘ └──────────┘
```

---

## Event Flow

### Card Click (Parent Container)
```
User clicks card
    ↓
onclick="window.location.href='{{ route('platform.watch', $video->id) }}'"
    ↓
Navigate to watch page with video ID
```

### Channel Link Click (Stop Propagation)
```
User clicks avatar or channel name
    ↓
event.stopPropagation() prevents parent click
    ↓
Navigate to channel page
    ✓ Card click NOT triggered
```

### Menu Button Click (Stop Propagation)
```
User clicks three-dot menu
    ↓
event.stopPropagation() prevents parent click
    ↓
Menu actions (future implementation)
    ✓ Card click NOT triggered
```

---

## CSS Specificity & Cascade

```css
/* Base styles */
.video-card { }
.video-thumbnail-container { }
.video-thumbnail { }
.video-duration { }
.video-progress { }
.channel-avatar { }
.video-title { }
.video-metadata { }
.video-menu { }

/* Group hover states */
.video-card:hover .video-thumbnail { opacity: 0.85; }
.video-card:hover .video-progress { height: 6px; }
.video-card:hover .video-menu { opacity: 1; }
.video-card:hover .video-title { color: #030303; }

/* Nested hover states */
.channel-avatar:hover { opacity: 80%; }

/* Group utility */
.group - enables group-hover pseudo-class
```

---

## Data Attribute Usage

### Views Count
```html
<span data-views="{{ $video->getViewsCount() }}">
    {{ $video->getFormattedViews() }} views
</span>
```

**JavaScript Processing:**
```javascript
const views = parseInt(el.dataset.views);  // "1000000"
el.textContent = formatViews(views);       // "1M views"
```

### Duration
```html
<span class="video-duration" data-duration="{{ $video->getDuration() }}">
    {{ $video->getFormattedDuration() }}
</span>
```

**JavaScript Processing:**
```javascript
const duration = parseInt(el.dataset.duration);  // "300000" (milliseconds)
el.textContent = formatDuration(duration);       // "5:00"
```

---

## Alternative: Recent Videos Card Layout

```
┌───────────────────────────────────┐
│ .bg-white .shadow-md              │ [visible white background]
│                                   │ [hover: shadow-xl]
│  ┌─────────────────────────────┐ │
│  │ .aspect-video bg-gray-200   │ │ [Tailwind aspect ratio]
│  │                             │ │ [Height = width / 1.778]
│  │ <img object-cover>          │ │
│  │ [+duration badge]           │ │ [bottom-right, 12x12px]
│  └─────────────────────────────┘ │
│                                   │
│  ┌─────────────────────────────┐ │
│  │ .p-3 (padding: 12px)        │ │
│  │                             │ │
│  │ <div flex gap-3>            │ │
│  │  ┌─────────────────────────┐│ │
│  │  │ Avatar 36x36px          ││ │
│  │  └─────────────────────────┘│ │
│  │  ┌─────────────────────────┐│ │
│  │  │ Title (line-clamp-2)    ││ │
│  │  │ Channel + Verified Icon ││ │
│  │  │ Icons: Eye + Views      ││ │ [Font-awesome icons]
│  │  │ Icons: Clock + Time     ││ │
│  │  │ Category Badge (bottom) ││ │
│  │  └─────────────────────────┘│ │
│  │ </div>                      │ │
│  └─────────────────────────────┘ │
│                                   │
└───────────────────────────────────┘
```

---

## Color Breakdown

```
Component              | Color      | Hex Code | Usage
─────────────────────────────────────────────────────────
Title Text             | Dark Gray  | #030303  | Video title
Metadata Text          | Medium     | #606060  | Views, time, channel
Thumbnail BG (Fallback)| Light Gray | #f0f0f0  | Placeholder
Duration Badge         | Semi-Black | rgba..  | Duration label
Progress Bar           | YouTube Red| #ff0000  | Watch progress
Thumbnail Hover        | Opacity    | 0.85    | Darkens on hover
Overlay Hover          | Black      | 0.1 opacity | Subtle shadow
Avatar Hover           | Opacity    | 0.8     | Fades on hover
Verified Icon          | Gray       | #606060  | Small checkmark
```

---

## Performance Considerations

### Image Loading
```
┌─ Lazy Loading ──┐
│ loading="lazy"  │ Images load only when entering viewport
│ decoding="async"│ Non-blocking image decode
└─────────────────┘
```

### CSS Optimization
```
┌─ Hardware Acceleration ─┐
│ transform: none         │ Uses opacity for smooth transitions
│ will-change: opacity    │ Browser optimization hint
│ transition: all 200ms   │ Smooth hover effects
└──────────────────────────┘
```

### JavaScript Efficiency
```
┌─ One-Time Processing ───────┐
│ querySelectorAll on load    │ Collects all formatted elements
│ formatViews() called once   │ Efficient number formatting
│ formatDuration() called once│ Single calculation per element
└─────────────────────────────┘
```

---

## Accessibility Attributes

```html
<img src="..." 
     alt="{{ $video->getTitle() }}"      <!-- Descriptive alt text -->
     loading="lazy"                      <!-- Performance hint -->
     decoding="async">                   <!-- Non-blocking decode -->

<h3 class="video-title">                <!-- Semantic heading -->
    {{ $video->getTitle() }}
</h3>

<a href="..."                            <!-- Proper semantic link -->
   onclick="event.stopPropagation();">   <!-- Navigation prevention -->
   {{ $video->getChannelName() }}
</a>

<button class="..." 
        onclick="event.stopPropagation();"> <!-- Accessible button -->
    <svg ...>three-dots</svg>             <!-- Icon button -->
</button>
```

---

## Summary Metrics

| Metric | Value | Unit |
|--------|-------|------|
| Aspect Ratio (Thumbnail) | 16:9 | Ratio |
| Padding Bottom (Aspect Ratio) | 56.25 | % |
| Avatar Size | 36 | px |
| Avatar (Recent Videos) | 36 | px |
| Duration Badge Font | 12 | px |
| Metadata Font | 14 | px |
| Title Line Clamp | 2 | lines |
| Max Title Height | 40 | px |
| Line Height (Title) | 20 | px |
| Line Height (Metadata) | 19.2 | px |
| Progress Bar Height | 4 | px |
| Progress Bar Hover | 6 | px |
| Progress Height Increase | 2 | px |
| Transition Duration | 200 | ms |
| Thumbnail Hover Opacity | 0.85 | ratio |
| Overlay Hover Opacity | 0.1 | ratio |
| Grid Gap | 16 | px |

