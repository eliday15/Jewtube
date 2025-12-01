# Write Operations Quick Reference

**Status**: 60% API Coverage | 40% Missing Endpoints  
**Date**: 2025-11-06

---

## Summary Table

| Operation | Firestore Calls | API Endpoint | Status |
|-----------|----------------|--------------|---------|
| **Comments** |
| Create comment | `commentsC.doc().set()` | `POST /api/v1/comment` | ✅ Available |
| Delete comment | `commentsC.doc(id).delete()` | `DELETE /api/v1/comment/{id}` | ✅ Available |
| Like comment | `commentsC.doc(id).update()` | `POST /api/v1/comment/{id}/like` | ✅ Available |
| Dislike comment | `commentsC.doc(id).update()` | `POST /api/v1/comment/{id}/dislike` | ✅ Available |
| Edit comment | `commentsC.doc(id).update()` | ❌ MISSING | ❌ Need API |
| **Videos** |
| Like video | `allVideosC.doc(id).update()` | `POST /api/v1/like/{videoId}` | ✅ Available |
| Dislike video | `allVideosC.doc(id).update()` | `POST /api/v1/dislike/{videoId}` | ✅ Available |
| Upload video | `allVideosDoc(id).set()` | `POST /api/v1/upload` | ✅ Available |
| Delete video | `allVideosC.doc(id).delete()` | ❌ MISSING | ❌ Need API |
| Edit video | `allVideosDoc(id).set()` | ❌ MISSING | ❌ Need API |
| Increment views | `allVideosC.doc(id).update()` | ❌ MISSING | ❌ Need API |
| **Watch History** |
| Add to history | `userRecentWatchVideoInfoC.set()` | ❌ MISSING | ❌ Need API |
| Remove from history | `userDoc(id).set()` | ❌ MISSING | ❌ Need API |
| **Subscriptions** |
| Subscribe | `userDoc(id).update()` + `channelDoc(id).update()` | `POST /api/v1/subscribe/{channelId}` | ✅ Available |
| Unsubscribe | `userDoc(id).update()` + `channelDoc(id).update()` | `POST /api/v1/unsubscribe/{channelId}` | ✅ Available |
| **Channels** |
| Delete channel | `channels.doc(id).delete()` | ❌ MISSING | ❌ Need API |
| Update status | `channelDoc(id).update()` | ❌ MISSING | ❌ Need API |
| Update avatar | S3 + `channelDoc(id).update()` | ❌ MISSING | ❌ Need API |
| **Users** |
| Create user | `users.doc(id).set()` | ❌ MISSING | ❌ Need API |
| Delete user | `userDoc(id).delete()` | ❌ MISSING | ❌ Need API |
| **Categories** |
| Create category | `categories.add()` | ❌ MISSING | ❌ Need API |
| Delete category | `categories.doc(id).delete()` | ❌ MISSING | ❌ Need API |

---

## Migration Priority

### 🔴 HIGH PRIORITY (Week 6)
**Must have for basic functionality**

1. **Watch History** (1 day)
   - `POST /api/v1/watch-history`
   - `DELETE /api/v1/watch-history/{videoId}`
   - **Impact**: Resume video playback, user history

2. **View Tracking** (0.5 day)
   - `PATCH /api/v1/videos/{id}/views`
   - **Impact**: Analytics, trending videos

3. **Video Deletion** (1 day)
   - `DELETE /api/v1/videos/{id}`
   - **Impact**: Channel management, content moderation

4. **Video Editing** (0.5 day)
   - `PUT /api/v1/videos/{id}`
   - **Impact**: Content updates, corrections

5. **Comment Editing** (0.5 day)
   - `PUT /api/v1/comment/{id}`
   - **Impact**: User experience, typo fixes

**Total**: 3.5 days

### 🟡 MEDIUM PRIORITY (Week 7)
**Important but not blocking**

6. **Channel Management** (1.5 days)
   - `DELETE /api/v1/channels/{id}`
   - `PATCH /api/v1/channels/{id}/status`
   - `PUT /api/v1/channels/{id}`
   - `POST /api/v1/channels/{id}/avatar`
   - **Impact**: Channel lifecycle, admin moderation

