# TorahAnytimeFetchLatest - Data Structures Reference

## 1. API Response Structure

### Example API Response (Single Lecture Object)

```json
{
  "id": 365304,
  "title": "Parashat Shemot",
  "speaker_title": "R'",
  "speaker_name_first": "Meir",
  "speaker_name_last": "Eliahu",
  "video_url": "https://ta-lectures.s3.amazonaws.com/...mp4",
  "audio_url": "https://ta-lectures.s3.amazonaws.com/...mp3",
  "duration": 3600,
  "thumbnail_url": "https://ta-lectures.s3.amazonaws.com/...jpg",
  "slug": "parashat-shemot-365304",
  "date_recorded": "2025-01-01T00:00:00Z",
  "date_to_show": "2025-01-02T10:30:00Z",
  "female": false,
  "language_name": "Hebrew",
  "categories": [
    {
      "id": 1,
      "name": "Torah Classes"
    }
  ]
}
```

---

## 2. MySQL Database - lectures Table

### Schema

```sql
CREATE TABLE lectures (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    external_id BIGINT UNSIGNED UNIQUE NOT NULL COMMENT 'TorahAnytime API lecture ID',
    title VARCHAR(255) NOT NULL,
    speaker_name_first VARCHAR(255) NULLABLE,
    speaker_name_last VARCHAR(255) NULLABLE,
    speaker_title VARCHAR(255) NULLABLE,
    video_url VARCHAR(255) NULLABLE,
    audio_url VARCHAR(255) NULLABLE,
    video_duration INT NULLABLE COMMENT 'Duration in SECONDS (not milliseconds!)',
    thumbnail_url VARCHAR(255) NULLABLE,
    slug VARCHAR(255) NULLABLE,
    date_recorded TIMESTAMP NULLABLE,
    date_to_show TIMESTAMP NULLABLE,
    female BOOLEAN DEFAULT FALSE,
    language_name VARCHAR(255) NULLABLE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_external_id (external_id),
    INDEX idx_created_at (created_at),
    INDEX idx_language (language_name)
);
```

### Example MySQL Row

| Field | Value | Type |
|-------|-------|------|
| id | 1 | BIGINT |
| external_id | 365304 | BIGINT |
| title | Parashat Shemot | VARCHAR |
| speaker_name_first | Meir | VARCHAR |
| speaker_name_last | Eliahu | VARCHAR |
| speaker_title | R' | VARCHAR |
| video_url | https://ta-lectures.s3... | VARCHAR |
| audio_url | https://ta-lectures.s3... | VARCHAR |
| video_duration | 3600 | INT (SECONDS) |
| thumbnail_url | https://ta-lectures.s3... | VARCHAR |
| slug | parashat-shemot-365304 | VARCHAR |
| date_recorded | 2025-01-01 | TIMESTAMP |
| date_to_show | 2025-01-02 10:30:00 | TIMESTAMP |
| female | false | BOOLEAN |
| language_name | Hebrew | VARCHAR |
| created_at | 2025-01-03 14:20:15 | TIMESTAMP |
| updated_at | 2025-01-03 14:20:15 | TIMESTAMP |

---

## 3. Firestore - all_videos Collection

### Document Structure

```
Collection: all_videos
Document ID: AJ2k8lD3mK9pQrS5tU7v (20-char random)
```

### Fields

```json
{
  "id": "AJ2k8lD3mK9pQrS5tU7v",
  "ta": true,
  "ta_lecture_id": "365304",
  "videoTitle": "Parashat Shemot",
  "videoURL": "https://ta-lectures.s3.amazonaws.com/...mp4",
  "audioURL": "https://ta-lectures.s3.amazonaws.com/...mp3",
  "thumbNail": "https://ta-lectures.s3.amazonaws.com/...jpg",
  "videoduration": 3600000,
  "views": 7452,
  "language": "Hebrew",
  "category": "Torah Classes",
  "channelID": "XbRd1gYSqIRBBVj5tr5N",
  "channelName": "רב מאיר אליהו",
  "channelImage": "https://dpaskz9rj5m2w.cloudfront.net/XbRd1gYSqIRBBVj5tr5N/avatar/...",
  "uploadTime": "2025-01-03T14:20:15Z",
  "isMp4": true,
  "isPublic": true,
  "speaker_name": "R' Meir Eliahu",
  "date_recorded": "2025-01-01T00:00:00Z"
}
```

### Field Descriptions

