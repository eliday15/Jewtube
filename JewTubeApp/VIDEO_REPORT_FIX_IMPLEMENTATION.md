# Video Report Submission - Implementation Fix Guide

## Quick Start: Migrate Flutter Reports to Laravel API

### Problem
Flutter app sends reports to Firebase Firestore, but admin panel expects them in MySQL via Laravel API. They're not synced.

### Solution
Update Flutter to use the Laravel API endpoint `/api/v1/reports` instead of Firestore.

---

## Step 1: Create Report Repository in Flutter

**New File**: `/lib/core/repositories/api_report_repository.dart`

```dart
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:dio/dio.dart';

abstract class IReportRepository {
  Future<bool> submitVideoReport({
    required String videoId,
    required String reason,
    String? description,
  });
}

class ApiReportRepository implements IReportRepository {
  final ApiService _apiService;

  ApiReportRepository(this._apiService);

  @override
  Future<bool> submitVideoReport({
    required String videoId,
    required String reason,
    String? description,
  }) async {
    try {
      final response = await _apiService.dio.post(
        '/reports',
        data: {
          'report_type': 'video',
          'video_id': videoId,
          'reason': reason,
          'description': description,
        },
      );

      return response.statusCode == 201;
    } on DioException catch (e) {
      if (e.response?.statusCode == 429) {
        // Duplicate report within 24 hours
        throw 'You have already reported this video recently. Please try again later.';
      }
      rethrow;
    }
  }
}
```

---

## Step 2: Update Report Dialog

**File**: `/lib/widgets/alertdialogs/report_video_dialog.dart`

**Replace the current submit code** (around line 110-124):

```dart
onPressed: () async {
  if (formKey.currentState!.validate()) {
    late String reportReason;

    if (selectedItem == 'Other') {
      reportReason = textEditingController.text.trim();
    } else {
      reportReason = selectedItem;
    }

    // NEW: Use API instead of Firestore
    try {
      final reportRepository = ApiReportRepository(ApiService());
      final success = await reportRepository.submitVideoReport(
        videoId: widget.video.id!,
        reason: reportReason,
        description: selectedItem == 'Other' 
            ? reportReason 
            : null,
      );

      if (success) {
        Methods.showSnackbar(context, 
            message: 'Report submitted successfully. Thank you!');
        Navigator.pop(context);
      } else {
        Methods.showSnackbar(context, 
            message: 'Failed to submit report. Please try again.');
      }
    } catch (e) {
      Methods.showSnackbar(context, 
          message: e.toString());
      debugPrint('Report submission error: $e');
    }
  }
},
```

**Add imports at top of file**:
```dart
import 'package:jewtubefirestore/core/repositories/api_report_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
```

---

## Step 3: Remove Old Firestore Report Method (Optional - for cleanup)

**File**: `/lib/core/services/firestoreservice.dart`

The old `reportVideo()` method (lines 867-890) can be kept for backward compatibility but is no longer used.

---

## Step 4: Update Dependency Injection (if using GetIt)

**File**: `/lib/utils/locator.dart`

Add report repository:
```dart
// Report repository
getIt.registerSingleton<IReportRepository>(
  ApiReportRepository(getIt<ApiService>()),
);
```

Then update dialog to use injected instance:
```dart
final reportRepository = getIt<IReportRepository>();
```

---

## Step 5: Test the Implementation

### Test Case 1: Valid Report Submission
```
1. Open video player
2. Tap "Report Video" button
3. Select "Sexual Content"
4. Tap "Sent"
5. ✓ Should show: "Report submitted successfully. Thank you!"
6. ✓ Report should appear in MySQL platform_reports table
7. ✓ Admin can see in /admin/reports
```

### Test Case 2: Duplicate Report Prevention
```
1. Submit report for video
2. Try to submit same report again
3. ✓ Should show: "You have already reported this video recently..."
```

### Test Case 3: Custom Reason
```
1. Select "Other"
2. Enter custom reason: "Video contains false information"
3. Tap "Sent"
4. ✓ Description should be saved in database
```

### Test Case 4: Network Error
```
1. Turn off internet
2. Try to submit report
3. ✓ Should show appropriate error message
4. ✓ No crash
```

---

## Step 6: Verify Laravel API Configuration

**File**: `/lib/core/services/api_service.dart`

Verify the base URL is correct (should be your Laravel server):
```dart
static const String baseUrl = 'https://mercadoprotest.bluemango.com.mx/api/v1';
```

Verify Firebase token is added to all requests (it is - in interceptors).

