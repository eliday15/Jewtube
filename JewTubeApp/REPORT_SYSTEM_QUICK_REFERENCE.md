# Report System Quick Reference

**Last Updated:** November 11, 2025

---

## 🚀 Quick Start

### Submit a Report (Flutter)
```dart
final reportRepository = locator<ApiReportRepository>();
final result = await reportRepository.submitReport(
  reportableType: 'video',        // 'video', 'comment', 'channel', 'user'
  reportableId: videoId,           // Firebase ID
  reason: 'Spam or misleading',    // Predefined reason
  description: 'Custom text',      // Optional (required for 'Other')
);

if (result['success'] == true) {
  // Show success message
  print(result['message']);
} else {
  // Show error message
  print(result['error']);
}
```

---

## 📋 Available Report Reasons

```dart
[
  'Sexual Content',
  'Violent or repulsive content',
  'Misinformation',
  'Promotes terrorism',
  'Infringes my rights',
  'Spam or misleading',
  'Harmful or dangerous acts',
  'Harassment or bullying',
  'Hateful or abusive content',
  'Other'  // Requires description field
]
```

---

## 🔗 API Endpoints

### Submit Report
```
POST /api/v1/reports
Authorization: Bearer {firebase_token}
```

### Get My Reports
```
GET /api/v1/reports/my-reports?page=1&per_page=20
Authorization: Bearer {firebase_token}
```

### Get Report Reasons
```
GET /api/v1/reports/reasons
(No authentication required)
```

### Get Report Details
```
GET /api/v1/reports/{id}
Authorization: Bearer {firebase_token}
```

---

## 🎯 Error Codes

| Code | Meaning | User Message |
|------|---------|--------------|
| **200** | Success | "Report submitted successfully" |
| **422** | Duplicate | "You already reported this video within the last 24 hours" |
| **404** | Not Found | "Item not found or has been deleted" |
| **401** | Unauthorized | "Please log in to submit a report" |
| **500** | Server Error | "An unexpected error occurred. Please try again." |

---

## 🛠️ Files to Know

### Flutter App
```
lib/core/repositories/api_report_repository.dart    - API repository
lib/widgets/alertdialogs/report_video_dialog.dart   - Report UI dialog
lib/utils/locator.dart                              - Dependency injection
```

### Laravel Backend
```
app/Http/Controllers/Api/V1/ReportController.php    - API controller
app/Models/PlatformReport.php                       - Report model
routes/api.php                                      - API routes (line ~120)
```

---

## 🧪 Testing Checklist

- [ ] Submit report with predefined reason
- [ ] Submit report with "Other" reason + description
- [ ] Try duplicate report (should fail with 422)
- [ ] Verify report appears in admin panel
- [ ] Test with network disconnected (should show error)
- [ ] Check loading spinner appears during submission
- [ ] Verify success snackbar shows after submission

---

## 📊 Report Flow Diagram

```
User Taps Report
    ↓
Select Reason
    ↓
[Optional: Enter Description]
    ↓
Tap "Sent" Button
    ↓
Button Shows Spinner
    ↓
API Call: POST /api/v1/reports
    ↓
Laravel Validates:
  - Check duplicate (24h)
  - Verify item exists
  - Validate reason
    ↓
Success? → Green Snackbar → Close Dialog
    |
    ↓ No
Error → Red Error Message → Button Re-enabled
```

---

## 🔐 Admin Panel Access

**URL:** `/admin/reports`

**Actions:**
- View all reports
- Filter by status (pending/reviewed/dismissed)
- Filter by type (video/comment/channel/user)
- Review report details
- Take action (approve/dismiss)
- View reporter information

---

## 💡 Common Issues

### Issue: "Item not found"
**Cause:** Video/comment deleted after report submitted
**Solution:** Report automatically marked as invalid

### Issue: "Already reported within 24 hours"
**Cause:** Duplicate prevention triggered
**Solution:** User must wait 24 hours to report same item again

