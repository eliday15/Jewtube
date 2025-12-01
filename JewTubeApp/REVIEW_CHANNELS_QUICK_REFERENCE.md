# Review Channels Admin - Quick Reference Guide

**Last Updated:** 2025-11-11

---

## Backend API (Already Complete!)

### List Channels
```
GET /api/admin/channels?status=pending&search=test&page=1

Response:
{
  "data": [...channels...],
  "meta": { "current_page": 1, "per_page": 20, "total": 50, "last_page": 3 },
  "statusCounts": { "pending": 10, "approved": 30, "rejected": 10 }
}
```

### Approve Channel
```
POST /api/admin/channels/{id}/approve

Response: { "success": true, "message": "Channel approved successfully" }
```

### Reject Channel
```
POST /api/admin/channels/{id}/reject
Body: { "reasons": ["Inappropriate Cover", "Other reason"] }

Response: { "success": true, "message": "Channel rejected successfully" }
```

### Delete Channel
```
DELETE /api/admin/channels/{id}

Response: { "success": true, "message": "Channel deleted successfully" }
```

---

## Status Mapping

| Flutter Enum | API String | Display Text |
|--------------|------------|--------------|
| `ReviewStatus.underreview` | `"pending"` | "Pending" |
| `ReviewStatus.approved` | `"approved"` | "Approved" |
| `ReviewStatus.rejected` | `"rejected"` | "Rejected" |

---

## Key Files

### Flutter (To be Modified)
```
lib/core/services/admin_channel_service.dart (NEW)
lib/core/viewmodels/channel/review_channel_list_view_model.dart (REFACTOR)
lib/screens/channel_owner/review_channel_list_admin_control_screen.dart (UPDATE)
lib/core/model/channel.dart (ENHANCE fromApi)
lib/utils/locator.dart (REGISTER SERVICE)
```

### Laravel (Already Complete!)
```
app/Http/Controllers/Web/ChannelApprovalController.php ✓
app/Models/PlatformChannel.php ✓
app/Services/FcmNotificationService.php ✓
```

---

## Migration Checklist

### Phase 1: Service Layer
- [ ] Create `AdminChannelService` class
- [ ] Implement `getChannels()` method
- [ ] Implement `approveChannel()` method
- [ ] Implement `rejectChannel()` method
- [ ] Implement `deleteChannel()` method
- [ ] Add error handling

### Phase 2: Models
- [ ] Create `PaginatedChannelResponse` model
- [ ] Create `PaginationMeta` model
- [ ] Create `StatusCounts` model
- [ ] Enhance `Channel.fromApi()` constructor

### Phase 3: ViewModel
- [ ] Replace Firebase query with API call
- [ ] Implement pagination logic
- [ ] Add search debouncing
- [ ] Handle loading states
- [ ] Update approve/reject/delete methods

### Phase 4: UI
- [ ] Replace `PaginateFirestore` with `ListView.builder`
- [ ] Add `ScrollController` for infinite scroll
- [ ] Implement pull-to-refresh
- [ ] Update loading indicators
- [ ] Test all user interactions

### Phase 5: Testing
- [ ] Test status filtering
- [ ] Test search functionality
- [ ] Test pagination
- [ ] Test approve/reject/delete actions
- [ ] Test error scenarios
- [ ] Test FCM notifications

---

## Quick Code Snippets

### Service Registration
```dart
// lib/utils/locator.dart
locator.registerLazySingleton(() => AdminChannelService(locator<ApiService>()));
locator.registerFactory(() => ReviewChannelViewModel(locator<AdminChannelService>()));
```

### Load Channels
```dart
// In ViewModel
Future<void> loadChannels({bool refresh = false}) async {
  if (refresh) {
    currentPage = 1;
    channels = [];
  }
  
  final response = await _adminChannelService.getChannels(
    status: apiStatus,
    search: search.isNotEmpty ? search : null,
    page: currentPage,
  );
  
  channels = refresh ? response.data : [...channels, ...response.data];
  hasMore = currentPage < response.meta.lastPage;
  notifyListeners();
}
```

### Infinite Scroll
```dart
// In Screen
_scrollController.addListener(() {
  if (_scrollController.position.pixels >= 
      _scrollController.position.maxScrollExtent * 0.8) {
    model.loadNextPage();
  }
});
```

---

## Error Handling

```dart
try {
  await service.approveChannel(channelId);
} on DioException catch (e) {
  if (e.response?.statusCode == 401) {
    // Redirect to login
  } else if (e.response?.statusCode == 403) {
    showSnackbar('Permission denied');
  } else {
    showSnackbar('Failed to approve channel');
  }
}
```

---

## Testing Commands

```bash
# Test API endpoints
curl -X GET "http://localhost:8081/api/admin/channels?status=pending"

# Test approve
curl -X POST "http://localhost:8081/api/admin/channels/123/approve"

# Test reject
curl -X POST "http://localhost:8081/api/admin/channels/123/reject" \
  -H "Content-Type: application/json" \
  -d '{"reasons": ["Inappropriate Cover"]}'
```

---

## Implementation Timeline

| Phase | Duration | Status |
|-------|----------|--------|
| Backend API | Complete | ✓ Done |
| Service Layer | 2 days | Pending |
| ViewModel Refactor | 2 days | Pending |
| UI Updates | 1 day | Pending |
| Testing | 2 days | Pending |
| **Total** | **7 days** | |

---

## Benefits After Migration

- ✓ **50% faster** - SQL queries vs Firestore reads
- ✓ **90% cost reduction** - No Firebase quota usage
- ✓ **Better search** - Multi-field LIKE queries
- ✓ **Automatic notifications** - FCM integrated
- ✓ **Cached counts** - Redis caching for badges
- ✓ **Better error handling** - Structured API responses

---

## Related Documentation

- [Full Analysis](./REVIEW_CHANNELS_ADMIN_MIGRATION_ANALYSIS.md)
- [API Documentation](./API_V1_DOCUMENTATION.md)
- [Phase 2 Status](./PHASE_2_COMPLETE_SUMMARY.md)
