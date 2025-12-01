# Moderation Views Implementation Requirements

## Overview

Three Blade view files need to be created to fix the moderation system. Each view receives specific data from its controller and must support various user interactions.

---

## 1. Comment Moderation View

**File Path**: `/resources/views/web/comments/moderate.blade.php`

**Controller Method**: `CommentModerationController::index()`

### Data Passed to View
```php
[
    'comments' => $pagination,  // LengthAwarePaginator of comments
    'search' => $search         // Search query string (if any)
]
```

### Comment Object Structure
Each comment in the pagination has:
```php
$comment->id                  // Comment ID (Firestore)
$comment->comment            // Comment text
$comment->commentTime        // DateTime when posted
$comment->status             // 'underreview' (filtering condition)
$comment->userId             // User who posted
$comment->videoId            // Video this comment is on
$comment->rejectionReason    // Reason if rejected

// Added by controller logic:
$comment->userName           // Display name of commenter
$comment->userEmail          // Email of commenter
$comment->videoTitle         // Title of video commented on
```

### Required Features

1. **Search Functionality**
   - Search box at top to filter comments by text
   - Form with GET method to `/reviews/comments`
   - Submit button or auto-submit

2. **Pagination Controls**
   - Display current page and total count
   - Previous/Next buttons
   - Page numbers
   - 20 items per page (fixed)

3. **Comment Display**
   - Comment text content
   - Commenter name/email
   - Video title (link to video)
   - Timestamp of comment
   - Status badge (should all be "Under Review")

4. **Action Buttons (AJAX)**
   - **Approve Button**: POST to `/reviews/comments/{id}/approve`
     - Returns JSON: `{success: true/false, message: string}`
     - Reload page on success
   
   - **Reject Button**: POST to `/reviews/comments/{id}/reject`
     - Modal/form to input rejection reason
     - POST to `/reviews/comments/{id}/reject` with `reason` parameter
     - Returns JSON: `{success: true/false, message: string}`
     - Reload page on success
   
   - **Delete Button**: DELETE to `/reviews/comments/{id}`
     - Confirmation dialog
     - Returns JSON: `{success: true/false, message: string}`
     - Reload page on success

5. **Bulk Actions**
   - Checkbox for each comment
   - "Select All" checkbox in header
   - Bulk action bar with:
     - "Bulk Approve" button: POST to `/reviews/comments/bulk-approve`
       - Form data: `{ids: [...]}`
       - Returns JSON with success count
     - "Bulk Reject" button: POST to `/reviews/comments/bulk-reject`
       - Form data: `{ids: [...], reason: string}`
       - Returns JSON with success count
   - Only show bulk actions when items are selected

---

## 2. Channel Approval View

**File Path**: `/resources/views/web/channels/approval.blade.php`

**Controller Method**: `ChannelApprovalController::index()`

### Data Passed to View
```php
[
    'channels' => $pagination,  // LengthAwarePaginator of channels
    'search' => $search,        // Search query string (if any)
    'status' => $status         // Filter status: 'pending', 'approved', or 'rejected'
]
```

### Channel Object Structure
Each channel in the pagination has:
```php
$channel->id                    // Database ID
$channel->channel_name          // Channel name
$channel->description           // Channel description
$channel->status                // Status: pending, approved, rejected, suspended
$channel->created_at            // Creation timestamp
$channel->approved_at           // Approval timestamp (if approved)
$channel->rejection_reasons      // Array of rejection reasons

// Relationships:
$channel->owner                 // User who owns channel
$channel->videos                // Videos in channel

// Related data:
$channel->owner->email          // Owner email
$channel->owner->display_name   // Owner name
$channel->videos->count()       // Number of videos
```

### Required Features

1. **Filter/Tab System**
   - Tabs or dropdown to filter by status:
     - "Pending" (default)
     - "Approved"
     - "Rejected"
     - "Suspended"
   - Update URL with `?status=pending` etc.
   - Link to `/reviews/channels?status=pending`

2. **Search Functionality**
   - Search box to filter channels by name or description
   - Form with GET method
   - Preserves current status filter

3. **Pagination Controls**
   - Standard pagination with previous/next and page numbers
   - 20 items per page

4. **Channel Card Display**
   - Channel name (prominent)
   - Channel description
   - Owner name/email
   - Number of videos
   - Status badge (color-coded)
   - Creation date
   - Approval date (if approved)
   - Rejection reasons (if rejected - as list/modal)

5. **Action Buttons (AJAX)**

   For **Pending** channels:
   - **Approve Button**: POST to `/reviews/channels/{id}/approve`
     - Returns: `{success: true/false, message: string}`
     - Reload on success
   
   - **Reject Button**: POST to `/reviews/channels/{id}/reject`
     - Modal with multi-select rejection reasons:
       - Violates community guidelines
       - Inappropriate content
       - Spam
       - Other (text field)
     - Form data: `{reasons: [...]}`
     - POST to endpoint
     - Returns JSON
     - Reload on success

   For **Approved** channels:
   - **Suspend Button**: POST to `/reviews/channels/{id}/suspend`
     - Modal with suspension reasons
     - Form data: `{reasons: [...]}`
     - Returns JSON
     - Reload on success
   
   - **Delete Button**: DELETE to `/reviews/channels/{id}`
     - Confirmation dialog
     - Returns JSON
     - Reload on success

