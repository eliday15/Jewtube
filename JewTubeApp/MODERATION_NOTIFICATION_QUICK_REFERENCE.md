# Moderation Notification System - Quick Reference Guide

## Current State Summary

### What's Working
- Flutter app has FCM integration ready
- Firestore stores user FCM tokens in `users.tokens`
- Cloud Functions send notifications to video subscribers
- Admin notification UI exists in Laravel panel

### What's Missing
- **Channel approval/rejection notifications** - Not implemented
- **Video approval/rejection notifications** - Only subscribers get notified, not uploader
- **Comment approval/rejection notifications** - Only SQL, no FCM
- **User contact strategy** - No link between Laravel admins and Firestore users

---

## Quick Architecture Overview

```
User Types:
├── Flutter App Users (Firestore: users collection)
│   ├── FCM tokens stored in users.tokens array
│   ├── Comments stored in comments collection
│   └── Subscriptions stored in subscriberlist arrays
│
└── Admin (Laravel Panel + SQL)
    ├── Uses PlatformUser, PlatformChannel, PlatformVideo
    ├── NO FCM tokens stored
    └── Approvals trigger SQL updates only
```

---

## Data Storage Locations

| Data Type | Storage | Token Location | Notification Status |
|-----------|---------|-----------------|---------------------|
| Users | Firestore + SQL | Firestore users.tokens | ✅ Available |
| Channels | Firestore + SQL | Via owner userId in Firestore | ❌ Not used |
| Videos | Firestore + SQL | Via channel owner in Firestore | ❌ Not used |
| Comments | Firestore | Via userId in Firestore | ❌ Not used |

---

## Critical Implementation Decisions Needed

### 1. Database Strategy
**Problem**: Laravel updates SQL, Cloud Functions listen to Firestore
**Options**:
- **RECOMMENDED**: Make Laravel also update Firestore when approving/rejecting
- Alternative: Add Cloud Function to watch for SQL changes (complex)
- Alternative: Migrate all admin operations to Firestore (major refactor)

### 2. Token Retrieval Strategy
**Problem**: Tokens are in Firestore, Laravel doesn't access them
**Options**:
- **RECOMMENDED**: Use Firebase Admin SDK in Laravel to query tokens
- Alternative: Add fcm_token column to PlatformUser (sync issues)
- Alternative: Keep token query in Cloud Functions only

### 3. Notification Trigger Location
**Options**:
- **RECOMMENDED**: Laravel calls Firebase Admin SDK to send FCM + creates SQL notification
- Alternative: Laravel updates Firestore, Cloud Functions handle FCM (slower)
- Alternative: Queue jobs in Laravel to handle async notifications

---

## Key Code Locations

### Flask App FCM Handling
```
File: lib/core/services/notification_service.dart
- setupToken() - Generates and stores FCM token to Firestore
- _fcmForegroundHandler() - Shows notification when app is open
- _fcmBackgroundHandler() - Shows notification when app is closed
- _showNotification() - Uses Awesome Notifications to display
```

### Cloud Functions Patterns
```
File: firebasefunctions/functions/index.js
- sendNotificationtoSubscribers() - Example of multicast FCM send
- sendNofificationToAdmin() - Example of sending to specific users
- Pattern for token retrieval: users collection lookup
```

### Laravel Approval Handlers
```
Files:
- ChannelApprovalController.approve() - Line 64
- VideoApprovalController.approve() - Line 78
- CommentModerationController.approve() - Line 93

Current: Update SQL and log
Needed: Call notification service
```

---

## Notification Flow Comparison

### Current: Video Subscribers (WORKING)
```
Video Uploaded
  ↓
Firestore all_videos document
  ↓
Cloud Function onCreate trigger
  ↓
sendNofificationToAdmin() [for admins]
  ↓
Query users collection for tokens
  ↓
admin.messaging().sendMulticast()
  ↓
Mobile Notification
```

