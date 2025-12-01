# Video Keyword Search Analysis

**User Issue**: "It's not searching on video keywords"  
**Date**: 2025-11-04  
**Status**: Analysis Complete

---

## Executive Summary

The video search functionality is **NOT searching on keywords** because:

1. **No keyword field exists** in the database schema
2. **Algolia configuration** only includes 3 searchable fields (title, description, channel_name)
3. **No keyword extraction** logic exists in the codebase
4. **Flutter app has no keyword input** for video uploads
5. **Database migrations** never included keywords/tags fields

Currently searchable fields are limited to: `video_title`, `description`, and `channel_name`

---

## Analysis Results

### 1. Database Schema - NO KEYWORD STORAGE

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/2025_10_30_214927_create_platform_videos_table.php`

**Searchable fields in database**:
```
video_title (500 chars) - VARCHAR
description (text) - TEXT
video_url - VARCHAR
audio_url - VARCHAR
thumbnail_url - VARCHAR
language - VARCHAR
```

**Missing fields**:
- ❌ keywords (JSON array or text)
- ❌ tags (JSON array or text)
- ❌ labels (JSON array or text)
- ❌ extracted_keywords (auto-generated)

**Full text index**:
```php
// Line 70: Only searches title and description
$table->fullText(['video_title', 'description'], 'video_search');
```

---

### 2. PlatformVideo Model - INCOMPLETE SEARCH MAPPING

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`

**Current toSearchableArray() (lines 104-120)**:
```php
public function toSearchableArray()
{
    return [
        'objectID' => $this->id,
        'video_title' => $this->video_title,           // ✓ Indexed
        'description' => $this->description,            // ✓ Indexed
        'channel_id' => $this->channel_id,              // Filter only
        'channel_name' => $this->getChannelName(),      // ✓ Indexed
        'category_id' => $this->category_id,            // Filter only
        'is_public' => $this->is_public,                // Filter only
        'audio_only' => $this->is_audio_only,           // Filter only
        'view_count' => $this->view_count ?? 0,         // Ranking only
        'created_at' => $this->created_at ? $this->created_at->timestamp : null,
        'thumbnail_url' => $this->getThumbNail(),
        'duration_ms' => $this->duration_ms,
    ];
}
```

**Missing**:
- ❌ No keywords array
- ❌ No tags array
- ❌ No extracted_keywords
- ❌ No searchable concatenation field

---

### 3. Algolia Configuration - LIMITED SEARCHABLE ATTRIBUTES

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/config/scout.php`

**Current config (lines 119-135)**:
```php
'all_videos' => [
    'searchableAttributes' => [
        'video_title',      // ✓ Searchable
        'description',      // ✓ Searchable
        'channel_name',     // ✓ Searchable
    ],
    'attributesForFaceting' => [
        'filterOnly(category_id)',
        'filterOnly(channel_id)',
        'filterOnly(is_public)',
        'filterOnly(audio_only)',
    ],
    'customRanking' => [
        'desc(view_count)',
        'desc(created_at)',
    ],
],
```

**Missing searchable attributes**:
- ❌ keywords (would be included if it existed)
- ❌ tags (would be included if it existed)
- ❌ extracted_keywords (would be included if it existed)

---

### 4. SearchController - FALLBACK SEARCH LIMITED

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

**Database fallback search (lines 85-91)**:
```php
$q->where('video_title', 'LIKE', "%{$query}%")
  ->orWhere('description', 'LIKE', "%{$query}%")
  ->orWhereHas('channel', function($q) use ($query) {
      $q->where('channel_name', 'LIKE', "%{$query}%");
  });
```

**Missing**:
- ❌ No keyword field to search
- ❌ No tag field to search
- ❌ No extracted keywords fallback

**Suggestions endpoint (lines 198-204)**:
```php
$videos = PlatformVideo::with('channel')
    ->where('is_public', true)
    ->where('video_title', 'LIKE', "%{$query}%")  // Only searches title
    ->orderByDesc('view_count')
    ->limit(5)
```

---

### 5. Flutter App - NO KEYWORD INPUT

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart`

**Video model (lines 5-80)**:
```dart
class Video {
  String? id;
  String channelID;
  String channelName;
  String videoTitle;
  String category;
  String language;
  String? videoURL;
  String? audioURL;
  String? thumbNail;
  // ... other fields
  
  // ❌ NO keywords field
  // ❌ NO tags field
  // ❌ NO labels field
}
```