6. **Bulk Actions**
   - Checkbox for each channel
   - "Select All" checkbox
   - Bulk action toolbar with:
     - "Bulk Approve": POST to `/reviews/channels/bulk-approve`
       - Form data: `{ids: [...]}`
     - "Bulk Reject": POST to `/reviews/channels/bulk-reject`
       - Form data: `{ids: [...], reasons: [...]}`
   - Only show when items are selected

---

## 3. Video Approval View

**File Path**: `/resources/views/web/videos/approval.blade.php`

**Controller Method**: `VideoApprovalController::index()`

### Data Passed to View
```php
[
    'videos' => $pagination,    // LengthAwarePaginator of videos
    'search' => $search,        // Search query string (if any)
    'filter' => $filter         // Filter: 'pending', 'approved', or 'all'
]
```

### Video Object Structure
Each video in the pagination has:
```php
$video->id                      // Database ID
$video->video_title             // Video title
$video->description             // Video description
$video->is_approved             // Boolean: approved or not
$video->is_deleted              // Boolean: soft deleted or not
$video->upload_time             // Upload timestamp
$video->thumbnail_url           // Thumbnail image URL (optional)

// Relationships:
$video->channel                 // Channel video belongs to
$video->channel->owner          // Channel owner

// Related data:
$video->channel->channel_name   // Channel name
$video->channel->owner->email   // Owner email
```

### Required Features

1. **Filter/Tab System**
   - Tabs or dropdown:
     - "Pending" (is_approved = false, is_deleted = false)
     - "Approved" (is_approved = true)
     - "All" (all videos)
   - Update URL with `?filter=pending` etc.
   - Link to `/reviews/videos?filter=pending`

2. **Search Functionality**
   - Search by video title or description
   - GET form to filter
   - Preserves filter status

3. **Pagination Controls**
   - Standard pagination
   - 20 items per page

4. **Video Card Display**
   - Thumbnail image (if available)
   - Video title (prominent)
   - Video description (truncated)
   - Channel name
   - Channel owner email
   - Upload timestamp
   - Approval status badge (Approved/Pending)
   - Deletion status indicator (if soft deleted)

5. **Action Buttons (AJAX)**

   For **Pending** videos:
   - **Approve Button**: POST to `/reviews/videos/{id}/approve`
     - Returns: `{success: true/false, message: string}`
     - Reload on success
   
   - **Reject Button**: POST to `/reviews/videos/{id}/reject`
     - Simple confirmation
     - Returns JSON
     - Reload on success

   For **All** videos:
   - **Soft Delete Button**: DELETE to `/reviews/videos/{id}`
     - Soft delete (video still recoverable)
     - Confirmation dialog
     - Returns JSON
     - Reload on success
   
   - **Hard Delete Button**: POST to `/reviews/videos/{id}/force-destroy`
     - Permanent deletion
     - Strong confirmation (double confirm?)
     - Returns JSON
     - Reload on success
   
   For **Soft-Deleted** videos:
   - **Restore Button**: POST to `/reviews/videos/{id}/restore`
     - Undo soft delete
     - Returns JSON
     - Reload on success

6. **Bulk Actions**
   - Checkbox for each video
   - "Select All" checkbox
   - Bulk action toolbar with:
     - "Bulk Approve": POST to `/reviews/videos/bulk-approve`
       - Form data: `{ids: [...]}`
     - "Bulk Reject": POST to `/reviews/videos/bulk-reject`
       - Form data: `{ids: [...]}`
     - "Bulk Delete": POST to `/reviews/videos/bulk-delete`
       - Form data: `{ids: [...]}`
   - Only show when items are selected

---

## Common Implementation Patterns

### AJAX Error Handling
All AJAX endpoints should handle errors:
```javascript
// Response structure:
{
    success: true/false,
    message: "Success/error message",
    errors: {...} // For validation errors
}
```

Show error messages in toast notifications.

### Modal for Rejection Reasons

For channel and comment rejection, display modal with:
- List of predefined reasons (checkboxes)
- Optional custom reason text field
- Submit button

### Confirmation Dialogs

For destructive actions (delete, hard delete), use:
- Browser confirm() OR
- Bootstrap Modal with explicit confirmation

### Success/Error Notifications

Use the existing toast system from admin layout:
- Redirect to refresh page on success, OR
- Update UI optimistically and show toast

### Layout Extension

All views must:
```blade
@extends('layouts.admin')

@section('title', 'Comments Moderation')

@section('content')
    <!-- Your moderation UI here -->
@endsection
```

### CSS Styling

Use Bootstrap 5 classes from existing setup:
- `.container-fluid` for layout
- `.card` for content sections
- `.btn` classes for buttons
- `.badge` for status indicators
- `.table` for data tables (optional)

---

## File Structure to Create

```
/resources/views/web/
├── comments/
│   └── moderate.blade.php          [NEW]
├── channels/
│   └── approval.blade.php           [NEW]
└── videos/
    └── approval.blade.php            [NEW]
```

---

## Testing Checklist

After creating views, test:

- [ ] Comments moderation page loads without errors
- [ ] Channel approval page loads without errors
- [ ] Video approval page loads without errors
- [ ] Search filtering works on all three
- [ ] Status/filter tabs work correctly
- [ ] Pagination works (if data exists)
- [ ] Approve button works (AJAX)
- [ ] Reject button works (AJAX)
- [ ] Delete button works (AJAX)
- [ ] Bulk approve works
- [ ] Bulk reject works
- [ ] Bulk delete works (video only)
- [ ] Restore works (video only)
- [ ] Success/error messages display
- [ ] Navigation links point to correct pages