| Field | Type | Source | Notes |
|-------|------|--------|-------|
| `id` | string | Generated | 20-char Firestore ID |
| `ta` | boolean | Hardcoded | Always `true` |
| `ta_lecture_id` | string | API | External ID as string (for duplicate check) |
| `videoTitle` | string | API | Lecture title |
| `videoURL` | string/null | API | Direct video URL or null |
| `audioURL` | string/null | API | Direct audio URL or null |
| `thumbNail` | string/null | API | Thumbnail URL or null |
| `videoduration` | number | API | **In MILLISECONDS** (API × 1000) |
| `views` | number | Generated | Random 1000-10000 |
| `language` | string | API | Language code (default: "Hebrew") |
| `category` | string | Matched | Category name from Firestore |
| `channelID` | string | Matched | Firestore document ID of matched channel |
| `channelName` | string | Matched | Channel/speaker name |
| `channelImage` | string | Matched | Channel profile URL |
| `uploadTime` | timestamp | Generated | Server timestamp (RFC 3339) |
| `isMp4` | boolean | Generated | `true` if video_url exists |
| `isPublic` | boolean | Hardcoded | Always `true` |
| `speaker_name` | string | API | Combined speaker name |
| `date_recorded` | string | API | ISO 8601 or null |

---

## 4. Firestore - channels Collection (Updated Field)

### Document Structure Before Update

```json
{
  "id": "XbRd1gYSqIRBBVj5tr5N",
  "channelname": "רב מאיר אליהו",
  "profileurl": "https://...",
  "recentUploadTime": "2025-01-02T10:00:00Z",
  "recentvideoslist": [
    { "id": "previous_video_id", "videoTitle": "Previous Lecture", ... }
  ]
}
```

### Document Structure After Update

```json
{
  "id": "XbRd1gYSqIRBBVj5tr5N",
  "channelname": "רב מאיר אליהו",
  "profileurl": "https://...",
  "recentUploadTime": "2025-01-03T14:20:15Z",
  "recentvideoslist": [
    { "id": "AJ2k8lD3mK9pQrS5tU7v", "videoTitle": "Parashat Shemot", ... }
  ]
}
```

### Important Note

The entire `recentvideoslist` array is **REPLACED**, not appended to. This is a limitation of the Firestore REST API which doesn't support `arrayUnion`.

---

## 5. Firestore - command_logs Collection

### Document Structure

```
Collection: command_logs
Document ID: aBcDeFgHiJkLmNoPqRsT (auto-generated)
```

### Fields

```json
{
  "id": "aBcDeFgHiJkLmNoPqRsT",
  "command_name": "torahanytime:fetch-latest",
  "status": "completed",
  "started_at": "2025-01-03T14:15:00Z",
  "completed_at": "2025-01-03T14:25:30Z",
  "duration_seconds": 630,
  "options": {
    "dry-run": false,
    "limit": 200,
    "offset": 0
  },
  "statistics": {
    "videos_fetched": 200,
    "videos_added": 15,
    "videos_skipped": 180,
    "videos_failed": 5,
    "channels_processed": 0
  },
  "videos_added": [
    {
      "id": "AJ2k8lD3mK9pQrS5tU7v",
      "title": "Parashat Shemot",
      "added_at": "2025-01-03T14:20:15Z"
    }
  ],
  "videos_skipped": [
    {
      "id": "365305",
      "reason": "duplicate_firestore"
    },
    {
      "id": "365306",
      "reason": "no_media_url"
    }
  ],
  "errors": [
    {
      "message": "Channel match not found for speaker: Unknown Rabbi",
      "timestamp": "2025-01-03T14:22:00Z"
    }
  ]
}
```

### Field Descriptions

| Field | Type | Description |
|-------|------|-------------|
| `command_name` | string | Always: `torahanytime:fetch-latest` |
| `status` | string | One of: `running`, `completed`, `failed` |
| `started_at` | timestamp | When command started |
| `completed_at` | timestamp | When command ended |
| `duration_seconds` | number | Total execution time |
| `options` | object | Command line options used |
| `statistics` | object | Count of videos by result |
| `videos_added` | array | Each with id, title, added_at |
| `videos_skipped` | array | Each with id, reason |
| `errors` | array | Each with message, timestamp |

---

## 6. Data Transformation Rules

### Duration

```
API Value: 3600 (seconds)
MySQL Storage: 3600 (seconds)
Firestore Storage: 3600000 (milliseconds)
Conversion: Firestore = API × 1000
```

### Timestamp (uploadTime in Firestore)

```
API: Returns ISO 8601 strings
Generated: new DateTime()
Firestore Conversion: 
    toFirestoreValue() → RFC 3339 format (Y-m-d\TH:i:s.u\Z)
    
Example: 2025-01-03T14:20:15.123456Z
```

### Speaker Name