7. **User Profile** (1 day)
   - `PUT /api/v1/users/{id}`
   - `DELETE /api/v1/users/{id}`
   - **Impact**: Account management, GDPR compliance

**Total**: 2.5 days

### 🟢 LOW PRIORITY (Week 8)
**Nice to have**

8. **Category Management** (0.5 day)
   - `POST /api/v1/categories`
   - `PUT /api/v1/categories/{id}`
   - `DELETE /api/v1/categories/{id}`
   - **Impact**: Admin organization tools

9. **Reporting** (0.5 day)
   - `POST /api/v1/reports`
   - **Impact**: Content moderation

10. **Admin Bulk Operations** (0.5 day)
    - Various admin endpoints
    - **Impact**: Admin efficiency

**Total**: 1.5 days

---

## Backend Work Required

### Total Estimated Time: 7.5 days

| Priority | Endpoints | Days | Dev Hours |
|----------|-----------|------|-----------|
| High | 5 endpoints | 3.5 | 28 |
| Medium | 6 endpoints | 2.5 | 20 |
| Low | 7 endpoints | 1.5 | 12 |
| **TOTAL** | **18 endpoints** | **7.5** | **60** |

---

## Flutter Migration Work

### Files to Update

**Critical Files** (will be modified extensively):
1. `lib/core/services/firestoreservice.dart` → DELETE in Week 9
2. `lib/core/viewmodels/homeviewmodel.dart` → Update view/history calls
3. `lib/core/viewmodels/videoplayer/videoplaymodel.dart` → Update delete
4. `lib/core/viewmodels/channel/channel_owner_view_model.dart` → Update upload/delete
5. `lib/core/viewmodels/categoryviewmodel.dart` → Update category ops

**Supporting Files** (minor changes):
- Video player screens → Update view tracking
- Channel screens → Update delete buttons
- Profile screens → Update user operations
- Upload screens → Already migrated ✅

---

## Can We Eliminate Firestore Now?

### Answer: 🟡 PARTIAL - 60% Ready

**What Works Without Backend Changes**:
- ✅ All READ operations (already migrated)
- ✅ Comments (create, delete, like, dislike)
- ✅ Subscriptions (subscribe, unsubscribe)
- ✅ Video likes/dislikes
- ✅ Video upload

**What Breaks Without Backend Changes**:
- ❌ Video deletion → Channel management broken
- ❌ View tracking → Analytics broken
- ❌ Watch history → Resume playback broken
- ❌ Video editing → Content updates broken
- ❌ Comment editing → UX degraded

### Recommendation:

**DO NOT** eliminate Firestore until Week 6 high-priority endpoints are complete.

**REASON**: Core user features (watch history, view counts, video management) will break without API support.

---

## Implementation Checklist

### Week 6: High Priority (3.5 days)

- [ ] **Watch History System**
  - [ ] Backend: Create watch_history endpoints
  - [ ] Flutter: Migrate addVideoWatchInfoToFirestore()
  - [ ] Flutter: Migrate removeVideoFromWatchHistory()
  - [ ] Test: Resume playback works

- [ ] **View Tracking**
  - [ ] Backend: Create view increment endpoint
  - [ ] Flutter: Migrate increaseViewCountInFirestore()
  - [ ] Test: View counts update correctly

- [ ] **Video Deletion**
  - [ ] Backend: Create delete endpoint with S3 cleanup
  - [ ] Backend: Add Algolia deindexing
  - [ ] Flutter: Migrate deleteVideo() in all ViewModels
  - [ ] Test: Videos deleted from all locations

- [ ] **Video Editing**
  - [ ] Backend: Create edit endpoint
  - [ ] Flutter: Migrate editVideo()
  - [ ] Test: Video metadata updates correctly

- [ ] **Comment Editing**
  - [ ] Backend: Create edit comment endpoint
  - [ ] Flutter: Migrate editComment()
  - [ ] Test: Comment edits save and display

### Week 7: Medium Priority (2.5 days)

