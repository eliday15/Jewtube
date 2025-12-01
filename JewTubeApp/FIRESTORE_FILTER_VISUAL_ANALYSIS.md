# Visual Analysis: How Videos Disappear in the App

## The Problem in Action

### Scenario: A Video Lifecycle

```
Step 1: Video Created
┌─────────────────────────────────────┐
│ Video Document in Firestore         │
├─────────────────────────────────────┤
│ id: "video123"                      │
│ title: "My Great Video"             │
│ isPublic: false  ← DEFAULT           │
│ uploadTime: 2024-10-25              │
│ channelID: "channel456"             │
└─────────────────────────────────────┘
```

### Step 2: User Navigates App

```
HOME SCREEN
│
├─→ recommendationService.dart (NO FILTER)
│   Queries: allVideosC
│            .where('language', ...)
│            .where('category', ...)
│   ✓ Shows Video (isPublic doesn't matter)
│   User sees: "Great Video" in Home Feed
│
├─→ EXPLORE SCREEN
│   Queries: allVideosC
│            .where('isPublic', true)  ← FILTER!
│            .orderBy('views', desc)
│   ✗ Hides Video (isPublic = false)
│   User sees: NOTHING (Video disappears!)
│
├─→ CHANNEL PAGE
│   Queries: allVideosC
│            .where('isPublic', true)  ← FILTER!
│            .where('channelID', ...)
│   ✗ Hides Video (isPublic = false)
│   User sees: NOTHING (Video disappeared!)
│
├─→ SEARCH
│   Algolia searches: videos index
│   Algolia indexes: .where('isPublic', true)  ← FILTER!
│   ✗ Cannot find Video (not in index)
│   User sees: "No Results" (Video is missing!)
│
└─→ ADMIN PANEL
    Queries: allVideosC
             .where('isPublic', false)  ← INVERSE FILTER
    ✓ Shows Video (isPublic = false matches)
    Admin sees: "Great Video" waiting for review
```

---

## Filter Application Matrix

```
                    ┌─────────────────────────────────────┐
                    │  Video isPublic Value               │
                    ├────────────┬────────────┬───────────┤
                    │   TRUE     │   FALSE    │   NULL    │
        ┌───────────┼────────────┼────────────┼───────────┤
        │ Explore   │     ✓      │     ✗      │     ✓     │
        ├───────────┼────────────┼────────────┼───────────┤
        │ Channel   │     ✓      │     ✗      │     ✓     │
        ├───────────┼────────────┼────────────┼───────────┤
        │ Category  │     ✓      │     ✗      │     ✓     │
        ├───────────┼────────────┼────────────┼───────────┤
        │ Search    │     ✓      │     ✗      │     ✓     │
        ├───────────┼────────────┼────────────┼───────────┤
        │ Home Feed │     ✓      │     ✓      │     ✓     │
        ├───────────┼────────────┼────────────┼───────────┤
        │ Admin     │     ✗      │     ✓      │     ✗     │
        └───────────┴────────────┴────────────┴───────────┘
        
        ✓ = Video visible
        ✗ = Video hidden
```

---

## The Query Difference

```
INCONSISTENT FILTERING ACROSS APP:

screen/explore/explore_screen.dart
└─ where('isPublic', isEqualTo: true) ──────┐
                                            │
lib/core/viewmodels/channelpagemodel.dart   │
└─ where('isPublic', isEqualTo: true) ──────├─ FILTERS
                                            │  BY
lib/screens/explore/single_category_all_videos_screen.dart
└─ where('isPublic', isEqualTo: true) ──────┤  isPublic
                                            │
lib/core/viewmodels/searchviewmodel.dart    │
└─ where('isPublic', isEqualTo: true) ──────┘

BUT:

lib/core/services/recommendation_service.dart
└─ NO where('isPublic', ...) filter ────────┐
                                            │
lib/core/services/firestoreservice.dart     │
└─ NO where('isPublic', ...) filter ────────├─ NO FILTER
                                            │  (shows all)
lib/core/viewmodels/channel/channel_owner_view_model.dart
└─ NO where('isPublic', ...) filter ────────┘
```

---

## The User's Perspective

### User Story: "Why Did My Video Disappear?"

```
1. User uploads video
   │
   └─→ Video saved with isPublic: false (default)
      
2. User navigates home
   │
   └─→ Video appears in home feed ✓
   └─→ User sees: "My video is here!"

3. User navigates to explore
   │
   └─→ Query filters: where('isPublic', true)
   └─→ Video isPublic: false
   └─→ Video disappears ✗
   └─→ User sees: "Where did my video go?!"

4. User navigates to channel
   │
   └─→ Query filters: where('isPublic', true)
   └─→ Video isPublic: false
   └─→ Video disappears ✗
   └─→ User thinks: "Video was DELETED?!"

5. User checks admin panel (if they're admin)
   │
   └─→ Query filters: where('isPublic', false)
   └─→ Video isPublic: false
   └─→ Video appears ✓
   └─→ User sees: "Waiting for review"
```

---

## Code Comparison: Why It's Inconsistent

### EXPLORE SCREEN (Filters isPublic)
```dart
// lib/screens/explore/explore_screen.dart:65
Query popularVideosBaseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)  // ← Explicit filter
    .orderBy('views', descending: true);
```

### RECOMMENDATION SERVICE (No Filter)
```dart
// lib/core/services/recommendation_service.dart:34
Query baseQuery = FirebasePath.allVideosC;
// No where('isPublic', ...) - returns everything
```

### Result
Same data, different visibility = CONFUSION

---

## Default Value Inconsistency

### Constructor vs fromJson