```
API Fields:
    - speaker_title: "R'" or "Rabbi" or ""
    - speaker_name_first: "Meir"
    - speaker_name_last: "Eliahu"

Combined in Command (line 157):
    $speakerFullName = trim(($lecture['speaker_title'] ?? '') . ' ' . 
                           ($lecture['speaker_name_first'] ?? '') . ' ' . 
                           ($lecture['speaker_name_last'] ?? ''))
    
Result: "R' Meir Eliahu"

Stored in:
    MySQL: speaker_name_first, speaker_name_last, speaker_title (separate fields)
    Firestore: speaker_name (combined)
```

### Views

```
MySQL: Not stored
Firestore: random_int(1000, 10000) - generated once per lecture
Never updated after initial creation
```

### Thumbnail & Media URLs

```
API: Full URLs to external domains
    - video_url: https://ta-lectures.s3.amazonaws.com/...mp4
    - audio_url: https://ta-lectures.s3.amazonaws.com/...mp3
    - thumbnail_url: https://ta-lectures.s3.amazonaws.com/...jpg

MySQL: Stored as-is
Firestore: Stored as-is (no transformation)

Validation: 
    - Must have at least ONE: video_url OR audio_url
    - Skipped if both empty
```

---

## 7. Matching Maps

### Hebrew Names Map (Hardcoded)

```php
"R' Meir Eliahu" → "רב מאיר אליהו"
"Rabbi Meir Eliahu" → "רב מאיר אליהו"
"Meir Eliahu" → "רב מאיר אליהו"
"Rav Meir Eliahu" → "רב מאיר אליהו"

// Total: 76 entries covering 9 rabbis
```

### Channel Lookup

```
Firestore channels collection:
{
  "_firestore_id": "XbRd1gYSqIRBBVj5tr5N",
  "channelname": "רב מאיר אליהו",
  "profileurl": "https://...",
  ...
}

Matched via:
1. Hebrew name (exact)
2. English name (case-insensitive)
3. Similarity > 75% (with fallback options)
```

### Category Lookup

```
Firestore categories collection:
{
  "_firestore_id": "xyz123",
  "name": "Torah Classes",
  ...
}

Matched via:
- Similarity with first API category
- Falls back to "Torah Classes" if < 80% match
```

---

## 8. Data Type Mapping Table

| Field | API Type | MySQL Type | Firestore Type | Conversion |
|-------|----------|-----------|---|---|
| id (external) | int | BIGINT | string | `(string)$value` |
| title | string | VARCHAR | string | as-is |
| duration | int (seconds) | INT | int | × 1000 |
| date_recorded | ISO 8601 | TIMESTAMP | string | parse → format |
| video_url | string/null | VARCHAR | string/null | empty() check |
| thumbnail_url | string/null | VARCHAR | string/null | empty() check |
| uploadTime | generated | - | timestamp | DateTime → RFC 3339 |
| views | generated | - | int | rand(1000, 10000) |
| channel ref | matched | - | object | { ID, name, image } |

---

## 9. Command Flow with Data

```
1. Fetch API [200 lectures]
   ├─ Each has: id, title, speaker_*, video_url, audio_url, etc.
   
2. Fetch existing data
   ├─ Channels: { _firestore_id, channelname, profileurl }
   ├─ Categories: { name }
   └─ CommandLog: { created, started }

3. For each lecture:
   ├─ Check MySQL (external_id)
   ├─ Check Firestore (ta_lecture_id)
   ├─ Check media (video_url + audio_url)
   ├─ Match channel (speaker name)
   ├─ Match category (category name)
   │
   ├─ Generate Firestore document ID (20 chars)
   ├─ Convert duration (× 1000)
   ├─ Generate random views
   │
   ├─ WRITE MySQL
   │  └─ Lecture::create([external_id, title, speaker_*, urls, duration_SECONDS, ...])
   │
   ├─ WRITE Firestore all_videos
   │  └─ setDocument(all_videos, id, [videoTitle, videoduration_MS, ta_lecture_id, ...])
   │
   └─ UPDATE Firestore channels
      └─ updateDocument(channels, channelID, [recentUploadTime, recentvideoslist])

4. Log to CommandLog
   └─ statistics, videos_added[], videos_skipped[], errors[]
```

---

## 10. Cross-Database Field Reference

| Concept | MySQL | Firestore | Use |
|---------|-------|-----------|-----|
| Lecture Unique ID | external_id (unique) | ta_lecture_id (string) | Duplicate detection |
| Video Document ID | - | id (20-char) | Firestore primary key |
| Duration | video_duration (seconds) | videoduration (ms) | Video length |
| Upload Timestamp | created_at | uploadTime | When added to system |
| Video Media | video_url, audio_url | videoURL, audioURL | Content access |
| Speaker | speaker_name_* (3 fields) | speaker_name (1 field) | Identification |
| Channel Ref | - | channelID, channelName, channelImage | Relationship |
| Category | - | category | Classification |
| Source Marker | - | ta: true, ta_lecture_id | TorahAnytime origin |

