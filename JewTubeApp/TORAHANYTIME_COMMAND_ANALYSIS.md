# TorahAnytimeFetchLatest Command Analysis

## Executive Summary

The `TorahAnytimeFetchLatest` command fetches Torah lectures from the TorahAnytime API and stores them in both:
1. **MySQL Database** (Lectures table - Laravel ORM)
2. **Firestore** (all_videos collection - REST API)

The command employs dual-write pattern with duplicate checking in both systems and implements intelligent speaker-to-channel matching using string similarity algorithms.

---

## 1. API Integration & Data Fetching

### API Endpoint
```
https://api.torahanytime.com/lectures/latest-list
```

### Request Parameters
- `limit`: Number of lectures to fetch (default: 200)
- `offset`: Pagination offset (default: 0)
- `project_id`: 1 (hardcoded)

### API Response Fields
The API returns an array of lecture objects with:
```php
[
    'id'                    => int,                // TorahAnytime lecture ID
    'title'                 => string,             // Lecture title
    'speaker_title'         => string,             // e.g., "R'" or "Rabbi"
    'speaker_name_first'    => string,             // First name
    'speaker_name_last'     => string,             // Last name
    'video_url'             => string|null,        // Direct video URL
    'audio_url'             => string|null,        // Direct audio URL
    'duration'              => int,                // Duration in seconds
    'thumbnail_url'         => string,             // Thumbnail image URL (https://ta-lectures...)
    'slug'                  => string,             // URL slug
    'date_recorded'         => string (ISO 8601), // Recording date
    'date_to_show'          => string (ISO 8601), // Display date
    'female'                => bool,               // Speaker gender
    'language_name'         => string,             // Language code
    'categories'            => array,              // Category objects with 'name' field
]
```

---

## 2. Current Firebase Write Patterns

### 2.1 Firestore Collection: `all_videos`

**Write Method**: `FirebaseFirestoreService::setDocument()`

**Document Structure**:
```php
$data = [
    // Generated fields
    'id'                => $id,                           // Auto-generated Firestore ID
    'category'          => $bestCategory,                 // Matched category name
    'channelID'         => $bestMatchDocumentId,          // Matched channel's Firestore ID
    'channelImage'      => $bestMatchChannel['profileurl'],
    'channelName'       => $channelNameToUse,             // Speaker/channel name
    'isMp4'             => !empty($lecture['video_url']), // Boolean
    'isPublic'          => true,                          // Boolean
    'uploadTime'        => new DateTime(),                // Firestore Timestamp
    
    // Direct API fields
    'language'          => $lecture['language_name'] ?? 'Hebrew',
    'thumbNail'         => $lecture['thumbnail_url'],     // NULL if empty
    'videoTitle'        => $lecture['title'],
    'videoURL'          => $lecture['video_url'] ?? null, // NULL if no video
    'audioURL'          => $lecture['audio_url'] ?? null, // NULL if no audio
    'videoduration'     => ($lecture['duration'] ?? 0) * 1000, // Converted to milliseconds
    'views'             => rand(1000, 10000),             // Random initialization
    
    // Metadata fields
    'ta'                => true,                          // TorahAnytime flag
    'ta_lecture_id'     => (string)$lectureId,            // Original API ID
    'speaker_name'      => $speakerFullName,              // Full name
    'date_recorded'     => $lecture['date_recorded'] ?? null,
];

$this->firestoreService->setDocument('all_videos', $id, $data);
```

**Data Type Conversions**:
| Field | API | Firestore | Notes |
|-------|-----|-----------|-------|
| duration | seconds (int) | milliseconds (int) | Multiplied by 1000 |
| uploadTime | N/A | DateTime object | Server timestamp |
| views | N/A | int (random) | 1000-10000 |
| video_url | string | string or null | Checked with empty() |
| audio_url | string | string or null | Checked with empty() |
| thumbnail_url | string | string or null | Handled null |

### 2.2 Firestore Collection: `channels` (Update Operation)

**Write Method**: `FirebaseFirestoreService::updateDocument()` 

**Updated Fields**:
```php
[
    ['path' => 'recentUploadTime', 'value' => new DateTime()],
    ['path' => 'recentvideoslist', 'value' => [$data]], // Note: arrayUnion not available
]
```

**Important Limitation**: The REST API does NOT support `arrayUnion` operation, so it completely replaces the `recentvideoslist` array instead of appending to it.

---

## 3. MySQL Database Writes

### 3.1 Table: `lectures`

**Model**: `App\Models\Lecture` (Eloquent Model)

**Write Method**: `Lecture::create()`

