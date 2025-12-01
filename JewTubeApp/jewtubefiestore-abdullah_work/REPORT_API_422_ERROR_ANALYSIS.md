# Report API 422 Validation Error Analysis

## Problem Statement

A 422 Unprocessable Entity error is being returned when submitting a report with the following request data:

```json
{
  "reportable_type": "video",
  "reportable_id": "780074e8351c4edda65f",
  "reason": "Sexual Content"
}
```

---

## API Endpoint Details

**Endpoint**: `POST /api/v1/reports`
**Controller**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`
**Method**: `store()`
**Authentication**: Required via `AuthenticateFirebaseToken` middleware
**Route Group**: `api.v1.reports.store`

---

## Validation Rules Analysis

### Expected Request Parameters (from ReportController.php)

The controller expects the following parameters:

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

### Actual Request Parameters Sent

```json
{
  "reportable_type": "video",      // ❌ WRONG KEY - should be "report_type"
  "reportable_id": "780074e8351c4edda65f",  // ❌ WRONG KEY - should be "video_id"
  "reason": "Sexual Content"       // ✅ CORRECT
}
```

---

## Root Cause: Parameter Name Mismatch

### The Issues:

1. **`reportable_type` → `report_type`**
   - Sent: `reportable_type`
   - Expected: `report_type`
   - This will fail the `required` validation rule

2. **`reportable_id` → `video_id`**
   - Sent: `reportable_id`
   - Expected: `video_id` (since report_type is 'video')
   - This will fail the `required_if:report_type,video` validation rule

3. **`reason` field**
   - Sent: `"Sexual Content"` ✅ CORRECT
   - This matches exactly with `PlatformReport::REASON_SEXUAL_CONTENT`

---

## Valid Reasons List

The following reasons are accepted (from PlatformReport model):

```php
const REASON_SEXUAL_CONTENT = 'Sexual Content';
const REASON_VIOLENCE = 'Violent or repulsive content';
const REASON_MISINFORMATION = 'Misinformation';
const REASON_TERRORISM = 'Terrorism';
const REASON_RIGHTS_INFRINGEMENT = 'Infringes my rights';
const REASON_SPAM = 'Spam or misleading';
const REASON_HARMFUL_ACTS = 'Promotes harmful or dangerous acts';
const REASON_HARASSMENT = 'Harassment or bullying';
const REASON_HATEFUL_CONTENT = 'Hateful or abusive content';
const REASON_OTHER = 'Other';
```

---

## Database Schema (platform_reports table)

```php
Schema::create('platform_reports', function (Blueprint $table) {
    $table->id();
    $table->string('firebase_id')->unique()->nullable();
    $table->foreignId('reported_by_user_id')->constrained('platform_users')->onDelete('cascade');

    // Reported item (one of these will be filled)
    $table->foreignId('video_id')->nullable()->constrained('platform_videos')->onDelete('cascade');
    $table->foreignId('comment_id')->nullable()->constrained('platform_comments')->onDelete('cascade');
    $table->foreignId('channel_id')->nullable()->constrained('platform_channels')->onDelete('cascade');

    $table->enum('report_type', ['video', 'comment', 'channel', 'user'])->index();
    $table->string('reason');
    $table->text('description')->nullable();

    $table->enum('status', ['pending', 'under_review', 'resolved', 'dismissed'])->default('pending')->index();

    // Admin resolution
    $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->onDelete('set null');
    $table->timestamp('resolved_at')->nullable();
    $table->text('admin_notes')->nullable();

    $table->timestamps();

    // Indexes
    $table->index(['status', 'created_at']);
    $table->index(['report_type', 'status']);
});
```

### Database Constraints:
- `video_id` has a foreign key constraint to `platform_videos.id`
- `comment_id` has a foreign key constraint to `platform_comments.id`
- `channel_id` has a foreign key constraint to `platform_channels.id`
- `reported_by_user_id` has a foreign key constraint to `platform_users.id`

---

## Laravel 422 Validation Error Response Format

When validation fails, Laravel returns a 422 response with this structure:

```json
{
  "message": "The report type field is required.",
  "errors": {
    "report_type": [
      "The report type field is required."
    ],
    "video_id": [
      "The video id field is required when report type is video."
    ]
  }
}
```

---

## Duplicate Report Check

The controller also checks for duplicate reports within 24 hours:

```php
$existingReport = PlatformReport::where('reported_by_user_id', Auth::id())
    ->where('report_type', $request->report_type)
    ->where('video_id', $request->video_id)
    ->where('comment_id', $request->comment_id)
    ->where('channel_id', $request->channel_id)
    ->where('created_at', '>=', now()->subHours(24))
    ->first();