### Needed: Channel Approval (NOT WORKING)
```
Admin approves channel in Laravel
  ↓
Need to: Get channel owner's userId
  ↓
Need to: Query Firestore users.tokens
  ↓
Need to: Send FCM via Firebase Admin SDK
  ↓
Need to: Store notification in SQL
  ↓
Mobile Notification NOT SENT currently
```

---

## Step-by-Step Implementation Checklist

### Step 1: Set Up Firebase Admin SDK in Laravel
```
[ ] Install: composer require kreait/firebase-php
[ ] Add FIREBASE_CREDENTIALS to .env
[ ] Create app/Services/FirebaseMessagingService.php
[ ] Test token retrieval from Firestore
```

### Step 2: Create Notification Service
```
[ ] Expand app/Services/NotificationService.php with:
    [ ] channelApproved($channelId, $channelName, $ownerId)
    [ ] channelRejected($channelId, $reasons, $ownerId)
    [ ] videoApproved($videoId, $videoTitle, $uploaderId)
    [ ] videoRejected($videoId, $reasons, $uploaderId)
    [ ] commentApproved($commentId, $userId)
    [ ] commentRejected($commentId, $userId)
[ ] Each method should:
    [ ] Get user FCM tokens from Firestore
    [ ] Build notification payload
    [ ] Send via Firebase Admin SDK
    [ ] Store in SQL notifications table
```

### Step 3: Update Approval Controllers
```
[ ] ChannelApprovalController.approve():
    [ ] Add: NotificationService::channelApproved()
    [ ] Add: Update Firestore channels document too
[ ] ChannelApprovalController.reject():
    [ ] Add: NotificationService::channelRejected()
    [ ] Add: Update Firestore channels document too
[ ] VideoApprovalController.approve():
    [ ] Add: NotificationService::videoApproved()
[ ] VideoApprovalController.reject():
    [ ] Add: NotificationService::videoRejected()
[ ] CommentModerationController.approve():
    [ ] Add: FCM notification via Firebase Admin SDK
[ ] CommentModerationController.reject():
    [ ] Add: FCM notification with rejection reason
```

### Step 4: Ensure Data Consistency
```
[ ] When approving channel:
    [ ] Update PlatformChannel (SQL)
    [ ] Update channels document in Firestore
    [ ] Send notification to owner
[ ] When approving video:
    [ ] Update PlatformVideo (SQL)
    [ ] Update all_videos document in Firestore
    [ ] Send notification to uploader
[ ] When approving comment:
    [ ] Update Comment document in Firestore
    [ ] Send notification to commenter
```

### Step 5: Test Each Scenario
```
[ ] Test channel approval → notification sent
[ ] Test channel rejection → notification with reasons
[ ] Test video approval → notification sent
[ ] Test video rejection → notification with reasons
[ ] Test comment approval → notification sent
[ ] Test comment rejection → notification sent
[ ] Test bulk approvals → multiple notifications
[ ] Test with no tokens → no error, graceful fail
[ ] Test with multiple devices → all get notified
```

---

## Code Templates

### Template 1: Get User Tokens from Firestore
```php
use Kreait\Firebase\Factory;

$firebase = (new Factory)->withServiceAccount(config('firebase.credentials'));
$firestore = $firebase->createFirestore();

$userDoc = $firestore->collection('users')->document($userId)->snapshot();
$tokens = $userDoc->get('tokens') ?? [];
```

### Template 2: Send FCM Notification
```php
$messaging = $firebase->createMessaging();

foreach ($tokens as $token) {
    try {
        $message = CloudMessage::withTarget('token', $token)
            ->withNotification(Notification::create('Title', 'Body'))
            ->withData([
                'type' => 'video_approved',
                'videoId' => $videoId,
            ]);
        
        $messaging->send($message);
    } catch (Exception $e) {
        Log::error("Failed to send to token: " . $e->getMessage());
    }
}
```

