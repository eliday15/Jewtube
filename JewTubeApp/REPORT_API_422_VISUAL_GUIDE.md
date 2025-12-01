# Report API 422 Error - Visual Debugging Guide

## The Problem in One Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                    FLUTTER APP (Client)                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  api_report_repository.dart sends:                              │
│                                                                 │
│  {                                                              │
│    "reportable_type": "video",     ❌ WRONG NAME                │
│    "reportable_id": "780074e8351c4edda65f",  ❌ WRONG NAME      │
│    "reason": "Sexual Content"      ✅ CORRECT                   │
│  }                                                              │
│                                                                 │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       │ POST /api/v1/reports
                       │ Authorization: Bearer [token]
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│                   LARAVEL API (Server)                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ReportController.php expects:                                  │
│                                                                 │
│  {                                                              │
│    "report_type": "video",         ⚠️  MISSING → 422 ERROR     │
│    "video_id": "123",              ⚠️  MISSING → 422 ERROR     │
│    "reason": "Sexual Content"      ✅ RECEIVED                  │
│  }                                                              │
│                                                                 │
│  Validation Rules:                                              │
│  - report_type: required ❌ NOT PROVIDED                        │
│  - video_id: required_if:report_type,video ❌ NOT PROVIDED      │
│  - reason: required|in:[list] ✅ PASSES                         │
│                                                                 │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       │ Returns:
                       ▼
                   422 UNPROCESSABLE ENTITY

                   {
                     "message": "The report type field is required.",
                     "errors": {
                       "report_type": ["The report type field is required."],
                       "video_id": ["The video id field is required..."]
                     }
                   }
```

---

## The Solution Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                    FLUTTER APP (Client)                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ✅ FIXED api_report_repository.dart:                           │
│                                                                 │
│  {                                                              │
│    "report_type": "video",         ✅ CORRECT NAME              │
│    "video_id": "780074e8351c4edda65f",  ✅ CORRECT NAME         │
│    "reason": "Sexual Content"      ✅ CORRECT                   │
│  }                                                              │
│                                                                 │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       │ POST /api/v1/reports
                       │ Authorization: Bearer [token]
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│                   LARAVEL API (Server)                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ✅ FIXED ReportController.php:                                 │
│                                                                 │
│  Step 1: Validation                                             │
│  - report_type: "video" ✅ PASSES                               │
│  - video_id: "780074e8351c4edda65f" ✅ EXISTS in DB             │
│  - reason: "Sexual Content" ✅ VALID REASON                     │
│                                                                 │
│  Step 2: Lookup MySQL ID from Firebase ID                       │
│  - Query: platform_videos.firebase_id = "780074e8351c4edda65f" │
│  - Found: platform_videos.id = 123 (MySQL auto-increment ID)   │
│                                                                 │
│  Step 3: Create Report                                          │
│  - video_id: 123 (MySQL ID for foreign key)                    │
│  - reported_by_user_id: [authenticated user ID]                │
│  - report_type: "video"                                         │
│  - reason: "Sexual Content"                                     │
│  - status: "pending"                                            │
│                                                                 │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       │ Returns:
                       ▼
                   201 CREATED ✅

                   {
                     "success": true,
                     "message": "Report submitted successfully...",
                     "data": {
                       "report_id": 123,
                       "firebase_id": "uuid-here",
                       "status": "pending"
                     }
                   }
```

---

## The Two-Part Problem

### Problem 1: Parameter Name Mismatch

```
FLUTTER SENDS          LARAVEL EXPECTS
───────────────        ───────────────
reportable_type   ❌    report_type
reportable_id     ❌    video_id / comment_id / channel_id
reason            ✅    reason
description       ✅    description
```

**Impact**: Laravel receives empty `report_type` and `video_id` fields, triggering validation failures.

---

### Problem 2: ID Type Mismatch

```
FLUTTER HAS                      LARAVEL DATABASE NEEDS
───────────────                  ──────────────────────
Firebase ID (string)             MySQL ID (integer)
"780074e8351c4edda65f"      →    123 (auto-increment)

┌────────────────────────┐
│   platform_videos      │
├────────────────────────┤
│ id (int)        │ 123  │  ← Foreign key expects this
│ firebase_id     │ "78…"│  ← Flutter only has this
│ title           │ "…"  │
│ ...             │      │
└────────────────────────┘
```

**Impact**: Even with correct parameter names, the validation would fail on `exists:platform_videos,id` because the Firebase ID string doesn't match any integer `id` in the database.

---

## The Fix in Code

### Fix 1: Flutter Parameter Names

**File**: `lib/core/repositories/api_report_repository.dart`

```dart
// ❌ BEFORE (Lines 23-31)
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'reportable_type': reportableType,  // ❌ Wrong key
    'reportable_id': reportableId,      // ❌ Wrong key
    'reason': reason,
    if (description != null && description.isNotEmpty)
      'description': description,
  },
);

// ✅ AFTER
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'report_type': reportableType,  // ✅ Correct key
    // Dynamic ID field based on type
    if (reportableType == 'video') 'video_id': reportableId,
    if (reportableType == 'comment') 'comment_id': reportableId,
    if (reportableType == 'channel') 'channel_id': reportableId,
    'reason': reason,
    if (description != null && description.isNotEmpty)
      'description': description,
  },
);
```

