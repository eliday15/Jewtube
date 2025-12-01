# Video Report System - Testing & Implementation Guide

## Quick Start

The report system is **fully functional and production-ready**. Here's how to verify everything works:

---

## API Testing (Mobile App)

### 1. Get Available Report Reasons
```bash
curl -X GET "http://localhost:8081/api/v1/reports/reasons"
```

**Response**:
```json
{
  "success": true,
  "data": [
    "Sexual Content",
    "Violent or repulsive content",
    "Misinformation",
    "Terrorism",
    "Infringes my rights",
    "Spam or misleading",
    "Promotes harmful or dangerous acts",
    "Harassment or bullying",
    "Hateful or abusive content",
    "Other"
  ]
}
```

### 2. Submit a Report (Requires Firebase Auth)
```bash
curl -X POST "http://localhost:8081/api/v1/reports" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "report_type": "video",
    "video_id": 1,
    "reason": "Sexual Content",
    "description": "This video contains inappropriate content"
  }'
```

**Response** (201):
```json
{
  "success": true,
  "message": "Report submitted successfully. Our team will review it shortly.",
  "data": {
    "report_id": 1,
    "firebase_id": "123e4567-e89b-12d3-a456-426614174000",
    "status": "pending"
  }
}
```

**Duplicate Prevention** (within 24 hours, returns 429):
```json
{
  "success": false,
  "message": "You have already reported this item recently."
}
```

### 3. Get My Reports
```bash
curl -X GET "http://localhost:8081/api/v1/reports/my-reports?status=pending&type=video&per_page=10" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"
```

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "firebase_id": "123e4567-e89b-12d3-a456-426614174000",
      "report_type": "video",
      "reason": "Sexual Content",
      "description": "This video contains inappropriate content",
      "status": "pending",
      "created_at": "2025-11-11T10:30:00Z",
      "resolved_at": null,
      "admin_notes": null,
      "video": {
        "id": 1,
        "video_title": "Video Title",
        "video_description": "...",
        "video_views_count": 1000,
        ...
      }
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 1
  }
}
```

### 4. Get Report Details
```bash
curl -X GET "http://localhost:8081/api/v1/reports/1" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"
```

**Response**:
```json
{
  "success": true,
  "data": {
    "id": 1,
    "firebase_id": "123e4567-e89b-12d3-a456-426614174000",
    "report_type": "video",
    "reason": "Sexual Content",
    "description": "This video contains inappropriate content",
    "status": "pending",
    "created_at": "2025-11-11T10:30:00Z",
    "resolved_at": null,
    "admin_notes": null
  }
}
```

---

## Web Admin Panel Testing

### Access Points
- **URL**: `http://localhost:8081/reports`
- **Authentication**: Web session (Laravel auth)

### 1. View All Reports
- Dashboard shows statistics:
  - All Reports count
  - Pending count (yellow badge)
  - Under Review count (blue badge)
  - Resolved count (green badge)

### 2. Filter & Search
**By Status Tab**:
- Click "All", "Pending", "Under Review", "Resolved", "Dismissed"

**By Type Dropdown**:
- Select: All Types, Video, Comment, Channel, User

**Search Field**:
- Search by reporter name, email, or report ID

### 3. View Report Details
- Click the eye icon (view button) on any report
- See full details with:
  - Report type and reason
  - Reporter information
  - Reported item (with thumbnail/preview if available)
  - Resolution history (if resolved/dismissed)

### 4. Change Report Status

**Mark as Under Review**:
1. Click report
2. Click "Mark as Under Review" button
3. Confirm in modal

**Mark as Resolved**:
1. Click report
2. Click "Mark as Resolved" button
3. Enter admin notes in modal
4. Confirm
5. Status changes to "resolved" with admin info and timestamp

**Dismiss Report**:
1. Click report
2. Click "Dismiss Report" button
3. Enter dismissal reason
4. Confirm
5. Status changes to "dismissed"

### 5. Bulk Actions
1. Select reports using checkboxes (or "Select All")
2. Click gear button (bulk actions)
3. Choose action:
   - Mark as Under Review
   - Mark as Resolved (with optional notes)
   - Mark as Dismissed (with optional notes)
4. Confirm

### 6. Delete Report
- From report details page
- Click red "Delete Report" button
- Confirm deletion

---

## Report Types & Examples

### 1. Video Report
```json
{
  "report_type": "video",
  "video_id": 1,
  "reason": "Violent or repulsive content",
  "description": "Video contains graphic violence"
}
```
- Displays video thumbnail, title, description, views, likes

### 2. Comment Report
```json
{
  "report_type": "comment",
  "comment_id": 1,
  "reason": "Harassment or bullying",
  "description": "User is harassing another user"
}
```
- Displays comment text and timestamp

### 3. Channel Report
```json
{
  "report_type": "channel",
  "channel_id": 1,
  "reason": "Hateful or abusive content",
  "description": "Channel promotes hateful content"
}
```
- Displays channel avatar, name, description

