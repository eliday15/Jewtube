# Report API 422 Error - Quick Fix Summary

## Problem
Submitting a report returns 422 Unprocessable Entity error.

## Root Cause
**TWO issues** causing the 422 error:

1. **Wrong parameter names** in Flutter app:
   - Sending: `reportable_type`, `reportable_id`
   - Expected: `report_type`, `video_id`/`comment_id`/`channel_id`

2. **ID type mismatch**:
   - Sending: Firebase string IDs (e.g., "780074e8351c4edda65f")
   - Expected: MySQL integer IDs (would fail the `exists` validation)

## Fix #1: Parameter Names (CRITICAL - Fixes Immediate Error)

**File**: `lib/core/repositories/api_report_repository.dart` (lines 23-31)

**Change:**
```dart
// BEFORE
data: {
  'reportable_type': reportableType,  // ❌
  'reportable_id': reportableId,      // ❌
  'reason': reason,
},

// AFTER
data: {
  'report_type': reportableType,  // ✅
  if (reportableType == 'video') 'video_id': reportableId,
  if (reportableType == 'comment') 'comment_id': reportableId,
  if (reportableType == 'channel') 'channel_id': reportableId,
  'reason': reason,
},
```

## Fix #2: ID Type Handling (HIGH PRIORITY - Prevents Next Error)

**File**: `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`

### Update Validation (lines 16-23):
```php
// Change exists check from 'id' to 'firebase_id'
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|string|exists:platform_videos,firebase_id',  // ✅
    'comment_id' => 'required_if:report_type,comment|string|exists:platform_comments,firebase_id',  // ✅
    'channel_id' => 'required_if:report_type,channel|string|exists:platform_channels,firebase_id',  // ✅
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);
```

### Update Report Creation (lines 36-46):
```php
// Lookup MySQL IDs from Firebase IDs
$videoId = null;
$commentId = null;
$channelId = null;

if ($request->report_type === 'video' && $request->video_id) {
    $video = \App\Models\PlatformVideo::where('firebase_id', $request->video_id)->first();
    $videoId = $video?->id;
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
    'video_id' => $videoId,        // Use MySQL ID
    'comment_id' => $commentId,    // Use MySQL ID
    'channel_id' => $channelId,    // Use MySQL ID
    'report_type' => $request->report_type,
    'reason' => $request->reason,
    'description' => $request->description,
    'status' => PlatformReport::STATUS_PENDING,
]);
```

## Testing

### Test Request:
```bash
curl -X POST "https://your-domain.com/api/v1/reports" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_FIREBASE_ID_TOKEN" \
  -d '{
    "report_type": "video",
    "video_id": "780074e8351c4edda65f",
    "reason": "Sexual Content"
  }'
```

### Expected Success (201):
```json
{
  "success": true,
  "message": "Report submitted successfully. Our team will review it shortly.",
  "data": {
    "report_id": 123,
    "firebase_id": "550e8400-e29b-41d4-a716-446655440000",
    "status": "pending"
  }
}
```

## Valid Report Reasons
- Sexual Content
- Violent or repulsive content
- Misinformation
- Terrorism
- Infringes my rights
- Spam or misleading
- Promotes harmful or dangerous acts
- Harassment or bullying
- Hateful or abusive content
- Other

## Files Modified
1. ✅ `lib/core/repositories/api_report_repository.dart` - Fix parameter names
2. ✅ `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php` - Accept Firebase IDs

## Full Analysis
See `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/REPORT_API_422_ERROR_ANALYSIS.md`