if ($existingReport) {
    return response()->json([
        'success' => false,
        'message' => 'You have already reported this item recently.',
    ], 429); // Note: returns 429, not 422
}
```

**Note**: This returns a 429 status code, not 422, so it's not the cause of the current error.

---

## Corrected Request Format

### For Video Reports:

```json
{
  "report_type": "video",
  "video_id": "780074e8351c4edda65f",
  "reason": "Sexual Content",
  "description": "Optional description here"
}
```

### For Comment Reports:

```json
{
  "report_type": "comment",
  "comment_id": "comment_firebase_id_here",
  "reason": "Harassment or bullying",
  "description": "Optional description here"
}
```

### For Channel Reports:

```json
{
  "report_type": "channel",
  "channel_id": "channel_firebase_id_here",
  "reason": "Spam or misleading",
  "description": "Optional description here"
}
```

---

## Specific Validation Rules Failing

Based on the request sent:

1. **Missing `report_type` field** → Fails: `'report_type' => 'required|in:video,comment,channel,user'`
   - Error: "The report type field is required."

2. **Missing `video_id` field** → Fails: `'video_id' => 'required_if:report_type,video|exists:platform_videos,id'`
   - Error: "The video id field is required when report type is video."
   - **Note**: This rule would check if `video_id` exists in the database IF `report_type` was provided

3. **Extra fields ignored**:
   - `reportable_type` and `reportable_id` are simply ignored by Laravel validation
   - They don't cause errors, but they're not used either

---

## Secondary Validation Concern: Foreign Key Existence

IF the correct field names were used, the validation would also check:

```php
'video_id' => 'exists:platform_videos,id'
```

This means the `video_id` value `"780074e8351c4edda65f"` must exist as an `id` in the `platform_videos` table.

**Potential Issue**: The `platform_videos` table has an integer `id` column (auto-increment), but the value being sent appears to be a Firebase ID (string). This would fail the `exists` validation.

### Likely Video ID Structure:

```
platform_videos table:
- id (integer, auto-increment) ← This is what the API expects
- firebase_id (string) ← This is probably what you're sending
```

---

## Solution Summary

### Root Cause Confirmed:

The Flutter app is using **wrong parameter names** in the API request:
- Uses: `reportable_type` and `reportable_id`
- Needs: `report_type` and `video_id`/`comment_id`/`channel_id`

**File Location**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/repositories/api_report_repository.dart` (lines 26-27)

### Immediate Fix Required:

**Change this** (lines 23-30 in `api_report_repository.dart`):
```dart
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'reportable_type': reportableType,  // ❌ WRONG
    'reportable_id': reportableId,      // ❌ WRONG
    'reason': reason,
    if (description != null && description.isNotEmpty) 'description': description,
  },
);
```

**To this**:
```dart
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'report_type': reportableType,  // ✅ CORRECT
    // Dynamically set the correct ID field based on type
    if (reportableType == 'video') 'video_id': reportableId,
    if (reportableType == 'comment') 'comment_id': reportableId,
    if (reportableType == 'channel') 'channel_id': reportableId,
    if (reportableType == 'user') 'user_id': reportableId,
    'reason': reason,
    if (description != null && description.isNotEmpty) 'description': description,
  },
);
```

### Critical Issue: Firebase ID vs MySQL ID

**Problem**: The Flutter `Video` model currently only stores Firebase IDs (`id` field is Firebase string), but the Laravel API expects MySQL integer IDs.

**Current Video Model Structure** (from `lib/core/model/video.dart`):
```dart
class Video {
  String? id;  // This is Firebase ID (e.g., "780074e8351c4edda65f")
  // ... other fields
}
```

**What the API Needs**:
- MySQL `platform_videos.id` (integer, auto-increment)
- NOT Firebase `platform_videos.firebase_id` (string)

### Complete Fix Strategy:

#### Option 1: Update Video Model (RECOMMENDED)

Add a MySQL ID field to the Video model:

```dart
class Video {
  String? firebaseId;  // Rename existing id to firebaseId
  int? mysqlId;        // Add MySQL integer ID for API calls
  String channelID;
  String channelName;
  // ... rest of fields
}
```

Then update all API responses to include both IDs.

#### Option 2: API Endpoint Modification (Alternative)

Modify the Laravel API to accept Firebase IDs instead of MySQL IDs by updating the validation rules in `ReportController.php`:

```php
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|exists:platform_videos,firebase_id',  // Changed from 'id' to 'firebase_id'
    'comment_id' => 'required_if:report_type,comment|exists:platform_comments,firebase_id',
    'channel_id' => 'required_if:report_type,channel|exists:platform_channels,firebase_id',
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);
```

And update the report creation logic to lookup by Firebase ID first:

```php
// Get video by Firebase ID if report type is video
$videoId = null;
if ($request->report_type === 'video') {
    $video = PlatformVideo::where('firebase_id', $request->video_id)->first();
    if ($video) {
        $videoId = $video->id;  // Use MySQL ID for foreign key
    }
}

$report = PlatformReport::create([
    'firebase_id' => Str::uuid()->toString(),
    'reported_by_user_id' => Auth::id(),
    'video_id' => $videoId,
    // ... rest of fields
]);
```

### Additional Considerations:

1. **Authentication**:
   - Ensure the Firebase ID token is being sent in the request headers
   - The `AuthenticateFirebaseToken` middleware must successfully authenticate the user
   - Headers must include: `Authorization: Bearer YOUR_FIREBASE_ID_TOKEN`

2. **Check video ID retrieval in Flutter**:
   - Verify which ID is being passed to the report function
   - The current implementation passes Firebase IDs (strings)
   - The API expects MySQL IDs (integers)

3. **Error Handling**:
   - The current error handling in `api_report_repository.dart` (line 40) mentions duplicate report
   - But 422 errors also occur for validation failures (missing/wrong fields)

---

## Expected Success Response (201 Created)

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

---

## Files Involved

1. **Controller**: `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`
2. **Model**: `JewTubePanel/app/Models/PlatformReport.php`
3. **Migration**: `JewTubePanel/database/migrations/2025_11_07_222448_create_platform_reports_table.php`
4. **Routes**: `JewTubePanel/routes/api.php` (line ~266-278)

---

## Testing the Fix

### Using curl:

```bash
curl -X POST "https://your-domain.com/api/v1/reports" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_FIREBASE_ID_TOKEN" \
  -d '{
    "report_type": "video",
    "video_id": "123",
    "reason": "Sexual Content",
    "description": "Optional description"
  }'
```

### Using Postman:

1. Set method to POST
2. URL: `https://your-domain.com/api/v1/reports`
3. Headers:
   - `Content-Type: application/json`
   - `Authorization: Bearer YOUR_FIREBASE_ID_TOKEN`
4. Body (raw JSON):
```json
{
  "report_type": "video",
  "video_id": 123,
  "reason": "Sexual Content",
  "description": "Test report"
}
```

---

## Quick Fix Guide (Step-by-Step)

### Step 1: Fix Parameter Names (IMMEDIATE - Fixes 422 Error)

Edit `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/repositories/api_report_repository.dart`:

**Lines 23-31, replace:**
```dart
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'reportable_type': reportableType,
    'reportable_id': reportableId,
    'reason': reason,
    if (description != null && description.isNotEmpty) 'description': description,
  },
);
```

**With:**
```dart
final response = await _apiService.dio.post(
  '/reports',
  data: {
    'report_type': reportableType,
    if (reportableType == 'video') 'video_id': reportableId,
    if (reportableType == 'comment') 'comment_id': reportableId,
    if (reportableType == 'channel') 'channel_id': reportableId,
    if (reportableType == 'user') 'user_id': reportableId,
    'reason': reason,
    if (description != null && description.isNotEmpty) 'description': description,
  },
);
```

**Result**: This will fix the 422 validation error caused by wrong parameter names.

---

### Step 2: Fix Firebase ID vs MySQL ID (REQUIRED - Prevents 422 on exists check)

Choose **ONE** of these options:

#### Option A: Modify Laravel API to Accept Firebase IDs (EASIEST)

Edit `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php`:

**Replace lines 16-23:**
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

**With:**
```php
$request->validate([
    'report_type' => 'required|in:video,comment,channel,user',
    'video_id' => 'required_if:report_type,video|string|exists:platform_videos,firebase_id',
    'comment_id' => 'required_if:report_type,comment|string|exists:platform_comments,firebase_id',
    'channel_id' => 'required_if:report_type,channel|string|exists:platform_channels,firebase_id',
    'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
    'description' => 'nullable|string|max:500',
]);
```

**Then replace lines 36-46 (report creation):**
```php
// Create report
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

**With:**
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

// Create report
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

#### Option B: Update Flutter to Use MySQL IDs (MORE WORK)

This requires updating the Video, Comment, and Channel models to include MySQL IDs, which would be a larger refactor. **Option A is recommended** unless you plan to fully migrate away from Firebase IDs.

---

### Step 3: Test the Fix

**Using curl:**
```bash
curl -X POST "https://your-domain.com/api/v1/reports" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_FIREBASE_ID_TOKEN" \
  -d '{
    "report_type": "video",
    "video_id": "780074e8351c4edda65f",
    "reason": "Sexual Content",
    "description": "Test report"
  }'
```

**Expected Success Response (201):**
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

---

## Summary of Changes Needed

| File | Lines | Change | Priority |
|------|-------|--------|----------|
| `lib/core/repositories/api_report_repository.dart` | 23-31 | Fix parameter names | **CRITICAL** |
| `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php` | 16-23 | Accept Firebase IDs in validation | **HIGH** |
| `JewTubePanel/app/Http/Controllers/Api/V1/ReportController.php` | 36-46 | Convert Firebase IDs to MySQL IDs | **HIGH** |

---

## Next Steps

1. ✅ Apply Step 1 fix (parameter names) - **This fixes the immediate 422 error**
2. ✅ Apply Step 2 fix (ID handling) - **This prevents future 422 errors on ID validation**
3. Test the report submission feature
4. Update error handling in Flutter to display specific validation errors
5. Consider adding unit tests for the report API endpoint