```
Video.dart Line 44:
┌────────────────────────────────────┐
│ this.isPublic = false,  ← DEFAULT   │ When creating NEW video
│                          │          │ isPublic defaults to FALSE
└────────────────────────────────────┘

Video.dart Line 162:
┌────────────────────────────────────┐
│ isPublic = map['isPublic'] != null  │
│     ? map['isPublic']               │
│     : true;  ← DEFAULT              │ When loading from Firestore
│              │                      │ isPublic defaults to TRUE
└────────────────────────────────────┘
```

### What This Means

```
New Video Created:
└─ constructor: isPublic = false
   (not visible in explore)

Same Video Loaded from Firestore (if missing field):
└─ fromJson: isPublic = true (default)
   (visible in explore)

This can cause videos to randomly appear/disappear 
if the isPublic field is missing!
```

---

## Query Execution Flow

### Video with isPublic = false

```
Video Document
│
├─ Explore Screen
│  └─ .where('isPublic', isEqualTo: true)
│     └─ false != true
│        └─ ✗ FILTERED OUT (not returned)
│
├─ Home Screen
│  └─ No where clause
│     └─ ✓ RETURNED (shown to user)
│
├─ Admin Panel
│  └─ .where('isPublic', isEqualTo: false)
│     └─ false == false
│        └─ ✓ RETURNED (shown to admin)
│
└─ Search (Algolia)
   └─ Only indexes videos with isPublic: true
      └─ ✗ NOT IN INDEX (search fails)
```

---

## The Impact on User Experience

```
Timeline of User's Experience:

Day 1:
├─ Upload video (isPublic: false by default)
├─ Check Home: ✓ Visible (no filter)
└─ User happy: "Upload successful!"

Day 2:
├─ Check Explore: ✗ Not visible (filtered)
├─ Check Channel: ✗ Not visible (filtered)
├─ Try Search: ✗ Can't find (not indexed)
└─ User confused: "Where's my video??"

Day 3:
├─ Contact support: "My video disappeared!"
├─ Support checks Firestore: ✓ Video exists
├─ Support sees inconsistent queries
└─ Support confused: "Videos work differently in different places!"
```

---

## Why This Happens: Architecture Gap

```
Current Architecture:
┌─────────────────────────────────────────────┐
│  Each Screen Implements Own Filtering       │
├─────────────────────────────────────────────┤
│  Explore ──┐                                │
│  Channel ──├─ where('isPublic', true)      │
│  Category─ ┘                                │
│                                             │
│  Home ─────┐                                │
│  Admin ────├─ Different filters            │
│  Search ───┘                                │
└─────────────────────────────────────────────┘

Missing:
┌─────────────────────────────────────────────┐
│  Centralized Query Builder                  │
├─────────────────────────────────────────────┤
│  buildPublicVideoQuery(                     │
│    category: String?,                       │
│    language: List<String>?,                 │
│    includePrivate: bool = false             │
│  )                                          │
└─────────────────────────────────────────────┘
```

---

## Visual of the Problem

```
FIRESTORE CONTAINS:
┌──────────────────────────────────────────────┐
│ Video A (isPublic: true)                     │
├──────────────────────────────────────────────┤
│ ✓ Explore shows it                           │
│ ✓ Channel shows it                           │
│ ✓ Category shows it                          │
│ ✓ Search finds it                            │
│ ✓ Home shows it                              │
└──────────────────────────────────────────────┘

┌──────────────────────────────────────────────┐
│ Video B (isPublic: false)                    │
├──────────────────────────────────────────────┤
│ ✗ Explore hides it                           │
│ ✗ Channel hides it                           │
│ ✗ Category hides it                          │
│ ✗ Search can't find it                       │
│ ✓ Home shows it                              │
└──────────────────────────────────────────────┘
```

**Same data, different visibility = INCONSISTENT BEHAVIOR**

---

## Summary Table

```
Where Filter Applied?

Screen/Service          | Filter       | Result
------------------------+--------------+---------------------------
Explore                 | isPublic=true| Hides private videos
Channel                 | isPublic=true| Hides private videos
Category                | isPublic=true| Hides private videos
Search (Hebrew)         | isPublic=true| Can't find private videos
Search (Algolia)        | isPublic=true| Not indexed
Home Feed               | None         | Shows everything
Direct Video Lookup     | None         | Shows everything
Admin Panel             | isPublic=fals| Shows only private
Channel Owner Service   | None         | Shows everything

INCONSISTENCY = CONFUSION
```

---

## How to Test This

### Test Case: Create Two Videos

**Video 1 - isPublic: true**
```
Expected: Visible everywhere except admin panel
Actual: ✓ Works correctly
```

**Video 2 - isPublic: false**
```
Expected (if filter should work): Hidden except in admin
Actual: 
- Home: ✓ Visible (inconsistent!)
- Explore: ✗ Hidden
- Channel: ✗ Hidden
- Category: ✗ Hidden
- Search: ✗ Hidden
- Admin: ✓ Visible
```

**Video 3 - isPublic: null (missing field)**
```
Expected: Depends on default
Actual:
- fromJson defaults to true
- If seen later: Might appear!
- Schrodinger's Video: exists and doesn't exist
```

---

## The Fix Requires Three Decisions

```
Decision 1: What should isPublic do?
├─ Hide videos everywhere? (choose Option 2)
├─ Show videos everywhere? (choose Option 1)
└─ Something else? (choose Option 3/4)

Decision 2: Who decides visibility?
├─ Single method: buildPublicVideoQuery()
├─ Multiple methods but with same logic
└─ Consistent documentation

Decision 3: What are the defaults?
├─ All constructors should default the same way
├─ All fromJson calls should default the same way
└─ All null checks should default the same way
```