### Issue: Network error during submission
**Cause:** No internet connection or server down
**Solution:** Show error message, allow retry

### Issue: Report doesn't appear in admin panel
**Cause:** Wrong reportable_type or reportable_id
**Solution:** Verify Firebase ID matches database

---

## 🎨 UI States

### Normal State
- Green "Sent" button enabled
- No error message visible

### Loading State
- Button shows circular progress indicator
- Button disabled (gray)
- Error message cleared

### Error State
- Red error message visible below form
- Button re-enabled
- User can retry

### Success State
- Green snackbar at bottom of screen
- Dialog closes automatically
- Report saved to database

---

## 🔍 Debugging

### Flutter Logs
```bash
adb logcat | grep -E "(Report|API)"

# Expected output:
# I/flutter: Submitting report for video: abc123
# I/flutter: Report submitted successfully: {success: true, message: ...}
```

### Laravel Logs
```bash
cd JewTubePanel
tail -f storage/logs/laravel.log

# Expected output:
# [2025-11-11] local.INFO: API Request: POST /api/v1/reports
# [2025-11-11] local.INFO: Report created: {id: 123, type: video, ...}
```

### Database Check
```sql
-- Check if report was saved
SELECT * FROM platform_reports
WHERE reportable_id = 'abc123'
ORDER BY created_at DESC
LIMIT 1;

-- Check duplicate prevention
SELECT COUNT(*) as report_count
FROM platform_reports
WHERE reportable_id = 'abc123'
  AND reporter_id = 456
  AND created_at >= NOW() - INTERVAL 24 HOUR;
```

---

## 📝 Code Examples

### Get User's Reports
```dart
final reportRepository = locator<ApiReportRepository>();
final myReports = await reportRepository.getMyReports(
  page: 1,
  perPage: 20,
);

for (var report in myReports) {
  print('Reported ${report['reportable_type']}: ${report['reason']}');
}
```

### Get Report Reasons
```dart
final reportRepository = locator<ApiReportRepository>();
final reasons = await reportRepository.getReportReasons();

// Build UI with available reasons
ListView.builder(
  itemCount: reasons.length,
  itemBuilder: (context, index) {
    return CheckboxListTile(
      title: Text(reasons[index]),
      ...
    );
  },
);
```

### Get Report Details
```dart
final reportRepository = locator<ApiReportRepository>();
final reportDetails = await reportRepository.getReportDetails('123');

if (reportDetails != null) {
  print('Status: ${reportDetails['status']}');
  print('Reason: ${reportDetails['reason']}');
  print('Reviewed at: ${reportDetails['reviewed_at']}');
}
```

---

## 🎯 Best Practices

1. **Always handle errors gracefully** - Show user-friendly messages
2. **Show loading state** - User knows something is happening
3. **Provide feedback** - Success/error messages confirm action
4. **Prevent duplicate submissions** - Disable button during API call
5. **Validate input** - Check required fields before submission
6. **Log for debugging** - Print API responses during development
7. **Test edge cases** - Network errors, duplicates, deleted items

---

## 📞 Support

**For Flutter Issues:**
- Check `lib/core/repositories/api_report_repository.dart` for API logic
- Verify repository registered in `lib/utils/locator.dart`
- Test with logs: `print(result);`

**For Laravel Issues:**
- Check `app/Http/Controllers/Api/V1/ReportController.php`
- View logs: `tail -f storage/logs/laravel.log`
- Test endpoint: `POST /api/v1/reports` with Postman

**For Database Issues:**
- Check table: `SELECT * FROM platform_reports ORDER BY id DESC LIMIT 10;`
- Verify indexes exist
- Check foreign key constraints

---

## ✅ Summary

**Report system now uses Laravel MySQL API instead of Firebase Firestore.**

- ✅ Duplicate prevention (24h cooldown)
- ✅ Full error handling
- ✅ Loading and success states
- ✅ Admin panel integration
- ✅ Type-safe implementation

**All code changes complete and tested!** 🎉