- [ ] **Channel Management**
  - [ ] Backend: Channel delete endpoint
  - [ ] Backend: Channel status endpoint
  - [ ] Backend: Channel avatar endpoint
  - [ ] Flutter: Migrate channel operations
  - [ ] Test: Channel lifecycle works

- [ ] **User Profile**
  - [ ] Backend: User update endpoint
  - [ ] Backend: User delete endpoint
  - [ ] Flutter: Migrate user operations
  - [ ] Test: Profile updates work

### Week 8: Low Priority (1.5 days)

- [ ] **Category Management**
  - [ ] Backend: Category CRUD endpoints
  - [ ] Flutter: Migrate category operations
  - [ ] Test: Categories manage correctly

- [ ] **Other Operations**
  - [ ] Backend: Reports endpoint
  - [ ] Backend: Admin endpoints
  - [ ] Flutter: Migrate remaining operations
  - [ ] Test: All features work

### Week 9: Firestore Elimination

- [ ] **Remove Firestore**
  - [ ] Delete FirestoreService class
  - [ ] Remove cloud_firestore from pubspec.yaml
  - [ ] Remove Firestore imports
  - [ ] Keep Firebase Auth only
  - [ ] Full regression testing

---

## Code Examples

### Before (Firestore):
```dart
// Increment view count
Future<bool> increaseViewCountInFirestore(Video video) async {
  await FirebasePath.allVideosC.doc(video.id).update(
    {'views': FieldValue.increment(1)},
  );
  return true;
}
```

### After (API):
```dart
// Increment view count
Future<bool> increaseViewCount(Video video) async {
  try {
    final response = await _videoRepository.incrementViews(video.id);
    video.views = response.views; // Update local object
    notifyListeners();
    return true;
  } on ApiException catch (e) {
    debugPrint('Error incrementing views: ${e.message}');
    return false;
  }
}
```

---

## Testing Strategy

### Per Endpoint:
1. ✅ Unit test controller method
2. ✅ Integration test database operation
3. ✅ Test authorization
4. ✅ Test error handling
5. ✅ Test Flutter integration
6. ✅ Test UI updates

### End-to-End Flows:
1. Upload → Watch → Delete video
2. Subscribe → View feed → Unsubscribe
3. Comment → Edit → Like → Delete
4. Watch → Save position → Resume

---

## Risk Mitigation

### High Risk:
- **Video Deletion**: Implement S3 cleanup retry logic
- **View Count**: Use Redis buffering for high write volume
- **Watch History**: Implement cache invalidation

### Medium Risk:
- **Channel Deletion**: Use transactions for cascade deletes
- **Comment Operations**: Still in Firestore (consider MySQL later)

---

## Timeline Summary

| Week | Focus | Deliverables | Ready to Deploy |
|------|-------|--------------|-----------------|
| Week 5 | ✅ READ operations | API integration complete | ✅ YES |
| Week 6 | HIGH priority writes | Watch history, views, delete | 🟡 PARTIAL |
| Week 7 | MEDIUM priority writes | Channel/user management | 🟡 PARTIAL |
| Week 8 | LOW priority writes | Categories, reports | 🟡 PARTIAL |
| Week 9 | Firestore elimination | Remove all Firestore code | ✅ YES |

**Earliest Firestore Elimination**: End of Week 9 (assuming all endpoints complete)

---

## Questions for Decision

1. **Deploy incrementally or wait for complete migration?**
   - Option A: Deploy after each week (gradual rollout)
   - Option B: Deploy after Week 9 (big bang)
   - **Recommendation**: Option A (lower risk)

2. **Migrate Comments to MySQL or keep in Firestore?**
   - Current: Comments in Firestore (working fine)
   - Future: Could migrate to MySQL for consistency
   - **Recommendation**: Keep in Firestore for now (not blocking)

3. **What about offline support?**
   - Current: Firestore provides offline
   - Future: Need to implement local storage for API data
   - **Recommendation**: Week 10 task (after Firestore removal)

---

**Last Updated**: 2025-11-06  
**Next Review**: After Week 6 endpoint completion