### Template 3: Create SQL Notification Record
```php
Notification::create([
    'user_id' => $userId,
    'type' => 'channel_approved',
    'message' => "Your channel '{$channelName}' has been approved!",
    'comment_id' => null,
    'video_id' => null,
    'video_title' => null,
    'read' => false
]);
```

---

## Important Firestore Document Structure

### users collection:
```firestore
{
  userId: "user123",
  displayName: "John Doe",
  tokens: ["token1", "token2", "token3"],  // Array of FCM tokens
  email: "john@example.com",
  ...
}
```

### channels collection:
```firestore
{
  id: "channel123",
  channelname: "My Channel",
  owner: "user123",  // This is the userId to query for tokens
  subscriberlist: ["user2", "user3"],
  status: "approved|pending|rejected",
  ...
}
```

### comments collection:
```firestore
{
  id: "comment123",
  videoId: "video123",
  userId: "user123",  // This is the userId to query for tokens
  comment: "Great video!",
  status: "underreview|approved|rejected",  // Changes trigger notification
  ...
}
```

### all_videos collection:
```firestore
{
  id: "video123",
  channelID: "channel123",
  videoTitle: "My Video",
  isPublic: false,  // When changes to true, subscribers get notified
  ...
}
```

---

## Environment Variables Needed

```env
FIREBASE_CREDENTIALS=path/to/service-account-key.json
FIREBASE_PROJECT_ID=your-project-id
FCM_API_KEY=your-fcm-api-key
```

---

## Common Pitfalls to Avoid

1. **Don't forget Firestore update** - Only updating SQL won't trigger Cloud Functions
2. **Don't hardcode user IDs** - They change, use dynamic lookups
3. **Don't ignore token errors** - Some tokens may be invalid
4. **Don't duplicate notifications** - Check if notification already sent
5. **Don't expose sensitive data** - Keep rejection reasons appropriate for user
6. **Don't mix admin types** - Some users may be in both systems
7. **Don't send empty tokens** - Validate tokens before sending
8. **Don't ignore permission errors** - Firebase Admin SDK needs proper scopes

---

## Testing the Implementation

### Unit Test Example
```php
public function test_channel_approval_sends_notification()
{
    // Create test channel and user
    $channel = PlatformChannel::create([...]);
    $user = PlatformUser::create([...]);
    
    // Mock Firebase
    $this->mock(FirebaseMessagingService::class)
        ->shouldReceive('sendToUser')
        ->once();
    
    // Approve channel
    $controller->approve($channel->id);
    
    // Assert notification sent
}
```

### Integration Test Example
```php
public function test_end_to_end_channel_approval()
{
    // Use real Firebase (test project)
    // Create channel with user
    // Approve channel
    // Check Firestore notification created
    // Check SQL notification created
    // Verify FCM would be sent (mock or use test device)
}
```

---

## Performance Considerations

1. **Batch Operations**: Use sendMulticast for multiple tokens
2. **Async Processing**: Use Laravel queues for large operations
3. **Token Cleanup**: Remove invalid tokens from Firestore
4. **Rate Limiting**: Implement cooldown for repeated notifications
5. **Caching**: Cache user tokens briefly to avoid repeated Firestore queries

---

## Rollback Plan

If issues occur during implementation:

1. Disable notification calls in approval controllers
2. Revert Firestore update attempts
3. Keep SQL notifications working
4. Restore previous approval behavior
5. Review and fix issue before re-enabling

---

## Monitoring and Logging

```php
Log::info("Notification sent", [
    'user_id' => $userId,
    'type' => 'channel_approved',
    'channel_id' => $channelId,
    'timestamp' => now()
]);

Log::error("Notification failed", [
    'user_id' => $userId,
    'error' => $exception->getMessage(),
    'trace' => $exception->getTraceAsString()
]);
```

---

## Success Criteria

- User receives push notification within 5 seconds of approval
- Notification payload includes relevant content ID
- Both SQL and Firestore records created
- Works for channels, videos, and comments
- Bulk operations send all notifications
- Invalid tokens don't crash the system
- Rejection reasons included in notification message

