# Report 422 Error - Quick Fix Guide

## 🎯 TL;DR

**Problem:** Flutter sends wrong field names + Firebase IDs, Laravel expects different field names + MySQL IDs

**Solution:** Change field names in Flutter + Update Laravel to accept Firebase IDs

---

## Fix #1: Flutter Repository (3 lines)

**File:** `jewtubefiestore-abdullah_work/lib/core/repositories/api_report_repository.dart`

**Line 23-30:**

❌ **BEFORE:**
```dart
data: {
  'reportable_type': reportableType,
  'reportable_id': reportableId,
  'reason': reason,
  if (description != null && description.isNotEmpty) 'description': description,
},
```

✅ **AFTER:**
```dart
data: {
  'report_type': reportableType,
  '${reportableType}_firebase_id': reportableId,
  'reason': reason,
  if (description != null && description.isNotEmpty) 'description': description,
},
```

---

## Fix #2: Laravel Controller (~30 lines)

**File:** `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`

### Change 1: Update Validation (Lines 21-28)

❌ **BEFORE:**
```php
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|exists:platform_videos,id',
    'comment_id' => 'required_if:report_type,comment|exists:platform_comments,id',
    'channel_id' => 'required_if:report_type,channel|exists:platform_channels,id',
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);
```

✅ **AFTER:**
```php
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_firebase_id' => 'required_if:report_type,video|exists:platform_videos,firebase_id',
    'comment_firebase_id' => 'required_if:report_type,comment|exists:platform_comments,firebase_id',
    'channel_firebase_id' => 'required_if:report_type,channel|exists:platform_channels,firebase_id',
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);

// Lookup MySQL IDs from Firebase IDs
$videoId = $request->video_firebase_id
    ? \App\Models\PlatformVideo::where('firebase_id', $request->video_firebase_id)->value('id')
    : null;
$commentId = $request->comment_firebase_id
    ? \App\Models\PlatformComment::where('firebase_id', $request->comment_firebase_id)->value('id')
    : null;
$channelId = $request->channel_firebase_id
    ? \App\Models\PlatformChannel::where('firebase_id', $request->channel_firebase_id)->value('id')
    : null;
```

### Change 2: Update Duplicate Check (Lines 31-37)

❌ **BEFORE:**
```php
$existingReport = PlatformReport::where('reported_by_user_id', Auth::id())
    ->where('report_type', $request->report_type)
    ->where('video_id', $request->video_id)
    ->where('comment_id', $request->comment_id)
    ->where('channel_id', $request->channel_id)
    ->where('created_at', '>=', now()->subHours(24))
    ->first();
```

✅ **AFTER:**
```php
$existingReport = PlatformReport::where('reported_by_user_id', Auth::id())
    ->where('report_type', $request->report_type)
    ->where('video_id', $videoId)
    ->where('comment_id', $commentId)
    ->where('channel_id', $channelId)
    ->where('created_at', '>=', now()->subHours(24))
    ->first();
```

### Change 3: Update Report Creation (Lines 47-57)

❌ **BEFORE:**
```php
$report = PlatformReport::create([
    'firebase_id' => Str::uuid()->toString(),
    'reported_by_user_id' => Auth::id(),
    'video_id' => $request->video_id,
    'comment_id' => $request->comment_id,
    'channel_id' => $request->channel_id,
    'report_type' => $request->report_type,
    'reason' => $request->reason,
    'description' => $request->description,
    'status' => PlatformReport::STATUS_PENDING,
]);
```

✅ **AFTER:**
```php
$report = PlatformReport::create([
    'firebase_id' => Str::uuid()->toString(),
    'reported_by_user_id' => Auth::id(),
    'video_id' => $videoId,
    'comment_id' => $commentId,
    'channel_id' => $channelId,
    'report_type' => $request->report_type,
    'reason' => $request->reason,
    'description' => $request->description,
    'status' => PlatformReport::STATUS_PENDING,
]);
```

---

## Testing

### Test 1: New Report (Should Succeed)
1. Open video
2. Click report button
3. Select reason: "Spam or misleading"
4. Click submit

**Expected:**
- ✅ Green SnackBar: "Report submitted successfully. Our team will review it shortly."
- ✅ Dialog closes

### Test 2: Duplicate Report (Should Fail with Message)
1. Report the same video again
2. Click submit

**Expected:**
- ❌ Red error in dialog: "You have already reported this item recently."
- 📱 Dialog stays open

---

## Quick Test Commands

### Flutter
```bash
cd jewtubefiestore-abdullah_work
flutter run
```

### Laravel
```bash
cd JewTubePanel
php artisan serve --port=8081
```

---

## Files Modified

1. ✅ `jewtubefiestore-abdullah_work/lib/core/repositories/api_report_repository.dart` (Line 25-26)
2. ✅ `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php` (Lines 21-57)

**Total:** 2 files, ~33 lines changed

**Time:** 10-15 minutes implementation + 5 minutes testing = **20 minutes total**
