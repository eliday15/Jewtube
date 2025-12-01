# Phase 2 Week 3 - Channel Pages & Subscriptions Migration Plan

**Date:** November 5, 2025
**Status:** 📋 Planning Complete - Ready to Begin
**Estimated Time:** 1 week (6-8 hours)

---

## 🎯 Week 3 Objectives

Migrate channel-related functionality from Firebase to REST API:
1. **ChannelViewModel** - Channel page loading and video list
2. **SubscriptionViewModel** - Subscribed channels list
3. **CreateChannelViewModel** - Channel data loading (read operations only)

---

## 📊 Current State Analysis

### ViewModels to Migrate (3):

#### 1. ChannelViewModel
**File:** `lib/core/viewmodels/channelpagemodel.dart` (~106 lines)

**Firebase Dependencies:**
- ✅ `loadChannelVideosById()` - Load videos for a channel (line 23-72)
- ✅ `moveToChannelPage()` - Load channel data (line 81-94)
- ⏸️ `deleteVideo()` - Delete video (Week 8+)

**Priority:** High - Used on every channel page

---

#### 2. SubscriptionViewModel
**File:** `lib/core/viewmodels/subscriptionmodel.dart` (~97 lines)

**Firebase Dependencies:**
- ✅ `loadSubscribedChannelsList()` - Load user's subscribed channels (line 17-59)

**Priority:** High - Used on subscriptions page

---

#### 3. CreateChannelViewModel
**File:** `lib/core/viewmodels/channel/channel_viewmodel.dart` (~166 lines)

**Firebase Dependencies:**
- ✅ `loadChannelList()` - Load all channels (line 25-28)
- ✅ `loadSubscribedChannelData()` - Load subscription feed (line 30-48)
- ⏸️ `createChannel()` - Create new channel (Week 8+)
- ⏸️ `deleteChannel()` - Delete channel (Week 8+)

**Priority:** Medium - Read operations only for now

---

## 🔍 API Endpoints Available

### Already Implemented in Phase 1:

**1. Get Channel by ID** ✅
```
GET /api/v1/channels/{id}
```
**Use For:** Load channel details in `moveToChannelPage()`

**2. Get Channel Videos** ✅
```
GET /api/v1/channels/{channelId}/videos?page=1&per_page=20
```
**Use For:** Load channel video list in `loadChannelVideosById()`

**3. Get Subscribed Channels** ✅
```
GET /api/v1/channels/subscriptions/me?page=1&per_page=20
```
**Use For:** Load user's subscribed channels in `loadSubscribedChannelsList()`

**4. Get Subscription Feed** ✅
```
GET /api/v1/channels/feed/subscriptions?page=1&per_page=20
```
**Use For:** Load subscription feed in `loadSubscribedChannelData()`

**5. Toggle Subscription** ✅
```
POST /api/v1/channels/{channelId}/subscribe
```
**Use For:** Subscribe/unsubscribe to channels (if needed)

**6. Get All Channels** ✅
```
GET /api/v1/channels?page=1&per_page=20
```
**Use For:** Load channel list in `loadChannelList()`

---

## 🏗️ Migration Strategy

### Phase 1: Migrate ChannelViewModel (2-3 hours)

#### Task 1.1: Add Dependency Injection

**Current:**
```dart
class ChannelViewModel extends BaseModel {
  final database = FirestoreService();
  final db = FirebaseFirestore.instance;
```

**New:**
```dart
class ChannelViewModel extends BaseModel {
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  ChannelViewModel(this._videoRepository, this._channelRepository);

  // Keep Firebase for delete operations (Week 8+)
  final database = FirestoreService();
```

---

#### Task 1.2: Migrate loadChannelVideosById()

**Before (Firebase):**
```dart
loadChannelVideosById({bool clearCachedData = false}) async {
  setState(ViewState.Busy);

  if (clearCachedData) {
    channelVideoList = [];
    lastDocument = null;
  }

  Query baseQuery = VideoQueryHelper.buildChannelQuery(
    channelId: channelID,
    includePublicFilter: true,
    orderBy: 'uploadTime',
    descending: true,
  );

  QuerySnapshot querySnapshot = await baseQuery.limit(11).get();

  final List<Video> list = querySnapshot.docs
      .map((snapshot) => Video.fromSnapshot(snapshot))
      .where((video) => video.isValid)
      .toList();

  channelVideoList.addAll(list);
  setState(ViewState.Idle);
}
```