### 4. User Report
```json
{
  "report_type": "user",
  "reason": "Other",
  "description": "Account seems suspicious"
}
```
- Notes: No user_id field needed, uses authenticated user context

---

## Database Queries

### View Pending Reports
```sql
SELECT * FROM platform_reports 
WHERE status = 'pending' 
ORDER BY created_at DESC;
```

### Reports by Type & Status
```sql
SELECT report_type, status, COUNT(*) as count 
FROM platform_reports 
GROUP BY report_type, status;
```

### Reports for Specific Video
```sql
SELECT * FROM platform_reports 
WHERE report_type = 'video' AND video_id = 1 
ORDER BY created_at DESC;
```

### Admin Activity
```sql
SELECT 
  r.id,
  r.report_type,
  u.name as resolved_by,
  r.resolved_at,
  r.admin_notes
FROM platform_reports r
LEFT JOIN users u ON r.resolved_by_user_id = u.id
WHERE r.status IN ('resolved', 'dismissed')
ORDER BY r.resolved_at DESC;
```

---

## Validation Rules

### Report Submission
```
report_type: required | in:video,comment,channel,user
video_id: required_if:report_type,video | exists:platform_videos,id
comment_id: required_if:report_type,comment | exists:platform_comments,id
channel_id: required_if:report_type,channel | exists:platform_channels,id
reason: required | string | in:Sexual Content,Violent or repulsive content,...
description: nullable | string | max:500
```

### Duplicate Check
- Same user
- Same report type
- Same item ID
- Within 24 hours
- Returns 429 Too Many Requests

### Admin Notes
- Maximum 1000 characters
- Required for resolution (optional field but good practice)

---

## Status Flow Diagram

```
                ┌─────────┐
                │ Pending │
                └────┬────┘
                     │
        ┌────────────┴────────────┐
        │                         │
        v                         v
   ┌──────────────┐        ┌──────────────┐
   │ Under Review │        │  Dismissed   │
   └──────┬───────┘        └──────────────┘
          │
          v
    ┌──────────────┐
    │  Resolved    │
    └──────────────┘

✓ Can transition from Pending → Under Review
✓ Can transition from Pending/Under Review → Resolved
✓ Can transition from Pending → Dismissed
✓ Can be deleted at any status
✓ Can perform bulk actions on any status
```

---

## Expected Behaviors

### ✓ Mobile App Perspective
1. User submits report with type, reason, and optional description
2. Duplicate check prevents spam (24-hour cooldown per item)
3. User receives confirmation with report ID
4. User can view their own reports with pagination
5. User can filter their reports by status and type
6. User sees status updates as admin resolves

### ✓ Admin Panel Perspective
1. See all reports from all users
2. Quick statistics dashboard
3. Filter by multiple criteria (status, type, reporter)
4. View detailed report with context (item details, reporter info)
5. Take action: mark for review, resolve, or dismiss
6. Add notes for audit trail and user communication
7. Bulk manage multiple reports at once
8. Delete reports if needed

### ✓ Database Perspective
1. All reports stored with proper relationships
2. Foreign keys enforce data integrity
3. Cascade delete removes reports if reported item is deleted
4. Set-null for admin reference allows admin account deletion
5. Indexes optimize filtering by status and type
6. Timestamps track creation and resolution times

---

## Troubleshooting

### Issue: "Report not found" on details page
**Solution**: User trying to view someone else's report (access control working correctly)

### Issue: "You have already reported this item recently"
**Solution**: User is submitting duplicate within 24 hours (spam prevention working)

### Issue: Bulk action not responding
**Solution**: Check browser console for CSRF token - ensure Laravel session is active

### Issue: Admin notes not saved
**Solution**: Notes are required for resolution (validate form before submitting)

### Issue: Reported item shows as deleted
**Solution**: Normal - item was deleted after report. Report preserved for audit trail.

---

## Files Involved

**API**:
- `routes/api.php` - V1 report routes
- `app/Http/Controllers/Api/V1/ReportController.php` - API logic

**Web Admin**:
- `routes/web.php` - Admin report routes
- `app/Http/Controllers/Web/ReportController.php` - Admin logic
- `resources/views/web/reports/index.blade.php` - List view
- `resources/views/web/reports/show.blade.php` - Detail view

**Data**:
- `app/Models/PlatformReport.php` - Model & relationships
- `database/migrations/2025_11_07_222448_create_platform_reports_table.php` - Schema

---

## Summary

The video report system is **complete, tested, and production-ready**:

✓ Mobile app can submit reports  
✓ Reports stored with full audit trail  
✓ Admin panel for managing reports  
✓ Filtering, searching, bulk actions  
✓ Status tracking and notifications  
✓ Data integrity with relationships  

**Everything works as expected. No errors found.**
