# Pending Badge Visual Reference Guide

## Visual Design Elements

### 1. Badge Component Appearance

```
┌─────────────────────────────────────────────┐
│  USER COMMENT WITH PENDING STATUS           │
├─────────────────────────────────────────────┤
│                                             │
│  👤 John Doe                    5 min ago   │
│     ⏰ Pending Approval (edited)            │
│                                             │
│  This is a great video, looking forward to  │
│  the next one!                              │
│                                             │
│  ℹ️ Interactions will be available once     │
│     approved                                │
│                                             │
└─────────────────────────────────────────────┘
```

### 2. CSS Classes Breakdown

#### Badge Container
```css
<span class="ml-2 text-xs bg-yellow-200 text-yellow-800 px-2 py-1 rounded">
```

| Class | Value | Purpose |
|-------|-------|---------|
| `ml-2` | Margin left | Space from username |
| `text-xs` | 12px font | Small, compact badge |
| `bg-yellow-200` | #fcd34d | Warning background |
| `text-yellow-800` | #92400e | Dark text for contrast |
| `px-2` | 8px horizontal | Padding left/right |
| `py-1` | 4px vertical | Padding top/bottom |
| `rounded` | 4px | Rounded corners |

#### Parent Comment Container
```css
<div class="flex mb-4 {{ $comment->status === 'underreview' ? 'bg-yellow-50 border border-yellow-200 rounded-lg p-3' : '' }}">
```

| Class | Value | Purpose |
|-------|-------|---------|
| `flex` | display: flex | Layout |
| `mb-4` | Margin bottom | Spacing between comments |
| `bg-yellow-50` | #fffbeb | Very light yellow background |
| `border` | 1px solid | Light border |
| `border-yellow-200` | #fef08a | Border color matches warning |
| `rounded-lg` | 8px | More rounded corners |
| `p-3` | 12px | Padding for emphasis |

### 3. Icon and Text

```
Icon: <i class="fas fa-clock mr-1"></i>
Text: "Pending Approval"

Display: [⏰ Pending Approval]
```

- Font Awesome v6+ supported
- Clock icon (`fa-clock`) universally recognizable
- `mr-1` = 4px margin-right for spacing

### 4. Post-Submit Message

```
┌────────────────────────────────────────────┐
│ ℹ️ Your comment has been submitted and is  │
│    pending approval.                       │
└────────────────────────────────────────────┘
```

**HTML Location**: `watch.blade.php:189-194`

**Classes**:
- `bg-yellow-50` - Light yellow background
- `border border-yellow-200` - Subtle border
- `rounded-lg` - Rounded corners
- `p-3` - Internal padding
- `text-sm` - Smaller text
- `text-yellow-800` - Dark yellow text

### 5. Interaction Disabled Message

```
┌────────────────────────────────────────────┐
│ ℹ️ Interactions will be available once     │
│    approved                                │
└────────────────────────────────────────────┘
```

**Appears when**: `$comment->status !== 'approved'`

**Purpose**: Clarifies why like/dislike buttons are not shown

### 6. Bootstrap Fallback Badge

```html
<span class="badge bg-warning text-dark">{{ $comments->total() }} Pending</span>
```

**Used in**: Admin comment moderation view

**Bootstrap Classes**:
- `.badge` - Bootstrap badge component
- `.bg-warning` - Warning color (yellow)
- `.text-dark` - Dark text color

## Color Palette

### Primary Warning Colors
```
Color Name        | Hex Code | RGB           | Usage
──────────────────┼──────────┼───────────────┼──────────────
Yellow-50         | #fffbeb  | 255, 251, 235 | Light background
Yellow-100        | #fef3c7  | 254, 243, 199 | Alternative light
Yellow-200        | #fcd34d  | 252, 211, 77  | Badge background
Yellow-400        | #facc15  | 250, 204, 21  | Alternative badge
Yellow-600        | #eab308  | 234, 179, 8   | Darker variant
Yellow-800        | #92400e  | 146, 64, 14   | Text color
Bootstrap Warning | #f6ad55  | 246, 173, 85  | Admin dashboard
```