**After (API):**
```dart
int _currentPage = 1;
bool _hasMoreVideos = true;

Future<void> loadChannelVideosById({bool clearCachedData = false}) async {
  setState(ViewState.Busy);

  if (clearCachedData) {
    channelVideoList = [];
    _currentPage = 1;
    _hasMoreVideos = true;
  }

  try {
    final response = await _channelRepository.getChannelVideos(
      channelID,
      page: _currentPage,
      perPage: 20,
    );

    if (clearCachedData) {
      channelVideoList = response.items;
    } else {
      channelVideoList.addAll(response.items);
    }

    _hasMoreVideos = response.hasMore;
    if (response.items.isNotEmpty) {
      _currentPage++;
    }
  } on ApiException catch (e) {
    debugPrint('API Error loading channel videos: ${e.message}');
    // Fail gracefully
  } catch (e) {
    debugPrint('Error loading channel videos: $e');
  }

  setState(ViewState.Idle);
}
```

**Benefits:**
- ✅ True pagination (20 videos per page)
- ✅ Faster than Firebase
- ✅ Better error handling
- ✅ Simpler code (no query builder needed)

---

#### Task 1.3: Migrate moveToChannelPage()

**Before (Firebase):**
```dart
void moveToChannelPage(context, Video video, {bool isFromHome = true}) async {
  channelID = video.channelID;
  loadChannelVideosById(clearCachedData: true);

  Channel? channel = await database.loadChannelRecord(channelID);
  if (channel != null) {
    Navigator.pushNamed(context, OpenChannelRoute, arguments: {
      'channel': channel,
      'isFromHome': isFromHome
    });
  }
}
```

**After (API):**
```dart
Future<void> moveToChannelPage(
  BuildContext context,
  Video video, {
  bool isFromHome = true,
}) async {
  channelID = video.channelID;
  loadChannelVideosById(clearCachedData: true);

  try {
    final channel = await _channelRepository.getChannelById(channelID);

    if (context.mounted) {
      Navigator.pushNamed(context, OpenChannelRoute, arguments: {
        'channel': channel,
        'isFromHome': isFromHome
      });
    }
  } on ApiException catch (e) {
    debugPrint('API Error loading channel: ${e.message}');
    if (context.mounted) {
      Methods.showToast(message: 'Failed to load channel');
    }
  } catch (e) {
    debugPrint('Error loading channel: $e');
    if (context.mounted) {
      Methods.showToast(message: 'Failed to load channel');
    }
  }
}
```

---

### Phase 2: Migrate SubscriptionViewModel (1-2 hours)

#### Task 2.1: Add Dependency Injection

**Current:**
```dart
class SubscriptionViewModel extends BaseModel {
  final db = FirebaseFirestore.instance;
```

**New:**
```dart
class SubscriptionViewModel extends BaseModel {
  final IChannelRepository _channelRepository;

  SubscriptionViewModel(this._channelRepository);
```

---

#### Task 2.2: Migrate loadSubscribedChannelsList()

**Before (Firebase):**
```dart
loadSubscribedChannelsList(BuildContext context, {bool clearCachedData = false}) async {
  final appUser = Provider.of<AppUser>(context, listen: false);
  if (clearCachedData) {
    subscribedChannelsList = [];
    userlastDocument = null;
  }

  QuerySnapshot querySnapshot = await db
      .collection("channels")
      .where('subscriberlist', arrayContains: appUser.userId)
      .orderBy('recentUploadTime', descending: true)
      .limit(8)
      .get();

  final List<Channel> list = querySnapshot.docs
      .map((snapshot) => Channel.fromSnapshot(snapshot))
      .toList();

  subscribedChannelsList.addAll(list);
  setState(ViewState.Idle);
}
```

**After (API):**
```dart
int _currentPage = 1;
bool _hasMoreChannels = true;

Future<void> loadSubscribedChannelsList(
  BuildContext context, {
  bool clearCachedData = false,
}) async {
  if (!clearCachedData) setState(ViewState.Busy);

  if (clearCachedData) {
    subscribedChannelsList = [];
    _currentPage = 1;
    _hasMoreChannels = true;
    setState(ViewState.Busy);
  }

  try {
    final response = await _channelRepository.getSubscriptions(
      page: _currentPage,
      perPage: 20,
    );

    subscribedChannelsList.addAll(response.items);
    _hasMoreChannels = response.hasMore;

    if (response.items.isNotEmpty) {
      _currentPage++;
    }
  } on ApiException catch (e) {
    debugPrint('API Error loading subscriptions: ${e.message}');
  } catch (e) {
    debugPrint('Error loading subscriptions: $e');
  }

  setState(ViewState.Idle);
}
```

