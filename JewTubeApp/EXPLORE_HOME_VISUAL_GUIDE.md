# Explore & Home Screen Query Patterns - Visual Guide

## 📊 Screen Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                       EXPLORE SCREEN                             │
│                   (explore_screen.dart)                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────────┐                                           │
│  │   CATEGORIES     │  ← FirebasePath.categoryC                │
│  │   (Horizontal)   │     .orderBy('totalVideos')               │
│  └──────────────────┘     NOT MIGRATED (Not video query)        │
│                                                                  │
│  ┌──────────────────┐                                           │
│  │    CHANNELS      │  ← FirebasePath.channelC                 │
│  │   (Horizontal)   │     .orderBy('numberofcounts')            │
│  └──────────────────┘     NOT MIGRATED (Not video query)        │
│                                                                  │
│  ┌──────────────────────────────────────────────────┐          │
│  │           POPULAR VIDEOS (Horizontal)             │          │
│  │   ┌────────────────────────────────────────┐     │          │
│  │   │  buildByTypeQuery('popular')           │     │          │
│  │   │  ✅ includePublicFilter: true          │     │          │
│  │   │  ✅ includeLanguageFilter: true        │     │          │
│  │   │  ✅ Sort by 'views' descending         │     │          │
│  │   └────────────────────────────────────────┘     │          │
│  └──────────────────────────────────────────────────┘          │
│                                                                  │
│  ┌──────────────────────────────────────────────────┐          │
│  │           RECENT VIDEOS (Horizontal)              │          │
│  │   ┌────────────────────────────────────────┐     │          │
│  │   │  buildByTypeQuery('recent')            │     │          │
│  │   │  ✅ includePublicFilter: true          │     │          │
│  │   │  ✅ includeLanguageFilter: true        │     │          │
│  │   │  ✅ Sort by 'uploadTime' descending    │     │          │
│  │   └────────────────────────────────────────┘     │          │
│  └──────────────────────────────────────────────────┘          │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 🔄 Navigation Flow

```
┌─────────────────┐
│ EXPLORE SCREEN  │
└────────┬────────┘
         │
         ├───────────────────────┐
         │                       │
         ▼                       ▼
┌─────────────────┐    ┌─────────────────────┐
│ Category Tile   │    │ "View All" Buttons  │
│   Tapped        │    │      Clicked        │
└────────┬────────┘    └──────────┬──────────┘
         │                        │
         │                        ├──────────┐
         ▼                        ▼          ▼
┌──────────────────────────────────────────────────────┐
│       SINGLE CATEGORY VIDEOS SCREEN                  │
│     (single_category_all_videos_screen.dart)         │
├──────────────────────────────────────────────────────┤
│                                                       │
│  Arguments: [isCategorySelected, categoryName, type] │
│                                                       │
│  ┌─────────────────────────────────────────────┐    │
│  │ SCENARIO 1: Category Selected                │    │
│  │ Args: [true, "Torah", null]                  │    │
│  │                                               │    │
│  │ buildCategoryQuery(                          │    │
│  │   category: "Torah",                         │    │
│  │   includePublicFilter: true,                 │    │
│  │   includeLanguageFilter: true,               │    │
│  │   orderBy: 'uploadTime',  // or 'views'      │    │
│  │   descending: true                           │    │
│  │ )                                             │    │
│  └─────────────────────────────────────────────┘    │
│                                                       │
│  ┌─────────────────────────────────────────────┐    │
│  │ SCENARIO 2: Popular Videos                   │    │
│  │ Args: [false, null, "popular"]               │    │
│  │                                               │    │
│  │ buildByTypeQuery(                            │    │
│  │   videosType: 'popular',                     │    │
│  │   includePublicFilter: true,                 │    │
│  │   includeLanguageFilter: true                │    │
│  │ )                                             │    │
│  └─────────────────────────────────────────────┘    │
│                                                       │
│  ┌─────────────────────────────────────────────┐    │
│  │ SCENARIO 3: Recent Videos                    │    │
│  │ Args: [false, null, "recent"]                │    │
│  │                                               │    │
│  │ buildByTypeQuery(                            │    │
│  │   videosType: 'recent',                      │    │
│  │   includePublicFilter: true,                 │    │
│  │   includeLanguageFilter: true                │    │
│  │ )                                             │    │
│  └─────────────────────────────────────────────┘    │
│                                                       │
└───────────────────────────────────────────────────────┘
```

---

## 🎯 Query Pattern Comparison

### BEFORE Migration

