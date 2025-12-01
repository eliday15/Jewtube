# Moderation Notification System - Implementation Roadmap

## Visual System Architecture

### Current State (Incomplete)

```
┌─────────────────────────────────────────────────────────────────┐
│                      FLUTTER MOBILE APP                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  NotificationService (notification_service.dart)                │
│  ├─ FCM Token Setup ✅                                          │
│  ├─ Token Storage in Firestore ✅                               │
│  ├─ Foreground Handling ✅                                      │
│  └─ Background Handling ✅                                      │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
                            ↓
                    Firestore Database
                            ↓
        users.tokens ✅ (Array of FCM tokens)
        
                            ↓
                  
┌─────────────────────────────────────────────────────────────────┐
│              CLOUD FUNCTIONS (Node.js/JS)                       │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Video Upload Flow ✅                                           │
│  ├─ Listens to: all_videos onCreate                            │
│  ├─ Sends to: Admin FCM tokens                                 │
│  └─ Function: sendNofificationToAdmin()                        │
│                                                                 │
│  Video Approval Flow ⚠️ (Partial)                               │
│  ├─ Listens to: all_videos onUpdate (isPublic)                 │
│  ├─ Sends to: Subscriber FCM tokens                            │
│  └─ Function: sendNotificationtoSubscribers()                  │
│                                                                 │
│  Channel Approval Flow ❌ (MISSING)                             │
│  Channel Status Change ❌ (MISSING)                             │
│  Comment Approval Flow ❌ (MISSING)                             │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
                            ↓
                   Firebase Messaging
                            ↓
        Mobile Device Receives Notification

┌─────────────────────────────────────────────────────────────────┐
│            LARAVEL ADMIN PANEL (DISCONNECTED)                   │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Approval Controllers:                                         │
│  ├─ ChannelApprovalController.approve() ❌ No notification      │
│  ├─ VideoApprovalController.approve() ❌ No notification        │
│  └─ CommentModerationController.approve() ❌ No notification    │
│                                                                 │
│  NotificationService (Laravel):                                │
│  ├─ commentApproved() ⚠️ (Partial, SQL only)                   │
│  └─ No FCM Integration                                         │
│                                                                 │
│  Notification Model:                                           │
│  └─ SQL Table (admin notifications only) ✅                    │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## Implementation Roadmap

### Phase 1: Foundation (Week 1)

#### 1.1 Set Up Firebase Admin SDK in Laravel
**Objective**: Enable Laravel to communicate with Firebase

**Tasks**:
1. Install package: `composer require kreait/firebase-php`
2. Create `config/firebase.php` with Admin SDK configuration
3. Add `FIREBASE_CREDENTIALS` environment variable
4. Create `app/Services/FirebaseMessagingService.php` wrapper class

**Acceptance Criteria**:
- Laravel can authenticate to Firebase
- Can query Firestore collections
- Can retrieve user tokens from `users` collection
- Errors handled gracefully with logging

**Estimated Time**: 2-3 hours

---

### Phase 2: Core Notification Service (Week 1-2)

#### 2.1 Expand NotificationService

**File**: `app/Services/NotificationService.php`

**Add Methods**:
```php
// Channel notifications
public static function channelApproved($channel)
public static function channelRejected($channel, $reasons = [])
public static function channelSuspended($channel, $reasons = [])

// Video notifications
public static function videoApproved($video)
public static function videoRejected($video, $reasons = [])

// Comment notifications
public static function commentApproved($comment)
public static function commentRejected($comment, $reasons = [])

// Helper methods
private static function getUserTokens($userId)
private static function sendFCMNotification($tokens, $title, $body, $data)
private static function createSQLNotification($userId, $type, $message, $relatedData)
```

**Each method should**:
1. Get user's FCM tokens from Firestore
2. Build appropriate notification payload
3. Send via Firebase Admin SDK
4. Create SQL notification record
5. Log success/failure

**Acceptance Criteria**:
- All 6 notification methods implemented
- Token retrieval works from Firestore
- FCM sending functional
- SQL records created
- Comprehensive error handling
- Logging at each step

**Estimated Time**: 4-5 hours

---

### Phase 3: Integration with Approval Controllers (Week 2)

#### 3.1 Update ChannelApprovalController

**File**: `app/Http/Controllers/Web/ChannelApprovalController.php`

**Changes**:
```php
// In approve() method
$channel->status = 'approved';
$channel->save();

// NEW: Send notification
NotificationService::channelApproved($channel);