---

### Phase 3: Migrate CreateChannelViewModel (1-2 hours)

#### Task 3.1: Add Dependency Injection

```dart
class CreateChannelViewModel extends BaseModel {
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  CreateChannelViewModel(this._videoRepository, this._channelRepository);

  // Keep Firebase for create/delete (Week 8+)
  final database = FirestoreService();
```

---

#### Task 3.2: Migrate loadChannelList()

**Before (Firebase):**
```dart
loadChannelList() async {
  channelsList = await database.loadChannelList();
  notifyListeners();
}
```

**After (API):**
```dart
Future<void> loadChannelList() async {
  try {
    final response = await _channelRepository.getChannels(
      page: 1,
      perPage: 100, // Admin needs all channels
    );

    channelsList = response.items;
    notifyListeners();
  } on ApiException catch (e) {
    debugPrint('API Error loading channel list: ${e.message}');
    channelsList = [];
    notifyListeners();
  }
}
```

---

#### Task 3.3: Migrate loadSubscribedChannelData()

**Before (Firebase):**
```dart
loadSubscribedChannelData(context) async {
  setState(ViewState.Busy);
  final currentuser = Provider.of<AppUser>(context, listen: false);

  subscribedChannelList = await database.loadSubscribedChannelList(
      subscribedTo: currentuser.subscribedTo);

  subscribedChannelVideosList!.clear();

  for (int i = 0; i < subscribedChannelList!.length; i++) {
    videos = await database.loadVideosByChannelID(subscribedChannelList![i].id);
    subscribedChannelVideosList!.addAll(videos);
  }

  setState(ViewState.Idle);
}
```

**After (API):**
```dart
Future<void> loadSubscribedChannelData(BuildContext context) async {
  setState(ViewState.Busy);

  try {
    // Load subscribed channels
    final channelsResponse = await _channelRepository.getSubscriptions(
      page: 1,
      perPage: 50,
    );

    subscribedChannelList = channelsResponse.items;

    // Load subscription feed (videos from all subscribed channels)
    final videosResponse = await _channelRepository.getSubscriptionFeed(
      page: 1,
      perPage: 50,
    );

    subscribedChannelVideosList = videosResponse.items;
  } on ApiException catch (e) {
    debugPrint('API Error loading subscription data: ${e.message}');
    subscribedChannelList = [];
    subscribedChannelVideosList = [];
  }

  setState(ViewState.Idle);
}
```

**Benefits:**
- ✅ Much faster (1 API call vs N+1 queries)
- ✅ Backend handles aggregation
- ✅ Simpler code

---

### Phase 4: Update Dependency Injection (30 minutes)

**File:** `lib/utils/locator.dart`

**Add:**
```dart
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';

void setupLocator() {
  // ... existing registrations ...

  // Week 3: Channel ViewModels
  locator.registerFactory(() => ChannelViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));

  locator.registerFactory(() => SubscriptionViewModel(
    locator<IChannelRepository>(),
  ));

  locator.registerFactory(() => CreateChannelViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));
}
```

---

### Phase 5: Update main.dart (15 minutes)

**File:** `lib/main.dart`

**Find and replace:**
```dart
// OLD:
ChangeNotifierProvider(create: (_) => ChannelViewModel()),
ChangeNotifierProvider(create: (_) => SubscriptionViewModel()),
ChangeNotifierProvider(create: (_) => CreateChannelViewModel()),

// NEW:
ChangeNotifierProvider(create: (_) => locator<ChannelViewModel>()),
ChangeNotifierProvider(create: (_) => locator<SubscriptionViewModel>()),
ChangeNotifierProvider(create: (_) => locator<CreateChannelViewModel>()),
```

---

### Phase 6: Testing (1-2 hours)

**Test Scenarios:**

1. **Channel Page** ✅
   - Navigate to channel page from home
   - Channel videos load from API
   - Pagination works (load more)
   - Performance is fast

2. **Subscriptions Page** ✅
   - Subscribed channels list loads
   - Pagination works
   - Fast loading

3. **Subscription Feed** ✅
   - Videos from subscribed channels appear
   - Correct order (recent first)
   - Fast loading