---

### Fix 2: Laravel ID Handling

**File**: `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`

```php
// ❌ BEFORE (Lines 16-23) - Expects MySQL integer IDs
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|exists:platform_videos,id',  // ❌
    'comment_id' => 'required_if:report_type,comment|exists:platform_comments,id',  // ❌
    'channel_id' => 'required_if:report_type,channel|exists:platform_channels,id',  // ❌
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);

// ✅ AFTER - Accepts Firebase string IDs
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|string|exists:platform_videos,firebase_id',  // ✅
    'comment_id' => 'required_if:report_type,comment|string|exists:platform_comments,firebase_id',  // ✅
    'channel_id' => 'required_if:report_type,channel|string|exists:platform_channels,firebase_id',  // ✅
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);
```

```php
// ❌ BEFORE (Lines 36-46) - Uses Firebase IDs directly (won't work with foreign keys)
$report = PlatformReport::create([
    'firebase_id' => Str::uuid()->toString(),
    'reported_by_user_id' => Auth::id(),
    'video_id' => $request->video_id,        // ❌ String won't work in integer column
    'comment_id' => $request->comment_id,    // ❌ String won't work in integer column
    'channel_id' => $request->channel_id,    // ❌ String won't work in integer column
    'report_type' => $request->report_type,
    'reason' => $request->reason,
    'description' => $request->description,
    'status' => PlatformReport::STATUS_PENDING,
]);

// ✅ AFTER - Converts Firebase IDs to MySQL IDs
// Lookup MySQL IDs from Firebase IDs
$videoId = null;
$commentId = null;
$channelId = null;

if ($request->report_type === 'video' && $request->video_id) {
    $video = \App\Models\PlatformVideo::where('firebase_id', $request->video_id)->first();
    $videoId = $video?->id;  // Gets the integer MySQL ID
}

if ($request->report_type === 'comment' && $request->comment_id) {
    $comment = \App\Models\PlatformComment::where('firebase_id', $request->comment_id)->first();
    $commentId = $comment?->id;
}

if ($request->report_type === 'channel' && $request->channel_id) {
    $channel = \App\Models\PlatformChannel::where('firebase_id', $request->channel_id)->first();
    $channelId = $channel?->id;
}

$report = PlatformReport::create([
    'firebase_id' => Str::uuid()->toString(),
    'reported_by_user_id' => Auth::id(),
    'video_id' => $videoId,        // ✅ Integer MySQL ID for foreign key
    'comment_id' => $commentId,    // ✅ Integer MySQL ID for foreign key
    'channel_id' => $channelId,    // ✅ Integer MySQL ID for foreign key
    'report_type' => $request->report_type,
    'reason' => $request->reason,
    'description' => $request->description,
    'status' => PlatformReport::STATUS_PENDING,
]);
```

---

## Testing the Fix

### Before Fix:
```bash
curl -X POST "https://api.example.com/api/v1/reports" \
  -H "Authorization: Bearer [token]" \
  -H "Content-Type: application/json" \
  -d '{
    "reportable_type": "video",
    "reportable_id": "780074e8351c4edda65f",
    "reason": "Sexual Content"
  }'

# Response: 422 Unprocessable Entity
# {
#   "message": "The report type field is required.",
#   "errors": {
#     "report_type": ["The report type field is required."],
#     "video_id": ["The video id field is required when report type is video."]
#   }
# }
```

### After Fix:
```bash
curl -X POST "https://api.example.com/api/v1/reports" \
  -H "Authorization: Bearer [token]" \
  -H "Content-Type: application/json" \
  -d '{
    "report_type": "video",
    "video_id": "780074e8351c4edda65f",
    "reason": "Sexual Content"
  }'

# Response: 201 Created ✅
# {
#   "success": true,
#   "message": "Report submitted successfully. Our team will review it shortly.",
#   "data": {
#     "report_id": 123,
#     "firebase_id": "550e8400-e29b-41d4-a716-446655440000",
#     "status": "pending"
#   }
# }
```

---

## Priority Checklist

- [ ] **CRITICAL**: Fix Flutter parameter names (`reportable_type` → `report_type`)
- [ ] **HIGH**: Update Laravel validation to accept Firebase IDs (`exists:...,firebase_id`)
- [ ] **HIGH**: Add Firebase ID → MySQL ID conversion in Laravel controller
- [ ] **MEDIUM**: Test report submission with all types (video, comment, channel)
- [ ] **LOW**: Add better error handling in Flutter to show specific validation errors

---

## Related Files

1. **Flutter**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/repositories/api_report_repository.dart`
2. **Laravel**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`
3. **Migration**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/JewTubePanel/database/migrations/2025_11_07_222448_create_platform_reports_table.php`
4. **Model**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/JewTubePanel/app/Models/PlatformReport.php`

---

## Full Documentation

See complete analysis at: `REPORT_API_422_ERROR_ANALYSIS.md`
See quick fix summary at: `REPORT_API_422_FIX_SUMMARY.md`