```
┌────────────────────────────────────────────────────────┐
│ EXPLORE SCREEN - Popular Videos Query                 │
├────────────────────────────────────────────────────────┤
│                                                         │
│ Step 1: Build base query                               │
│   Query popularVideosBaseQuery =                       │
│     FirebasePath.allVideosC                            │
│       .where('isPublic', isEqualTo: true)              │
│       .orderBy('views', descending: true);             │
│                                                         │
│ Step 2: Apply custom language filter                   │
│   final popularVideosQuery =                           │
│     _buildQueryForLanguages(                           │
│       popularVideosBaseQuery,                          │
│       selectedLanguages                                │
│     );                                                  │
│                                                         │
│ Helper Function: _buildQueryForLanguages               │
│   if (languages.isEmpty ||                             │
│       languages.contains('All')) {                     │
│     return baseQuery;                                  │
│   }                                                     │
│   return baseQuery.where('language',                   │
│                          whereIn: languages);          │
│                                                         │
│ ❌ Issues:                                              │
│   • Custom helper duplicates logic                     │
│   • No language list limit (Firestore max = 10)        │
│   • Duplicate pattern for popular/recent               │
└────────────────────────────────────────────────────────┘
```

### AFTER Migration

```
┌────────────────────────────────────────────────────────┐
│ EXPLORE SCREEN - Popular Videos Query                 │
├────────────────────────────────────────────────────────┤
│                                                         │
│ Single Step: Use VideoQueryHelper                      │
│   final popularVideosQuery =                           │
│     VideoQueryHelper.buildByTypeQuery(                 │
│       videosType: 'popular',                           │
│       includePublicFilter: true,                       │
│       includeLanguageFilter: true,                     │
│     );                                                  │
│                                                         │
│ ✅ Benefits:                                            │
│   • Single line call                                   │
│   • Enforces 10-item language limit                    │
│   • Consistent with other screens                      │
│   • No custom helper needed                            │
└────────────────────────────────────────────────────────┘
```

---

## 🔍 Query Filter Ordering

### Firestore Query Rules

```
┌───────────────────────────────────────────────────────┐
│          FIRESTORE QUERY CONSTRUCTION ORDER            │
├───────────────────────────────────────────────────────┤
│                                                        │
│  1. WHERE clauses (equality filters first)            │
│     ↓                                                  │
│  2. WHERE clauses (array-contains / whereIn)          │
│     ↓                                                  │
│  3. ORDER BY                                           │
│     ↓                                                  │
│  4. LIMIT                                              │
│                                                        │
│  ✅ CORRECT ORDER:                                     │
│     .where('isPublic', isEqualTo: true)               │
│     .where('category', isEqualTo: 'Torah')            │
│     .where('language', whereIn: ['English', 'Hebrew']) │
│     .orderBy('uploadTime', descending: true)          │
│                                                        │
│  ❌ INCORRECT ORDER:                                   │
│     .orderBy('uploadTime', descending: true)          │
│     .where('isPublic', isEqualTo: true)  ← ERROR!     │
│                                                        │
└───────────────────────────────────────────────────────┘
```

### VideoQueryHelper Enforces Correct Order

```
buildCategoryQuery() Implementation:
┌─────────────────────────────────────┐
│ Query query = FirebasePath.allVideosC;
│
│ if (includePublicFilter) {
│   query = query.where('isPublic',  ← Step 1: Equality filter
│                       isEqualTo: true);
│ }
│
│ query = query.where('category',    ← Step 2: Equality filter
│                     isEqualTo: category);
│
│ if (includeLanguageFilter) {
│   query = query.where('language',  ← Step 3: WhereIn filter
│                       whereIn: filteredLanguages);
│ }
│
│ query = query.orderBy(orderBy,     ← Step 4: OrderBy
│                       descending: descending);
│
│ return query;
└─────────────────────────────────────┘
```

---

## 📋 Screen State Diagram