---

## Step 7: Database Verification

After first report submission, verify in MySQL:

```sql
SELECT * FROM platform_reports 
WHERE video_id IS NOT NULL 
ORDER BY created_at DESC;
```

Expected columns:
- `id`: Auto-increment ID
- `firebase_id`: UUID (generated by Laravel)
- `reported_by_user_id`: ID of reporting user
- `video_id`: ID of reported video
- `report_type`: "video"
- `reason`: Selected reason
- `description`: Custom reason (if "Other" selected)
- `status`: "pending"
- `created_at`: Timestamp

---

## Step 8: Admin Panel Access

Admin users can now:

1. **View reports** at: `/admin/reports`
2. **Filter by status**: pending, under_review, resolved, dismissed
3. **Mark as resolved**: `/api/reports/{report}/resolved`
4. **Dismiss false reports**: `/api/reports/{report}/dismissed`
5. **View resolution history**: Admin notes and resolved_by user

---

## Migration: Sync Old Firestore Reports

**Create Laravel command**: `/app/Console/Commands/SyncFirestoreReports.php`

```php
<?php

namespace App\Console\Commands;

use App\Models\PlatformReport;
use App\Models\PlatformVideo;
use Google\Cloud\Firestore\FirestoreClient;
use Illuminate\Console\Command;

class SyncFirestoreReports extends Command
{
    protected $signature = 'reports:sync-firestore';
    protected $description = 'Sync existing Firestore reports to MySQL';

    public function handle()
    {
        $this->line('Starting Firestore report sync...');

        try {
            $firestore = new FirestoreClient();
            $reports = $firestore->collection('report')->documents();

            $count = 0;
            foreach ($reports as $doc) {
                $data = $doc->data();
                
                // Skip if already synced
                if (PlatformReport::where('firebase_id', $doc->id())->exists()) {
                    continue;
                }

                // Extract video ID from nested video object
                $videoId = $data['video']['id'] ?? null;
                $video = $videoId 
                    ? PlatformVideo::find($videoId) 
                    : null;

                if (!$video) {
                    $this->line("Skipping report {$doc->id()}: video not found");
                    continue;
                }

                // Create MySQL report
                PlatformReport::create([
                    'firebase_id' => $doc->id(),
                    'reported_by_user_id' => $data['reportedBy']['userId'] ?? null,
                    'video_id' => $video->id,
                    'report_type' => 'video',
                    'reason' => $data['reason'] ?? 'Other',
                    'status' => $data['status'] === 'resolved' 
                        ? 'resolved' 
                        : 'pending',
                    'created_at' => isset($data['reportedAt']) 
                        ? $data['reportedAt']->toDateTime() 
                        : now(),
                ]);

                $count++;
            }

            $this->info("Successfully synced $count reports from Firestore to MySQL");
        } catch (\Exception $e) {
            $this->error("Sync failed: {$e->getMessage()}");
        }
    }
}
```

**Run migration**:
```bash
php artisan reports:sync-firestore
```

---

## Rollback Plan

If API integration fails:

1. **Revert report dialog** to use `FirestoreService().reportVideo()`
2. **Keep both systems temporarily** (Firestore for flutter, MySQL for admin)
3. **Add API fallback** in repository:
   ```dart
   try {
     // Try API first
     return await apiRepository.submitVideoReport(...);
   } catch (e) {
     // Fallback to Firestore
     return await firestoreService.reportVideo(...);
   }
   ```

---

## Success Criteria

After implementation:
- [ ] Users can submit reports via Flutter app
- [ ] Reports appear in MySQL `platform_reports` table
- [ ] Reports visible in Laravel admin panel
- [ ] Duplicate prevention works (429 status code)
- [ ] Error messages display correctly
- [ ] No Firestore writes for new reports
- [ ] All 10 report reasons validated by Laravel
- [ ] Custom reasons saved in `description` field

---

## References

- **Flutter API File**: `/lib/core/services/api_service.dart`
- **Laravel Controller**: `/app/Http/Controllers/Api/V1/ReportController.php`
- **Report Model**: `/app/Models/PlatformReport.php`
- **API Routes**: `/routes/api.php` (lines 261-278)
- **Database Schema**: `/database/migrations/2025_11_07_222448_create_platform_reports_table.php`

---

## Support

If issues arise:
1. Check Laravel logs: `php artisan pail`
2. Check Flutter logs: `flutter logs`
3. Verify Firebase token in API requests
4. Confirm video_id exists in platform_videos table
5. Check database indexes on platform_reports table