// NEW: Update Firestore for consistency
$this->firebaseService->updateChannelStatus($channel->id, 'approved');
```

**Changes**:
```php
// In reject() method
// NEW: Send notification with reasons
NotificationService::channelRejected($channel, $request->input('reasons'));

// NEW: Update Firestore
$this->firebaseService->updateChannelStatus($channel->id, 'rejected');
```

**Acceptance Criteria**:
- Notification sent on approval
- Notification sent on rejection with reasons
- Firestore updated in sync
- No errors with existing functionality
- Admin panel still works correctly

**Estimated Time**: 2-3 hours

---

#### 3.2 Update VideoApprovalController

**File**: `app/Http/Controllers/Web/VideoApprovalController.php`

**Changes**:
```php
// In approve() method
$video->is_approved = true;
$video->save();

// NEW: Send notification
NotificationService::videoApproved($video);

// NEW: Update Firestore
$this->firebaseService->updateVideoStatus($video->id, 'approved');
```

**Acceptance Criteria**:
- Notification sent to uploader on approval
- Video also pushed to subscribers (existing Cloud Function)
- Firestore in sync with SQL
- No duplicate notifications

**Estimated Time**: 1-2 hours

---

#### 3.3 Update CommentModerationController

**File**: `app/Http/Controllers/Web/CommentModerationController.php`

**Changes**:
```php
// In approve() method
$comment->status = 'approved';
$comment->save();

// NEW: Send FCM notification
NotificationService::commentApproved($comment);
```

**Changes**:
```php
// In reject() method
$comment->status = 'rejected';
$comment->save();

// NEW: Send FCM notification with reason
NotificationService::commentRejected($comment, $request->input('reason'));
```

**Acceptance Criteria**:
- Notification sent when comment approved
- Notification sent when comment rejected
- User receives timely notification
- No SQL-only notifications

**Estimated Time**: 1-2 hours

---

### Phase 4: Database Consistency (Week 2-3)

#### 4.1 Ensure Firestore-SQL Sync

**Strategy**:
When Laravel updates content status, it should also update Firestore to keep data sources in sync.

**Implementation**:
1. Create `app/Services/FirebaseDataSyncService.php`
2. Methods:
   - `syncChannelApproval($channelId, $status, $reasons = null)`
   - `syncVideoApproval($videoId, $status, $reasons = null)`
   - `syncCommentApproval($commentId, $status, $reasons = null)`
3. Called from approval controllers after SQL update

**Acceptance Criteria**:
- SQL and Firestore stay in sync
- No data loss
- Proper error handling if one fails
- Logging for auditing

**Estimated Time**: 2-3 hours

---

### Phase 5: Testing (Week 3)

#### 5.1 Unit Tests

**Test Suite**: `tests/Unit/NotificationServiceTest.php`

```php
test_channel_approved_sends_fcm_notification()
test_channel_rejected_sends_fcm_with_reasons()
test_video_approved_sends_fcm_notification()
test_video_rejected_sends_fcm_with_reasons()
test_comment_approved_sends_fcm_notification()
test_comment_rejected_sends_fcm_notification()
test_graceful_failure_with_no_tokens()
test_multiple_tokens_all_receive_notification()
test_sql_notification_created()
test_firestore_sync_on_approval()
```

**Estimated Time**: 3-4 hours

---

#### 5.2 Integration Tests

**Test Suite**: `tests/Feature/ModerationNotificationTest.php`

```php
test_full_channel_approval_flow()
test_full_video_approval_flow()
test_full_comment_approval_flow()
test_bulk_approvals_send_notifications()
test_rejection_with_reasons_sends_to_user()
test_user_receives_notification_on_mobile()
```

**Testing Approach**:
1. Use test Firebase project
2. Create test users with test FCM tokens
3. Trigger approvals
4. Verify Firestore and SQL updated
5. Verify FCM would be sent (mock or test device)

**Estimated Time**: 4-5 hours

---

#### 5.3 Manual Testing

**Manual Test Scenarios**:
1. Create channel → Admin approves → User receives notification on mobile
2. Upload video → Admin approves → Creator receives notification + subscribers also get notification
3. Post comment → Admin approves → Commenter receives notification
4. Multiple rejections with reasons → User sees reason in notification
5. Bulk approve 5 channels → All 5 owners receive notifications
6. User with multiple devices → All devices receive notification
7. User with no tokens → System gracefully handles
8. Network error during FCM send → Graceful retry or logging

**Estimated Time**: 6-8 hours

---

### Phase 6: Documentation & Deployment (Week 3-4)

#### 6.1 Documentation
- Update API documentation
- Create troubleshooting guide
- Document all notification types
- Create Firebase Admin SDK setup guide

#### 6.2 Deployment
1. Deploy to staging environment
2. Run full test suite
3. Manual testing in staging
4. Deploy to production
5. Monitor for errors in production

**Estimated Time**: 2-3 hours deployment + 4 hours monitoring

---

## Timeline Summary

```
Week 1:
  Mon-Tue: Phase 1 (Firebase Admin SDK setup)
  Wed-Fri: Phase 2 (Notification Service implementation)