**Table Structure**:
```sql
CREATE TABLE lectures (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    external_id BIGINT UNIQUE,         -- TorahAnytime lecture ID
    title VARCHAR(255) NOT NULL,
    speaker_name_first VARCHAR(255) NULLABLE,
    speaker_name_last VARCHAR(255) NULLABLE,
    speaker_title VARCHAR(255) NULLABLE,
    video_url VARCHAR(255) NULLABLE,
    audio_url VARCHAR(255) NULLABLE,
    video_duration INT NULLABLE,       -- ADDED in migration 2025_04_28
    thumbnail_url VARCHAR(255) NULLABLE,
    slug VARCHAR(255) NULLABLE,
    date_recorded TIMESTAMP NULLABLE,
    date_to_show TIMESTAMP NULLABLE,
    female BOOLEAN DEFAULT FALSE,
    language_name VARCHAR(255) NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**Data Saved**:
```php
Lecture::create([
    'external_id'       => $lecture['id'],
    'title'             => $lecture['title'] ?? '',
    'speaker_name_first' => $lecture['speaker_name_first'] ?? null,
    'speaker_name_last' => $lecture['speaker_name_last'] ?? null,
    'speaker_title'     => $lecture['speaker_title'] ?? null,
    'video_url'         => $lecture['video_url'] ?? null,
    'audio_url'         => $lecture['audio_url'] ?? null,
    'video_duration'    => $lecture['duration'] ?? null, // SECONDS (not converted)
    'thumbnail_url'     => $lecture['thumbnail_url'] ?? null,
    'slug'              => $lecture['slug'] ?? null,
    'date_recorded'     => Carbon::parse($lecture['date_recorded'])->format('Y-m-d'),
    'date_to_show'      => Carbon::parse($lecture['date_to_show'])->format('Y-m-d H:i:s'),
    'female'            => $lecture['female'] ?? false,
    'language_name'     => $lecture['language_name'] ?? null,
]);
```

**Key Differences from Firestore**:
- `video_duration` is stored in SECONDS (not converted to milliseconds)
- Timestamps are formatted as strings (Y-m-d, Y-m-d H:i:s)
- No views, category, or channel metadata stored in MySQL
- Acts as a backup/reference table, not primary data source

---

## 4. Duplicate Detection Logic

### 4.1 Dual Duplicate Check

The command checks for duplicates in BOTH systems:

```
API Response
    ↓
[1] Check Laravel DB: Lecture::where('external_id', $lectureId)->exists()
    └─ SKIP if found (reason: 'duplicate_laravel')
    ↓
[2] Check Firestore: query('all_videos', [['field' => 'ta_lecture_id', 'op' => 'EQUAL', 'value' => $lectureId]])
    └─ SKIP if found (reason: 'duplicate_firestore')
    ↓
[3] Check media: empty($lecture['video_url']) && empty($lecture['audio_url'])
    └─ SKIP if no media (reason: 'no_media_url')
    ↓
Proceed to channel matching & save
```

**Efficiency Issue**: The duplicate check queries all Firestore documents in memory (inefficient for large collections).

---

## 5. Speaker-to-Channel Matching Algorithm

### 5.1 Matching Strategy (Three-Phase Approach)

```
Phase 1: EXACT HEBREW MAP MATCH
├─ Build normalized map from $hebrewNamesMap
├─ Normalize speaker name
└─ Look for exact channel match with Hebrew name

Phase 2: EXACT ENGLISH MATCH
├─ If no Phase 1 match
├─ Compare speaker full name with each channel name
└─ Case-insensitive exact match

Phase 3: SIMILARITY MATCHING (Fallback)
├─ If no Phase 2 match
├─ Check Hebrew map similarity (threshold: 80%)
├─ Check direct channel similarity (threshold: 85% or 75% with last name match)
└─ Require minimum 75% score
```

### 5.2 Speaker Name Normalization

```php
private function normalizeName($name)
{
    // 1. Convert to lowercase
    $normalized = mb_strtolower($name);
    // 2. Remove non-letter characters (except spaces)
    $normalized = preg_replace('/[^\p{L}\s]/u', '', $normalized);
    // 3. Collapse multiple spaces to one
    $normalized = preg_replace('/\s+/', ' ', $normalized);
    // 4. Trim whitespace
    return trim($normalized);
}
```

### 5.3 Hebrew Names Map

Hardcoded mappings (76 entries) covering:
- Official titles: "R' Meir Eliahu" → "רב מאיר אליהו"
- Alternative spellings: "Rabbi Meir Eliahu", "Meir Eliahu"
- Rav variants: "Rav Meir Eliahu"

---

## 6. Category Matching Algorithm

```
For each lecture category from API:
    1. Get category name from API
    2. Calculate similarity % with each Firestore category
    3. Select category with highest similarity
    4. If best score < 80%, default to "Torah Classes"