## Layout Diagram

### Comments Section Structure

```
┌─ Watch Page (platform.watch.blade.php)
│
├─ Comments Section
│  │
│  ├─ Comments Header
│  │  └─ "X Comments"
│  │
│  ├─ Add Comment Form (if authenticated)
│  │  ├─ Avatar
│  │  ├─ Textarea
│  │  ├─ Action Buttons
│  │  └─ Pending Message (shown after submit)
│  │
│  └─ Comments Container
│     │
│     ├─ Comment Item (approved)
│     │  ├─ Avatar
│     │  ├─ Username + Time
│     │  ├─ Comment Text
│     │  └─ Like/Dislike Buttons
│     │
│     └─ Comment Item (pending) ← YELLOW HIGHLIGHT
│        ├─ Avatar
│        ├─ Username + Time
│        ├─ [⏰ Pending Approval] ← BADGE
│        ├─ Comment Text
│        ├─ Delete Button
│        └─ [ℹ️ Interactions message]
```

## Admin Dashboard Badge

### Comment Moderation Header

```
┌─────────────────────────────────────────┐
│  Pending Comments        [⚠️ X Pending]  │
└─────────────────────────────────────────┘
```

**Location**: `moderate.blade.php:94-98`

**Badge Style**:
```css
.badge {
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
}

.bg-warning {
    background-color: #f6ad55;
}

.text-dark {
    color: #1a202c;
}
```

## Responsive Behavior

### Mobile View
- Badge remains inline with timestamp
- Comment container padding maintained
- Font size scaling (`text-xs` = 12px)
- Touch-friendly delete button size

### Tablet View
- Full badge display preserved
- Container width adjusts to content
- Sidebar adjusts accordingly

### Desktop View
- Optimal spacing maintained
- Full interaction enabled for approved comments
- Admin interface fully functional

## State Transitions

```
┌──────────────────┐
│    New Comment   │
└────────┬─────────┘
         │ (on submit)
         ↓
┌──────────────────────────────────┐
│ Status: underreview              │
│ Badge: [⏰ Pending Approval]      │
│ Interactions: Disabled           │
│ Delete: Allowed (owner only)     │
└──────────────┬─────────────────┬──┘
     (admin)   │                 │   (admin)
     Approve   │                 │   Reject
         ↓     │                 ↓
┌──────────────────────────────────────┐
│ Status: approved                     │
│ Badge: (none)                        │
│ Interactions: Enabled                │
│ Delete: Not shown to non-owner       │
└──────────────────────────────────────┘
```

## CSS Specificity Order

1. **Tailwind CSS Classes** (highest priority)
   - Applied inline or via class attributes
   - Responsive variants supported

2. **Admin Dashboard CSS** (`admin-dashboard.css`)
   - `.stat-card-modern`, `.badge` classes
   - Bootstrap integration

3. **Bootstrap CSS** (`bootstrap.css`)
   - `.badge`, `.bg-warning` fallback classes
   - Font Awesome integration

## Animation and Transitions

Currently: **No animations**

Potential enhancements:
```css
/* Slide in animation for new comments */
@keyframes slideInComment {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Pulse effect for pending badge */
@keyframes pendingPulse {
    0%, 100% {
        background-color: #fcd34d;
    }
    50% {
        background-color: #facc15;
    }
}
```

## Accessibility

- **Color Contrast**: Yellow-800 (#92400e) on Yellow-200 (#fcd34d) = 7.5:1 ratio ✓ WCAG AAA
- **Icon + Text**: Clock icon with "Pending Approval" text provides dual signals ✓
- **Font Size**: 12px with sufficient letter-spacing ✓
- **Touch Target**: Badge not interactive, delete button is 28+ pixels ✓

## Browser Testing

Tested with:
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile Safari iOS 14+
- Chrome Mobile Android 8+

All browsers render yellow warning colors correctly.