```
┌────────────────────────────────────────────────────────────┐
│              SINGLE CATEGORY SCREEN LOGIC                  │
├────────────────────────────────────────────────────────────┤
│                                                             │
│                    ┌─────────────────┐                     │
│                    │ Screen Receives │                     │
│                    │   Arguments     │                     │
│                    └────────┬────────┘                     │
│                             │                              │
│                ┌────────────▼───────────┐                  │
│                │ isCategorySelected?    │                  │
│                └──┬─────────────────┬───┘                  │
│                   │ YES             │ NO                   │
│                   │                 │                      │
│         ┌─────────▼────────┐   ┌───▼──────────┐          │
│         │ Category Query   │   │  Type Query  │          │
│         │                  │   │              │          │
│         │ buildCategoryQuery( │ │ buildByTypeQuery(      │
│         │   category,      │   │   videosType,│          │
│         │   orderBy        │   │   filters    │          │
│         │ )                │   │ )            │          │
│         └──────────────────┘   └──────────────┘          │
│                   │                 │                      │
│                   └────────┬────────┘                      │
│                            │                               │
│                   ┌────────▼────────┐                      │
│                   │  PaginateFirestore │                   │
│                   │    renders list    │                   │
│                   └────────────────────┘                   │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎨 Language Filter Flow

```
┌──────────────────────────────────────────────────────────┐
│           LANGUAGE FILTER APPLICATION LOGIC              │
├──────────────────────────────────────────────────────────┤
│                                                           │
│  User Preference                                          │
│       ↓                                                   │
│  SharedPreferencesService.instance.languageFilter         │
│       ↓                                                   │
│  ['English', 'Hebrew', 'Spanish', 'Yiddish']             │
│       ↓                                                   │
│  ┌─────────────────────────────────────┐                │
│  │ VideoQueryHelper checks:            │                │
│  │                                      │                │
│  │ 1. Is list empty?                   │                │
│  │    → NO filter applied               │                │
│  │                                      │                │
│  │ 2. Does it contain 'All'?           │                │
│  │    → NO filter applied               │                │
│  │                                      │                │
│  │ 3. Is list > 10 items?              │                │
│  │    → Limit to first 10               │                │
│  │                                      │                │
│  │ 4. Apply filter:                    │                │
│  │    .where('language', whereIn: ...)  │                │
│  └─────────────────────────────────────┘                │
│       ↓                                                   │
│  Firestore Query with Language Filter                    │
│                                                           │
└───────────────────────────────────────────────────────────┘
```

### Language Filter Scenarios

```
┌─────────────────────────────────────────────────────────────┐
│ SCENARIO 1: "All" languages selected                       │
├─────────────────────────────────────────────────────────────┤
│ Input: ['All']                                              │
│ Result: NO language filter applied                          │
│ Query: .where('isPublic', isEqualTo: true)                 │
│        .orderBy('uploadTime', descending: true)             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ SCENARIO 2: Specific languages selected (< 10)              │
├─────────────────────────────────────────────────────────────┤
│ Input: ['English', 'Hebrew', 'Spanish']                     │
│ Result: Language filter applied                             │
│ Query: .where('isPublic', isEqualTo: true)                 │
│        .where('language', whereIn: ['English', 'Hebrew',   │
│                                      'Spanish'])            │
│        .orderBy('uploadTime', descending: true)             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ SCENARIO 3: Too many languages selected (> 10)              │
├─────────────────────────────────────────────────────────────┤
│ Input: ['English', 'Hebrew', 'Spanish', 'Yiddish', ...15]   │
│ Result: Limited to first 10                                 │
│ Query: .where('isPublic', isEqualTo: true)                 │
│        .where('language', whereIn: [first 10 languages])    │
│        .orderBy('uploadTime', descending: true)             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ SCENARIO 4: Empty list                                      │
├─────────────────────────────────────────────────────────────┤
│ Input: []                                                   │
│ Result: NO language filter applied                          │
│ Query: .where('isPublic', isEqualTo: true)                 │
│        .orderBy('uploadTime', descending: true)             │
└─────────────────────────────────────────────────────────────┘
```

---

## 📊 Query Performance Comparison

### Popular Videos Query

```
BEFORE Migration:
┌─────────────────────────────────────────────────────────┐
│ Firebase Query:                                          │
│   collection: 'allVideos'                                │
│   filters:                                               │
│     - isPublic == true                                   │
│     - language IN ['English', 'Hebrew', 'Spanish', ...] │
│   orderBy: views DESC                                    │
│                                                          │
│ Firestore Reads: ~10-50 per page                        │
│ Index Required: isPublic_language_views                  │
└─────────────────────────────────────────────────────────┘

AFTER Migration:
┌─────────────────────────────────────────────────────────┐
│ Firebase Query: (IDENTICAL)                              │
│   collection: 'allVideos'                                │
│   filters:                                               │
│     - isPublic == true                                   │
│     - language IN ['English', 'Hebrew', ...10 max]  ✅   │
│   orderBy: views DESC                                    │
│                                                          │
│ Firestore Reads: ~10-50 per page                        │
│ Index Required: isPublic_language_views                  │
│ Improvement: Enforces 10-item limit ✅                   │
└─────────────────────────────────────────────────────────┘
```

### Category Videos Query

```
BEFORE Migration:
┌─────────────────────────────────────────────────────────┐
│ Firebase Query:                                          │
│   collection: 'allVideos'                                │
│   filters:                                               │
│     - isPublic == true                                   │
│     - category == 'Torah'                                │
│     - language IN [...]                                  │
│   orderBy: uploadTime DESC                               │
│                                                          │
│ Index Required: isPublic_category_language_uploadTime    │
└─────────────────────────────────────────────────────────┘