```

---

## 7. Data Flow Diagram

```
┌──────────────────────────────────────────┐
│ TorahAnytime API                         │
│ (TorahAnytimeFetchLatest command)        │
└──────────────────┬──────────────────────┘
                   │ HTTP GET
                   ↓
        ┌─ Response JSON [array of lectures]
        │
        ├─→ Fetch Channels from Firestore
        ├─→ Fetch Categories from Firestore
        │
        ├─ FOR EACH LECTURE:
        │   ├─→ Check Laravel DB (external_id)
        │   ├─→ Check Firestore (ta_lecture_id)
        │   ├─→ Check media URLs exist
        │   ├─→ Match speaker to channel
        │   ├─→ Match category
        │   │
        │   └─ IF NOT DUPLICATE & HAS MATCH:
        │       ├─→ [WRITE 1] Lecture::create() → MySQL lectures table
        │       ├─→ [WRITE 2] setDocument() → Firestore all_videos
        │       └─→ [WRITE 3] updateDocument() → Firestore channels.recentUploadTime + recentvideoslist
        │
        ├─ Log each result to CommandLog (Firestore)
        │
        └─ Command Complete
```

---

## 8. Error Handling & Logging

### 8.1 Error Scenarios

| Scenario | Handling | Logged As |
|----------|----------|-----------|
| API fails | Exit with error | `markFailed()` |
| Duplicate in Laravel DB | Skip | `skipVideo('duplicate_laravel')` |
| Duplicate in Firestore | Skip | `skipVideo('duplicate_firestore')` |
| No video/audio URL | Skip | `skipVideo('no_media_url')` |
| Channel match score < 75% | Skip | `skipVideo('no_channel_match')` |
| Firestore write fails | Silent fail (no rollback) | Log info |
| Firebase credentials missing | API calls fail gracefully | Log in service |

### 8.2 CommandLog Integration

**Firestore Collection**: `command_logs`

**Logged Statistics**:
```php
'statistics' => [
    'videos_fetched'    => count($lectures),      // Total from API
    'videos_added'      => count($saved),         // Successfully saved
    'videos_skipped'    => count($skipped),       // Duplicates/no match
    'videos_failed'     => count($errors),        // Errors
    'channels_processed' => 0,                    // Not used in this command
],
'videos_added' => [...],   // Array of {id, title, added_at}
'videos_skipped' => [...], // Array of {id, reason}
'errors' => [...]          // Array of {message, timestamp}
'options' => [
    'dry-run' => boolean,
    'limit' => int,
    'offset' => int,
]
```

---

## 9. Dependency Tree

```
TorahAnytimeFetchLatest (Command)
├─ FirebaseFirestoreService (Service)
│  ├─ FirestoreRestService (Base Service)
│  │  ├─ Google\Cloud\Core\Timestamp
│  │  └─ Http facade (Laravel)
│  └─ getDocuments(), query(), setDocument(), updateDocument()
├─ Lecture Model (Eloquent)
│  └─ lectures table (MySQL)
├─ CommandLog Model (Firebase)
├─ Video Model (Firebase)
│  └─ all_videos collection
├─ Channel Model (Firebase)
│  └─ channels collection
└─ Category Model (Firebase)
   └─ categories collection
