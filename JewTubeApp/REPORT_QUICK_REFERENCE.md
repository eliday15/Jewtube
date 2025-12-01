# Report Functionality: Quick Reference

## Status Overview

| Component | Status | Location |
|-----------|--------|----------|
| Flutter Report Model | ✅ Complete | `lib/core/model/report.dart` |
| Flutter Report Dialog UI | ✅ Complete | `lib/widgets/alertdialogs/report_video_dialog.dart` |
| Flutter Report Submission | ✅ Complete | `lib/core/services/firestoreservice.dart:867` |
| Flutter Report Admin Dashboard | ✅ Complete | `lib/screens/report/report_list_screen.dart` |
| Web Panel Report System | ❌ Missing | N/A |
| REST API for Reports | ❌ Missing | N/A |

---

## Flutter App Report Locations

### User-Facing Report

**File:** `lib/screens/video_player_2/local_widgets/video_bottom_view.dart:308-324`

**Button Location:** Video player bottom controls  
**Action:** Opens report dialog

**Report Categories:**
1. Sexual Content
2. Violent or repulsive content
3. Misinformation
4. Promotes terrorism
5. Infringes my rights
6. Spam or misleading
7. Harmful or dangerous acts
8. Harassment or bullying
9. Hateful or abusive content
10. Other (custom text)

### Report Data Model

**File:** `lib/core/model/report.dart`

```
Report
├── id: String (auto-generated)
├── reportedBy: AppUser
│   ├── userId
│   ├── name
│   ├── email
│   └── avatar
├── video: Video
│   ├── id
│   ├── title
│   ├── channelID
│   └── (complete video object)
├── reason: String (category or custom)
├── status: ReportStatus (active | resolved)
├── reportedAt: DateTime
└── resolvedBy: String (optional, admin ID)
```

### Report Submission Service

**File:** `lib/core/services/firestoreservice.dart:867`

```dart
Future<bool> reportVideo(context, {
  required Video video,
  required String reason
})
```

**Process:**
1. Get current user from Provider
2. Create Report object with auto ID
3. Store in Firestore: `db.collection("report")`
4. Return boolean success/failure

### Admin Report Management

**File:** `lib/screens/report/report_list_screen.dart`

**Features:**
- List all reports with pagination
- Filter: Active | Resolved
- View reported video
- Actions: DELETE (video) | CLEAN (mark resolved)

**ViewModel:** `lib/core/viewmodels/report_view_model.dart`

**Repository:** `lib/core/services/report_repoistory.dart`

### Firestore Storage

**File:** `lib/utils/firebasepath.dart:27`

```dart
static final reportC = db.collection("report");
```

**Collection Name:** `report`  
**Storage:** Firebase Firestore  
**Auto-generated:** Document IDs

---

## Web Panel: What's Missing

### No Report System

- No Report model in `app/Models/`
- No database migration
- No API endpoints in `routes/api.php`
- No web routes for report management
- No report dashboard views

### Current Moderation (Not Report-based)

**Routes:** `routes/web.php:91-125`

```
/reviews/comments  - Comment approval workflow
/reviews/channels  - Channel approval workflow  
/reviews/videos    - Video approval workflow
```

**Difference:** These are for admin review of NEW submissions, NOT user complaints

---

## Critical Issues

### 1. Platform Asymmetry
- Flutter: Reports submitted to Firestore
- Web: No way to access reports
- **No synchronization**

### 2. No REST API
- Flutter uses Firestore client SDK directly
- Web panel cannot integrate reports
- No report analytics possible

### 3. Limited Scope
- Only video reports supported
- No comment/user/channel reports

### 4. Security Gaps
- No rate limiting on reports
- No duplicate detection
- Possibly not admin-only (verify permissions)

---

## Implementation Priorities

### High Priority
1. Create Report model in web panel
2. Create database migration for reports table
3. Add REST API endpoints for report submission
4. Add admin report dashboard

### Medium Priority
1. Extend to comment/channel/user reports
2. Add rate limiting
3. Add duplicate detection
4. Sync Firestore → MySQL

### Low Priority
1. Advanced analytics on reports
2. Automated content action (delete spam automatically)
3. Reporter reputation system

---

## Testing Quick Checklist

- [ ] Report submitted via Flutter appears in Firestore `report` collection
- [ ] All 10 categories selectable
- [ ] "Other" category shows custom text field
- [ ] Report includes current user info
- [ ] Report includes complete video object
- [ ] Admin can filter reports (active/resolved)
- [ ] Delete action removes video AND resolves report
- [ ] Mark resolved action keeps video
- [ ] Pagination works (10 per page)
- [ ] Error handling on submission failure
- [ ] Check if report screen requires admin permission

---

## File Paths

### Flutter Report Files
```
lib/core/model/report.dart
lib/widgets/alertdialogs/report_video_dialog.dart
lib/screens/report/report_list_screen.dart
lib/core/viewmodels/report_view_model.dart
lib/core/services/report_repoistory.dart
lib/core/services/firestoreservice.dart (line 867)
lib/utils/firebasepath.dart (line 27)
lib/screens/video_player_2/local_widgets/video_bottom_view.dart (line 308-324)
```

### Web Panel (Non-existent)
```
app/Models/Report.php (MISSING)
database/migrations/*_create_reports_table.php (MISSING)
app/Http/Controllers/Web/ReportController.php (MISSING)
routes/api.php (NO report endpoints)
```

---

## Key Data Flows

### Submission Flow
```
User in Video Player
  → Clicks "Report Video" Button
  → ReportVideoDialogBox Opens
  → Selects Category (or "Other" + custom text)
  → Clicks "Sent"
  → FirestoreService.reportVideo()
  → Report Created in Firestore
  → Success/Error Snackbar Shown
```

### Admin Review Flow
```
Admin Opens Report List Screen
  → Firestore Query: WHERE status = 'active'
  → Reports Paginated (10 per page)
  → Admin Selects "DELETE" or "CLEAN"
  → Report Status → 'resolved'
  → If DELETE: Video also deleted
  → resolvedBy field stores admin ID
```

---

## Integration Points Needed

### For Web Panel Report Support

1. **Report API Endpoint**
   ```
   POST /api/reports
   Body: { video_id, reason, category }
   Auth: Firebase Token
   ```

2. **Report List Endpoint**
   ```
   GET /api/reports?status=active&page=1
   Returns: Paginated reports with video details
   ```

3. **Admin Dashboard**
   ```
   Route: /reviews/reports
   Template: List with filters, action buttons
   ```

### For Flutter-Web Synchronization

- Reports submitted to MySQL via REST API
- Firestore sync via Cloud Function
- Single source of truth (choose one)
- Report analytics on web dashboard

---

## Localization

**Supported Languages:** English, Spanish

**Localization Keys:**
- `reported_videos` → "REPORTED VIDEOS" / "VIDEOS REPORTADOS"

**Files:**
- `lib/l10n/intl_en.arb`
- `lib/l10n/intl_es.arb`

**Note:** Only the report list screen title is localized  
**TODO:** Localize report category names and action buttons

---

## Summary

**Current State:**
- Flutter: Full report system in place
- Web: Missing completely
- **Mismatch:** Users report in app, admins have no way to view reports on web

**Action Required:**
1. Implement web panel report system
2. Create REST API for reports
3. Synchronize between Firestore and MySQL
4. Add admin dashboard for report management

---

**Last Updated:** 2025-11-07  
**For Details:** See REPORT_FUNCTIONALITY_ANALYSIS.md