Week 2:
  Mon-Wed: Phase 3 (Controller integration)
  Thu-Fri: Phase 4 (Database sync)

Week 3:
  Mon-Tue: Phase 5a (Unit testing)
  Wed-Thu: Phase 5b (Integration testing)
  Fri: Phase 5c (Manual testing)

Week 4:
  Mon: Phase 6 (Documentation)
  Tue-Wed: Staging deployment and testing
  Thu-Fri: Production deployment and monitoring

Total Estimated Time: 3-4 weeks
```

---

## Risk Assessment

### Low Risk
- Firebase Admin SDK is stable and widely used
- Cloud Functions patterns already proven (video upload notifications)
- Laravel has strong Firebase integration library

### Medium Risk
- Multiple approval controllers to update (scope for errors)
- Database sync adds complexity (SQL + Firestore)
- Bulk operations could overwhelm FCM API

### Mitigation Strategies
- Comprehensive testing before production
- Gradual rollout (test with small user subset first)
- Rate limiting on bulk operations
- Fallback to existing SQL notifications if FCM fails
- Detailed logging for debugging
- Queue system for async processing

---

## Resource Requirements

### Development
- 1 Full-stack PHP/Laravel developer (primary)
- 1 Firebase/Node.js developer (part-time for Cloud Functions review)
- 1 QA engineer (testing)

### Infrastructure
- Test Firebase project
- Staging environment
- Production deployment capability
- Monitoring tools (Sentry, CloudWatch)

### Documentation
- API documentation platform
- Troubleshooting guide
- Architecture diagrams
- Implementation guide

---

## Success Metrics

### Functional Metrics
- 100% of approvals send notifications
- 0% notification delivery errors (excepting invalid tokens)
- SQL and Firestore remain in sync
- Bulk operations complete in < 30 seconds

### User Experience Metrics
- Notification received within 5 seconds of approval
- 95% notification delivery rate (before first read)
- Users can identify what was approved/rejected from notification
- Rejection reasons clearly communicated

### System Metrics
- No increase in API latency (< 100ms added per approval)
- FCM API quota never exceeded
- Error rate < 0.1%
- Logging captures all failures

---

## Post-Implementation Tasks

### Immediate (1-2 weeks)
- Monitor production logs
- Fix any critical issues
- Gather user feedback
- Document lessons learned

### Short-term (1-2 months)
- Optimize notification content
- Add notification preferences to user settings
- Implement notification queuing for large batches
- Add analytics on notification delivery

### Medium-term (2-3 months)
- Email notifications as fallback
- In-app notification center
- Notification history/archive
- Advanced filtering and scheduling

---

## Decision Points Requiring Approval

1. **Database Strategy**: Update both SQL and Firestore, or primary-replica?
2. **Token Storage**: Keep in Firestore only, or sync to SQL?
3. **Async Processing**: Use Laravel queues or direct FCM send?
4. **Rate Limiting**: What's the maximum bulk approval size?
5. **Error Handling**: Retry failed FCM sends or log and continue?
6. **Logging Level**: Debug or info level for notifications?
7. **Testing Scope**: Unit/integration tests only, or include E2E?

---

## Rollback Procedure

If critical issues occur in production:

```
1. Disable notification calls in approval controllers (5 min)
2. Revert to existing behavior (just SQL updates) (5 min)
3. Keep admin users informed via panel (10 min)
4. Investigate root cause (30-60 min)
5. Deploy fix (10 min)
6. Re-enable with monitoring (10 min)
```

**Total Rollback Time**: ~1 hour to restore basic functionality

---

## Go-Live Checklist

- [ ] All 6 notification types implemented and tested
- [ ] Unit tests passing (100% code coverage)
- [ ] Integration tests passing
- [ ] Manual testing completed on 3+ devices
- [ ] Staging deployment successful
- [ ] Performance testing completed
- [ ] Error handling tested (no tokens, invalid tokens, network errors)
- [ ] Logging verified in production-like environment
- [ ] Documentation updated and reviewed
- [ ] Team trained on troubleshooting
- [ ] Monitoring configured
- [ ] Rollback procedure documented
- [ ] Change log prepared
- [ ] Stakeholders approved