**toJson() method (lines 82-103)**:
```dart
Map<String, dynamic> toJson() {
  int randomValue = Random().nextInt(1000000);
  
  return {
    'id': id,
    'channelID': channelID,
    'videoTitle': videoTitle,
    'category': category,
    'language': language,
    'videoURL': videoURL,
    'audioURL': audioURL,
    // ... no keywords
  };
}
```

---

## What's Currently Searchable

### ✓ Working Search Fields
1. **video_title** - Primary field, indexed in Algolia
2. **description** - Full text search, indexed in Algolia
3. **channel_name** - Channel field, indexed in Algolia

### ✓ Working Filters
1. category_id
2. channel_id
3. is_public
4. audio_only

### ✓ Working Ranking
1. view_count (descending)
2. created_at (descending)

---

## What's NOT Searchable

### ❌ Missing Fields
| Field | Type | Reason |
|-------|------|--------|
| keywords | Array/Text | Never added to schema |
| tags | Array/Text | Never added to schema |
| labels | Array/Text | Never added to schema |
| extracted_keywords | JSON/Text | No extraction logic exists |

### ❌ Missing Features
| Feature | Status | Impact |
|---------|--------|--------|
| Keyword input UI | Not implemented | Users can't add keywords |
| Keyword extraction | Not implemented | Auto-tags not generated |
| Keyword storage | Not implemented | No database column |
| Keyword search | Not implemented | Search doesn't check keywords |
| Keyword display | Not implemented | UI doesn't show keywords |

---

## Implementation Requirements

### To Add Keyword Search, You Need:

#### 1. Database Changes
```sql
-- Add keywords column to platform_videos
ALTER TABLE platform_videos 
ADD COLUMN keywords JSON DEFAULT NULL 
COMMENT 'Array of searchable keywords/tags';

-- Update full text index
ALTER TABLE platform_videos 
DROP INDEX video_search;

-- Add new full text index with keywords
-- Note: JSON cannot be directly indexed, need to handle in query
```

#### 2. Model Changes
```php
// In PlatformVideo fillable array
protected $fillable = [
    // ... existing fields
    'keywords', // ✓ Add this
];

// In toSearchableArray()
public function toSearchableArray()
{
    return [
        // ... existing fields
        'keywords' => $this->keywords ?? [], // ✓ Add this
    ];
}
```

#### 3. Scout Configuration
```php
// In config/scout.php
'searchableAttributes' => [
    'video_title',
    'description',
    'channel_name',
    'keywords',  // ✓ Add this
],
```

#### 4. Controller Updates
```php
// In SearchController database fallback
$q->where('video_title', 'LIKE', "%{$query}%")
  ->orWhere('description', 'LIKE', "%{$query}%")
  ->orWhere('keywords', 'LIKE', "%{$query}%")  // ✓ Add this
  ->orWhereHas('channel', function($q) use ($query) {
      $q->where('channel_name', 'LIKE', "%{$query}%");
  });
```

#### 5. Flutter App Changes
```dart
// In Video model
class Video {
  // ... existing fields
  List<String>? keywords;  // ✓ Add this
  
  // In toJson()
  'keywords': keywords ?? [],  // ✓ Add this
  
  // In fromJson()
  keywords = List<String>.from(map['keywords'] ?? []),  // ✓ Add this
}
```

#### 6. Upload UI
- Add keyword input field to video upload screen
- Support comma-separated keywords or tags UI
- Validate keyword input (length, count limits)

---

## Example Searches That WON'T Work

Currently these searches **fail** if looking for keywords:

```
Search: "Torah" (if only in keywords, not title/description)
→ NO RESULTS ❌

Search: "Lecture" (if only in keywords)
→ NO RESULTS ❌

Search: "Beginner Level" (if only in keywords)
→ NO RESULTS ❌

Search: "Rabbi Cohen" (channel name works, but keywords don't)
→ WORKS ✓ (only because of channel name)
```

---

## Data Flow Comparison

### Current (Without Keywords)
```
User Upload → Video Object → Only Title/Description Stored
                                      ↓
                                 Algolia Index
                                      ↓
                                 Search Results
                                 (Limited to 3 fields)
```

### Required (With Keywords)
```
User Upload → Video Object → Title/Description/Keywords Stored
                                      ↓
                                 Algolia Index
                                      ↓
                                 Search Results
                                 (4+ fields searchable)
```

---

## Priority Ranking

### High Priority (Must Have)
1. Add keywords field to database
2. Add keywords to Video model
3. Add keywords to Algolia config
4. Update SearchController queries