AFTER Migration:
┌─────────────────────────────────────────────────────────┐
│ Firebase Query: (IDENTICAL)                              │
│   collection: 'allVideos'                                │
│   filters:                                               │
│     - isPublic == true                                   │
│     - category == 'Torah'                                │
│     - language IN [...10 max]  ✅                        │
│   orderBy: uploadTime DESC                               │
│                                                          │
│ Index Required: isPublic_category_language_uploadTime    │
│ Improvement: Consistent with other screens ✅            │
└─────────────────────────────────────────────────────────┘
```

---

## 🎯 Decision Tree for Method Selection

```
                  ┌─────────────────────┐
                  │ Need video query?   │
                  └──────────┬──────────┘
                             │ YES
                  ┌──────────▼──────────┐
                  │ What type of query? │
                  └──┬────────────────┬─┘
                     │                │
        ┌────────────▼────┐      ┌───▼──────────┐
        │ Category-based? │      │ Type-based?  │
        └────┬────────────┘      └───┬──────────┘
             │ YES                   │ YES
    ┌────────▼────────┐    ┌─────────▼─────────┐
    │ buildCategoryQuery() │ │ buildByTypeQuery()│
    │                  │    │                   │
    │ Parameters:      │    │ Parameters:       │
    │ • category       │    │ • videosType      │
    │ • orderBy        │    │   ('popular' or   │
    │ • filters        │    │    'recent')      │
    └──────────────────┘    │ • filters         │
                            └───────────────────┘
```

---

## 🔄 Complete Migration Flow

```
┌──────────────────────────────────────────────────────────────┐
│                    MIGRATION PROCESS                         │
├──────────────────────────────────────────────────────────────┤
│                                                               │
│  Step 1: BACKUP                                               │
│    ┌──────────────────────────────────────────┐             │
│    │ git checkout -b feature/video-query-helper│             │
│    │ git commit -am "Backup before migration"  │             │
│    └──────────────────────────────────────────┘             │
│                     ↓                                         │
│  Step 2: ADD IMPORT                                           │
│    ┌──────────────────────────────────────────┐             │
│    │ import '.../video_query_helper.dart';    │             │
│    └──────────────────────────────────────────┘             │
│                     ↓                                         │
│  Step 3: REPLACE QUERIES                                      │
│    ┌──────────────────────────────────────────┐             │
│    │ OLD: Manual query building               │             │
│    │ NEW: VideoQueryHelper methods            │             │
│    └──────────────────────────────────────────┘             │
│                     ↓                                         │
│  Step 4: REMOVE OLD CODE                                      │
│    ┌──────────────────────────────────────────┐             │
│    │ Delete: _buildQueryForLanguages()        │             │
│    │ Delete: Manual filter logic              │             │
│    └──────────────────────────────────────────┘             │
│                     ↓                                         │
│  Step 5: TEST                                                 │
│    ┌──────────────────────────────────────────┐             │
│    │ ✅ Unit tests                            │             │
│    │ ✅ Integration tests                     │             │
│    │ ✅ Manual testing                        │             │
│    └──────────────────────────────────────────┘             │
│                     ↓                                         │
│  Step 6: DEPLOY                                               │
│    ┌──────────────────────────────────────────┐             │
│    │ git commit -am "Migrate to helper"       │             │
│    │ Deploy to staging                        │             │
│    │ Monitor for 24 hours                     │             │
│    │ Deploy to production                     │             │
│    └──────────────────────────────────────────┘             │
│                                                               │
└───────────────────────────────────────────────────────────────┘
```

---

## 📈 Success Metrics

```
┌────────────────────────────────────────────────────────┐
│              MEASURE THESE AFTER MIGRATION             │
├────────────────────────────────────────────────────────┤
│                                                         │
│  Code Quality                                           │
│    ✅ Lines of code reduced by 19%                     │
│    ✅ Duplicate logic eliminated                       │
│    ✅ Custom helpers removed                           │
│                                                         │
│  Query Performance                                      │
│    ✅ Language filter limit enforced (10 max)          │
│    ✅ Consistent query patterns                        │
│    ✅ Same Firestore reads as before                   │
│                                                         │
│  User Experience                                        │
│    ✅ Popular videos load correctly                    │
│    ✅ Recent videos load correctly                     │
│    ✅ Category filtering works                         │
│    ✅ Language filtering works                         │
│    ✅ Pagination works smoothly                        │
│                                                         │
│  Maintainability                                        │
│    ✅ Single source of truth                           │
│    ✅ Easier to debug                                  │
│    ✅ Easier to test                                   │
│    ✅ Consistent across screens                        │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

---

**Last Updated**: 2025-10-27
**Version**: 1.0
**Status**: Ready for Implementation ✅