```

---

## 10. Services & Models Used

### 10.1 Models

| Model | Type | Collection/Table | Purpose |
|-------|------|------------------|---------|
| `Lecture` | Eloquent | `lectures` (MySQL) | Reference/backup storage |
| `Video` | Firebase | `all_videos` (Firestore) | Primary video data |
| `Channel` | Firebase | `channels` (Firestore) | Channel metadata & recentvideoslist |
| `CommandLog` | Firebase | `command_logs` (Firestore) | Execution tracking |

### 10.2 Services

| Service | Method | Purpose |
|---------|--------|---------|
| `FirebaseFirestoreService` | `getDocuments()` | Fetch all channels & categories |
| `FirebaseFirestoreService` | `query()` | Find duplicates by ta_lecture_id |
| `FirebaseFirestoreService` | `setDocument()` | Create/update video in all_videos |
| `FirebaseFirestoreService` | `updateDocument()` | Update channel's recentUploadTime |
| `FirebaseFirestoreService` | `generateId()` | Generate Firestore document IDs |

---

## 11. Key Code Sections

### 11.1 Channel Matching (Lines 157-273)
- Builds Hebrew names map from hardcoded array
- Three-phase matching: exact Hebrew, exact English, similarity-based
- Uses `similar_text()` for string similarity
- Skips if best match < 75% score

### 11.2 Category Matching (Lines 275-288)
- Gets first category from API
- Calculates similarity with Firestore categories
- Defaults to "Torah Classes" if score < 80%

### 11.3 Firestore Write (Lines 290-344)
- Generates new Firestore document ID
- Converts duration: seconds → milliseconds
- Sets random views (1000-10000)
- Updates channel's recentUploadTime and recentvideoslist
- Logs progress to CommandLog

### 11.4 MySQL Write (Line 306)
- Creates Lecture record with external_id as unique key
- Duration stored in seconds (NOT converted)
- Date fields formatted as strings

---

## 12. Current Limitations & Issues

### 12.1 Performance Issues
1. **No Pagination in Firestore Queries**: `getDocuments()` fetches all documents with pagination, but duplicate check queries all in-memory
2. **REST API Limitations**: No array union, must replace entire array
3. **String Similarity**: Uses PHP's `similar_text()` which is O(n²)
4. **Category Matching**: Fetches all categories on each run

### 12.2 Data Inconsistencies
1. **Duration Units**: MySQL stores seconds, Firestore stores milliseconds
2. **Timestamp Formats**: MySQL stores formatted strings, Firestore stores ISO 8601
3. **recentvideoslist**: REST API overwrites entire array instead of appending
4. **Random Views**: Generated every time, no persistence across syncs

### 12.3 No Rollback/Transaction
- If Firestore write fails, MySQL already committed
- No transactional integrity between systems
- Partial success scenarios possible

### 12.4 Missing Validation
- No URL validation (video_url, audio_url, thumbnail_url)
- No title length validation
- No duration validation (could be 0 or negative)
- No speaker name validation

---

## 13. Optional Dependencies

### 13.1 Conditional Features
- `--dry-run`: Logs but doesn't save to any system
- `--limit=200`: API pagination (Firestore fetches all)
- `--offset=0`: API pagination

### 13.2 Hardcoded Dependencies
- Memory limit: 512M
- Video URL base: https://ta-lectures (TorahAnytime domain)
- Thumbnail domain: https://ta-lectures
- Random view range: 1000-10000
- Duration conversion factor: 1000 (seconds to milliseconds)

---

## 14. Specific Code Patterns to Understand

### 14.1 FirebaseModel Base Class Pattern
```php
// Generated ID creation
$id = $this->firestoreService->generateId('all_videos');

// Document creation with ID
$this->firestoreService->setDocument('all_videos', $id, $data);

// Query building
$this->firestoreService->query('all_videos', [
    ['field' => 'ta_lecture_id', 'op' => 'EQUAL', 'value' => (string)$lectureId]
]);
```

### 14.2 Dual Write Pattern
```
Lecture::create(...) → MySQL
↓ (separate transaction)
FirebaseFirestoreService::setDocument(...) → Firestore
↓ (separate transaction)
FirebaseFirestoreService::updateDocument(...) → Firestore channels
```

### 14.3 DateTime Handling
- API returns ISO 8601 strings
- Carbon parses for MySQL formatting
- new DateTime() for Firestore Timestamp
- `toFirestoreValue()` handles conversion

---

## 15. Reference: Similar YouTube Command

The `YoutubeFetchLatest` command (lines 1-100) follows similar pattern:
- Fetches from API (YouTube v3)
- Checks duplicates: Laravel DB → Firestore
- Saves to: YoutubeVideo (MySQL) + Firestore
- Uses same CommandLog tracking
- Different channels mapping (hardcoded YouTube→Firestore IDs)

---

## 16. Firestore Document ID Generation

```php
// From FirestoreRestService line 324
protected function generateId(string $collection): string
{
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $id = '';
    for ($i = 0; $i < 20; $i++) {
        $id .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $id;
}
```
- Generates random 20-character alphanumeric IDs
- Similar to Firestore's auto-ID format
- No uniqueness guarantee at generation time (checked on write)

---

## Summary Table: Write Operations

| System | Collection | Method | Trigger | Data Fields | Fail Behavior |
|--------|-----------|--------|---------|-------------|---------------|
| MySQL | `lectures` | `Lecture::create()` | For each lecture | external_id, title, speaker_*, URLs, dates, duration | Rolls back (transaction) |
| Firestore | `all_videos` | `setDocument()` | For each lecture | video metadata, channel ref, category, ta_* fields | Continues (no rollback) |
| Firestore | `channels` | `updateDocument()` | For each lecture | recentUploadTime, recentvideoslist | Overwrites array, continues |
| Firestore | `command_logs` | `CommandLog::save()` | Periodic updates | statistics, videos_added, videos_skipped, errors | Continues (logging only) |

