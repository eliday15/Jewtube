# Quick Test Guide - Report 422 Fix

**Date:** November 11, 2025

---

## ⚡ Quick Test

### 1. Deploy Laravel Changes

```bash
cd JewTubePanel

# Verify no syntax errors
php artisan about

# Optional: Clear cache
php artisan config:clear
php artisan route:clear
```

### 2. Test from Mobile App

1. Open JewTube Flutter app
2. Navigate to any video
3. Tap "Report" button
4. Select "Sexual Content" (or any reason)
5. Tap "Submit"

**Expected:** Green snackbar "Report submitted successfully..."

### 3. Verify in Admin Panel

1. Login to Laravel admin at `/admin/reports`
2. Check for new report
3. Should see:
   - Reporter: Your user
   - Type: "video"
   - Reason: "Sexual Content"
   - Status: "pending"

---

## 🧪 Test Cases

### ✅ Test 1: New Report
**Action:** Submit report for first time
**Expected:** 201 success, green snackbar

### ✅ Test 2: Duplicate Report
**Action:** Submit same report again
**Expected:** 422 error, red message "You have already reported this item recently."

### ✅ Test 3: Deleted Video
**Action:** Report a deleted video
**Expected:** 404 error, red message "Video not found or has been deleted."

---

## 📱 Monitor Logs

### Flutter Logs
```bash
adb logcat | grep -E "(Report|ERROR|SUCCESS)"
```

**Expected Output:**
```
I/flutter: Submitting report for video: 780074e8351c4edda65f
I/flutter: ✅ SUCCESS[201] => https://mercadoprotest.bluemango.com.mx/api/v1/reports
I/flutter: Report submitted successfully
```

### Laravel Logs
```bash
cd JewTubePanel
tail -f storage/logs/laravel.log
```

**Expected Output:**
```
[2025-11-11] local.INFO: Report submitted: {"video_id":5067,"reason":"Sexual Content"}
```

---

## 🔧 Troubleshooting

### Still getting 422?
- Clear Laravel config: `php artisan config:clear`
- Clear Laravel route: `php artisan route:clear`
- Restart PHP-FPM (if using)

### Getting 404?
- Video might be deleted
- Check: `SELECT * FROM platform_videos WHERE firebase_id = '780074e8351c4edda65f'`

### No snackbar in app?
- Check Flutter logs for error details
- Verify `ApiReportRepository` is handling response correctly

---

## ✅ Success Criteria

- [ ] Mobile app submits report without errors
- [ ] Green snackbar appears with success message
- [ ] Report appears in admin panel `/admin/reports`
- [ ] Duplicate report shows error message
- [ ] No 422 validation errors in logs

---

## 🎯 Quick Summary

**What was fixed:**
- Laravel now accepts `reportable_type` + `reportable_id` (Flutter format)
- Automatically converts Firebase UUID to MySQL ID
- Returns proper success/error messages

**What to test:**
1. Submit new report → Should succeed
2. Submit duplicate → Should fail with friendly message
3. Check admin panel → Report should appear

**Estimated test time:** 5 minutes

---

**The fix is ready for testing!** 🚀