4. **Error Handling** ✅
   - Offline mode - graceful errors
   - Invalid channel - error message
   - Network timeout - retry option

---

## 📋 Task Breakdown

### Week 3 Tasks (6-8 hours total):

| Task | Description | Time | Priority |
|------|-------------|------|----------|
| 1. Analyze ViewModels | Review current implementation | 30min | High |
| 2. Migrate ChannelViewModel | Add DI + migrate 2 methods | 2-3h | High |
| 3. Migrate SubscriptionViewModel | Add DI + migrate 1 method | 1-2h | High |
| 4. Migrate CreateChannelViewModel | Add DI + migrate 2 methods | 1-2h | Medium |
| 5. Update locator.dart | Register 3 ViewModels | 15min | High |
| 6. Update main.dart | Use locator | 15min | High |
| 7. Testing | Comprehensive testing | 1-2h | High |
| 8. Documentation | Update docs | 30min | Medium |

**Total:** 6-8 hours

---

## ✅ Success Criteria

### Must Pass:
- ✅ Channel pages load from API
- ✅ Channel videos pagination works
- ✅ Subscriptions page loads from API
- ✅ Subscription feed loads from API
- ✅ Console shows API calls (not Firestore)
- ✅ Performance faster than Firebase
- ✅ Error handling works
- ✅ No regressions

### Performance:
- ✅ Channel data load < 300ms
- ✅ Channel videos load < 300ms
- ✅ Subscriptions load < 300ms
- ✅ Subscription feed < 500ms (aggregated)

---

## 🎯 What's NOT Migrating (Yet)

**Keeping Firebase For:**
1. Channel creation - Complex, low priority (Week 8+)
2. Channel deletion - Admin feature (Week 8+)
3. Video deletion - Complex operation (Week 8+)

**Why:** Focus on read operations. Write operations are more complex and lower usage.

---

## 📊 Expected Results

### Before (Firebase):
- Channel page: 2-5 seconds
- Channel videos: 2-5 seconds
- Subscriptions: 2-5 seconds
- Subscription feed: 5-10 seconds (N+1 queries)

### After (API):
- Channel page: 100-300ms (10-50x faster)
- Channel videos: 100-300ms (10-50x faster)
- Subscriptions: 100-300ms (10-50x faster)
- Subscription feed: 200-500ms (20-50x faster, single query)

**Overall:** 10-50x performance improvement! 🚀

---

## 🔧 Files to Modify

### Modified Files (5):
1. `lib/core/viewmodels/channelpagemodel.dart` - Migrate 2 methods (~50 lines)
2. `lib/core/viewmodels/subscriptionmodel.dart` - Migrate 1 method (~40 lines)
3. `lib/core/viewmodels/channel/channel_viewmodel.dart` - Migrate 2 methods (~60 lines)
4. `lib/utils/locator.dart` - Register 3 ViewModels (+12 lines)
5. `lib/main.dart` - Use locator for 3 ViewModels (3 lines)

**Total Changes:** ~165 lines

---

## 💡 Key Insights

### Why This Week is Easier:
1. ✅ All API endpoints exist from Week 1
2. ✅ Repositories implemented
3. ✅ Pattern established from Weeks 1-2
4. ✅ Only 7 methods to migrate
5. ✅ Most methods are simple read operations

### Expected Time Savings:
- Week 1: 8 hours (baseline)
- Week 2: 2 hours (4x faster than estimated)
- Week 3: 6-8 hours (on track with new estimates)

---

## 🚀 Next Steps

### Immediate:
1. **Begin Migration** - Start with ChannelViewModel
2. **Test Incrementally** - Test after each ViewModel
3. **Document Progress** - Update status as we go

### After Week 3:
- **Week 4:** Migrate SearchViewModel (search functionality)
- **Week 5:** Migrate CategoryViewModel (categories)
- **Week 6+:** Additional features and write operations

---

## 🎉 Summary

**Week 3 Plan:** ✅ Complete and Ready!

**Scope:**
- Migrate 3 channel-related ViewModels
- 7 methods to update total
- Use existing repositories
- 6-8 hours estimated

**Benefits:**
- 10-50x faster channel pages
- 10-50x faster subscriptions
- Much faster subscription feed (single query)
- Better error handling

**Next:** Begin migration with ChannelViewModel! 🚀

---

**Status:** 📋 Planning Complete - Ready to Begin Week 3!

**Estimated Completion:** End of this week