### Medium Priority (Should Have)
1. Add keyword input to Flutter upload UI
2. Add keyword display to video cards
3. Add keyword suggestions in upload form

### Low Priority (Nice to Have)
1. Keyword auto-extraction from description
2. Trending keywords display
3. Keyword-based recommendations

---

## Effort Estimate

| Task | Time | Difficulty |
|------|------|------------|
| Database migration | 30 min | Easy |
| Model updates | 30 min | Easy |
| Config updates | 15 min | Easy |
| Controller updates | 30 min | Easy |
| Flutter model changes | 1 hour | Medium |
| Flutter UI changes | 2 hours | Medium |
| Testing | 1 hour | Medium |
| **TOTAL** | **5.5 hours** | **Easy-Medium** |

---

## Success Criteria

When implemented, users will be able to:

1. ✓ Add keywords to videos during upload
2. ✓ Search videos by keywords
3. ✓ See keyword suggestions in autocomplete
4. ✓ Filter/sort by keyword relevance
5. ✓ View video keywords in video cards

---

## Current Behavior vs Required

| Feature | Current | Required | Gap |
|---------|---------|----------|-----|
| Title search | ✓ Works | ✓ Works | None |
| Description search | ✓ Works | ✓ Works | None |
| Channel search | ✓ Works | ✓ Works | None |
| Keyword search | ❌ N/A | ✓ Works | MISSING |
| Keyword storage | ❌ None | ✓ JSON/Array | MISSING |
| Keyword input UI | ❌ None | ✓ UI Field | MISSING |
| Keyword display | ❌ None | ✓ Show Keywords | MISSING |

---

## Root Cause Summary

**Why keywords aren't searched**:

1. **No storage mechanism** - Database has no keywords field
2. **No input method** - Flutter UI doesn't accept keywords
3. **No indexing** - Algolia doesn't know about keywords
4. **No query support** - SearchController doesn't query keywords
5. **No sync method** - Keywords never reach from app → Laravel → Algolia

This is a **complete feature gap**, not a configuration issue.

---

## Recommendations

### Option 1: Full Keyword Implementation (Recommended)
- Add keyword field to database
- Update all layers (Flutter → Laravel → Algolia)
- Add UI for keyword input and display
- Estimated: 5-6 hours

### Option 2: Extract Keywords from Description
- Use description to extract keywords automatically
- No UI changes needed for input
- Faster implementation
- Less control over keywords
- Estimated: 2-3 hours

### Option 3: Leverage Existing Fields
- Improve description search (more granular)
- Use category as a keyword filter
- No database changes needed
- Limited search capability
- Estimated: 1 hour

---

## Related Issues

This affects:
1. **Search Suggestions** - Can't suggest by keywords
2. **Search Results** - Missing keyword-based results
3. **Video Discovery** - Users can't find videos by topic
4. **Content Organization** - No way to tag/categorize beyond category

---

## Files That Need Changes

| File | Change | Priority |
|------|--------|----------|
| `2025_10_30_214927_create_platform_videos_table.php` | Add keywords column | High |
| `PlatformVideo.php` | Add keywords to fillable & toSearchableArray | High |
| `config/scout.php` | Add keywords to searchableAttributes | High |
| `SearchController.php` | Update search/suggestions queries | High |
| `video.dart` | Add keywords field & methods | High |
| Upload views | Add keyword input UI | Medium |
| Video card views | Display keywords | Medium |

---

## Testing Checklist

- [ ] Add keywords to test video in database
- [ ] Verify keywords appear in Algolia index
- [ ] Search for keyword returns correct video
- [ ] Keywords show in autocomplete suggestions
- [ ] Filter by keyword works
- [ ] Keywords are searchable in database fallback
- [ ] UI displays keywords in video cards
- [ ] Flutter app can set keywords on upload

---

## Conclusion

Video keyword search is **not working because the feature was never fully implemented**. It requires:

1. Database schema changes
2. Model updates across all layers
3. Search configuration updates
4. UI implementation for input and display
5. Integration testing

**Status**: Ready for implementation  
**Complexity**: Medium  
**Time**: 5-6 hours  
**Priority**: High (core search feature)

---

## Next Steps

1. **Decide on implementation approach** (Full keywords vs. other options)
2. **Create database migration** to add keywords column
3. **Update models** (Laravel & Flutter)
4. **Implement UI** for keyword input
5. **Update search logic** across all components
6. **Test thoroughly** on web and mobile
7. **Monitor Algolia sync** during rollout

