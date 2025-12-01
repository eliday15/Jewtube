# Comment Approval Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                    COMMENT APPROVAL WORKFLOW                         │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────┐
│   USER CREATES  │
│     COMMENT     │
│   (Web Platform)│
└────────┬────────┘
         │
         │ POST /comment
         │ CommentController::store()
         │
         ▼
┌─────────────────┐
│   FIRESTORE     │
│   COMMENTS      │
│   COLLECTION    │
│                 │
│ status:         │
│ "underreview"   │
└────────┬────────┘
         │
         │ (Not visible in mobile app)
         │
         ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    ADMIN MODERATION                                  │
│                                                                       │
│   ┌────────────────────────────┐     ┌──────────────────────────┐  │
│   │   CURRENT IMPLEMENTATION   │     │   FUTURE ENHANCEMENT     │  │
│   │   (Flutter Mobile App)     │     │   (Laravel Admin Panel)  │  │
│   │                            │     │                          │  │
│   │  review_comments_list_     │     │  CommentModeration       │  │
│   │  admin_screen.dart         │     │  Controller.php          │  │
│   │                            │     │  (NOT YET CREATED)       │  │
│   │  ✅ NOTIFICATION TRIGGER   │     │  🔮 NOTIFICATION TRIGGER │  │
│   │     GOES HERE              │     │     WOULD GO HERE        │  │
│   └────────────┬───────────────┘     └────────────┬─────────────┘  │
│                │                                   │                 │
└────────────────┼───────────────────────────────────┼─────────────────┘
                 │                                   │
                 │ Admin clicks "Approve"            │
                 │                                   │
                 ▼                                   ▼
        ┌─────────────────┐                ┌─────────────────┐
        │  UPDATE COMMENT │                │  UPDATE COMMENT │
        │  status =       │                │  status =       │
        │  "approved"     │                │  "approved"     │
        └────────┬────────┘                └────────┬────────┘
                 │                                   │
                 │ ✅ TRIGGER POINT                  │ ✅ TRIGGER POINT
                 │                                   │
                 ▼                                   ▼
        ┌─────────────────────────────────────────────────────┐
        │    CREATE NOTIFICATION IN FIRESTORE                 │
        │                                                      │
        │    Collection: "notifications"                      │
        │    Document: {                                      │
        │      id: UUID,                                      │
        │      userId: <comment.userId>,                      │
        │      type: "comment_approved",                      │
        │      message: "Your comment has been approved",     │
        │      commentId: <comment.id>,                       │
        │      videoId: <comment.videoId>,                    │
        │      read: false,                                   │
        │      createdAt: Timestamp                           │
        │    }                                                │
        └────────────────────┬────────────────────────────────┘
                             │
                             ▼
                    ┌─────────────────┐
                    │  USER RECEIVES  │
                    │  NOTIFICATION   │
                    │  IN MOBILE APP  │
                    └─────────────────┘


═══════════════════════════════════════════════════════════════════════
  KEY FINDINGS
═══════════════════════════════════════════════════════════════════════

✅ CURRENT APPROVAL LOCATION:
   Flutter Mobile App: lib/screens/channel_owner/review_comments_list_admin_screen.dart

❌ NO ADMIN PANEL MODERATION:
   Laravel admin panel has NO comment moderation interface currently

⚠️  NOTIFICATION TRIGGER PLACEMENT:
   Add IMMEDIATELY AFTER status update to "approved" in Flutter app

📋 IMPLEMENTATION PRIORITY:
   Phase 1 (Immediate): Flutter mobile app notification trigger
   Phase 2 (Future): Laravel admin panel moderation interface

═══════════════════════════════════════════════════════════════════════
```

## Code Snippet for Notification Trigger

**Location**: Flutter Mobile App Approval Method

```dart
Future<void> _approveComment(Comment comment) async {
  // 1. Update comment status
  await FirebaseFirestore.instance
    .collection('comments')
    .doc(comment.id)
    .update({'status': 'approved'});

  // 2. ✅ CREATE NOTIFICATION (ADD THIS)
  await _createCommentApprovedNotification(
    userId: comment.userId,
    commentId: comment.id,
    videoId: comment.videoId,
  );

  // 3. Show success message
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(content: Text('Comment approved and user notified'))
  );
}

Future<void> _createCommentApprovedNotification({
  required String userId,
  required String commentId,
  required String videoId,
}) async {
  final notificationId = Uuid().v4();

  await FirebaseFirestore.instance
    .collection('notifications')
    .doc(notificationId)
    .set({
      'id': notificationId,
      'userId': userId,
      'type': 'comment_approved',
      'message': 'Your comment has been approved',
      'commentId': commentId,
      'videoId': videoId,
      'read': false,
      'createdAt': FieldValue.serverTimestamp(),
    });
}
```

═══════════════════════════════════════════════════════════════════════
