# Channel Model and UI Widget Analysis

**Analysis Date:** 2025-11-11  
**Purpose:** Understand Channel data structure, API parsing, and display patterns for implementing admin channel review

---

## 1. Channel Model Structure

### Location
`lib/core/model/channel.dart`

### Core Fields

```dart
class Channel {
  String id;                          // Firebase/MySQL ID
  String channelName;                 // Channel display name
  String profileurl;                  // Avatar URL (CloudFront CDN)
  List<dynamic> subscriberlist;       // List of subscriber IDs (Firebase only)
  int? fakeSubscribers;              // Boosted subscriber count
  List<Video> recentVideosList;       // Recent uploads
  DateTime? recentUploadTime;        // Last upload timestamp
  int numberofcounts;                 // Total video count
  String? ownerID;                   // Channel owner user ID
  ReviewStatus status;                // approval status
  List<String>? rejectionReasonList; // Rejection reasons (if rejected)
  DateTime? createdAt;               // Creation timestamp
  DateTime? approvedAt;              // Approval timestamp
}
```

### Status Enum (`ReviewStatus`)
- `underreview` - Pending approval (yellow badge)
- `approved` - Active channel (green badge)
- `rejected` - Rejected channel (red badge)

---

## 2. Channel.fromApi() Constructor

### Location
`lib/core/model/channel.dart` (lines 109-122)

### Purpose
Parse REST API responses from Laravel backend (MySQL migration)

### Field Mapping

| API Field | Model Field | Fallback |
|-----------|-------------|----------|
| `firebase_id` or `id` | `id` | '' |
| `name` | `channelName` | '' |
| `avatar_url` | `profileurl` | '' |
| `subscriber_count` or `fake_subscribers` | `fakeSubscribers` | 0 |
| `video_count` | `numberofcounts` | 0 |
| `status` | `status` | 'approved' → ReviewStatus.approved |
| `created_at` | `createdAt` | null |

### Important Notes
- `subscriberlist` is set to empty array (not returned by API)
- `recentVideosList` is set to empty array (not in list responses)
- `ownerID` is not exposed in API responses
- `approvedAt` and `rejectionReasonList` are not parsed from API

### Usage in Repository
`lib/core/repositories/api_channel_repository.dart`

```dart
// All API calls use Channel.fromApi()
return _apiService.handlePaginatedResponse(
  response,
  (json) => Channel.fromApi(json),
);
```

---

## 3. Subscriber Count Calculation

### Display Formula
```dart
int totalSubscribers = (channel.fakeSubscribers ?? 0) + channel.subscriberlist.length;
```

### Notes
- **Firebase mode:** Combines fake subscribers + actual subscriber list length
- **API mode:** Uses `subscriber_count` or `fake_subscribers` directly (subscriberlist is empty)
- Channels with <200 subscribers get random boost (see `HomeViewModel.addRandomSubscribersToChannel`)

### Found in
- `lib/screens/channel/open_channel_screen.dart` (line 33)

---

## 4. Avatar/Image Display

### URL Generation
```dart
// lib/utils/firebasepath.dart (line 85-86)
static channelAvatarURL(String channelID) =>
    '$baseUrl/$channelID/avatar/$channelID.png';
```

### Pattern
`https://[CloudFront-URL]/[channelID]/avatar/[channelID].png`

### Image Widget
All channel avatars use `FadeInNetworkImageView` or `CachedNetworkImage` with:
- Placeholder: Gray circle with loading indicator
- Error widget: Red person icon
- Fit: BoxFit.cover

---

## 5. Reusable UI Widgets

### 5.1 ChannelsListTile (Explore Tab)
**Location:** `lib/screens/explore/local_widgets/channels_list_tile.dart`

**Display:**
- Circular avatar (60px radius)
- Channel name (2 lines max, centered)
- Simple, compact design

**Use Case:** Grid/carousel display on explore page

---

### 5.2 ChannelListTile (Owner Channel Selector)
**Location:** `lib/screens/channel_owner/local_widgets/channel_list_tile.dart`

**Display:**
- Circular avatar (25px radius)
- Channel name (1 line, bold)
- **Status badge** (colored pill with status text)
- Dropdown arrow icon
- Horizontal padding

**Key Features:**
```dart
// Status badge implementation
Container(
  decoration: BoxDecoration(
    color: MyColors.statusColor(channel.status).withOpacity(0.2),
    borderRadius: BorderRadius.circular(8.0),
  ),
  padding: EdgeInsets.symmetric(vertical: 4, horizontal: 8),
  child: Text(
    reviewStatusToSpaceString(channel.status),
    style: TextStyle(
      color: MyColors.statusColor(channel.status),
      fontSize: 12,
    ),
  ),
)
```

**Status Colors:**
- Under review: Yellow (#D0A700)
- Approved: Green (#64A338)
- Rejected: Red (#E93628)

**Use Case:** Channel selection lists, admin review UI

---

### 5.3 ChannelListView (My Channels)
**Location:** `lib/screens/bottomnavbar/local_widgets/mychannellisttile.dart`

**Display:**
- List of channels with circular avatars (45px)
- Channel name
- Delete button (IconButton)
- OnTap handler

**Use Case:** User's own channel management

---

### 5.4 ChannelProfileWidget (Channel Page Header)
**Location:** `lib/screens/channel/local_widget/channelimagewidget.dart`

**Display:**
- Large circular avatar (70px radius)
- Channel name (20px font)
- Subscriber count with text
- **Subscribe button widget**

**Use Case:** Full channel page header

---

### 5.5 ChannelListView (Subscription Carousel)
**Location:** `lib/screens/subscription/local_widgets/channellistview.dart`

**Display:**
- Horizontal scrolling list
- Circular avatars (30px radius)
- OnTap navigation

**Use Case:** Subscription tab horizontal channel list

---

## 6. API Repository Methods (Admin)

### Location
`lib/core/repositories/api_channel_repository.dart`

### Admin-Specific Methods

#### getPendingChannels()
```dart
Future<Map<String, dynamic>> getPendingChannels({
  String status = 'pending',
  String? search,
  int page = 1,
  int perPage = 20,
})
```

**Returns:**
```dart
{
  'channels': List<Channel>,
  'pagination': Map<String, dynamic>
}
```

**Endpoint:** `/admin/channels/pending`

---

#### approveChannel()
```dart
Future<Map<String, dynamic>> approveChannel(String channelId)
```

**Endpoint:** `/admin/channels/{channelId}/approve`

---

#### rejectChannel()
```dart
Future<Map<String, dynamic>> rejectChannel(
  String channelId,
  List<String> reasons,
)
```

**Endpoint:** `/admin/channels/{channelId}/reject`

**Request Body:**
```json
{
  "reasons": ["reason1", "reason2", ...]
}
```

---

#### deleteChannel()
```dart
Future<Map<String, dynamic>> deleteChannel(String channelId)
```

**WARNING:** Deletes all videos in channel

**Endpoint:** `/admin/channels/{channelId}`

---

## 7. Display Patterns Summary

### For Channel Lists
1. Use `ChannelListTile` with status badge
2. Show avatar using `AWSPath.channelAvatarURL(channel.id)`
3. Display status using color-coded badge
4. Include channel name (bold, 1-2 lines)

### For Channel Cards
1. Circular avatar with `CachedNetworkImage`
2. Placeholder: gray circle
3. Error: red person icon
4. Fit: BoxFit.cover

### For Subscriber Count
- API mode: Use `channel.fakeSubscribers` directly
- Format: "X subscribers" (no comma formatting in examples)
- Optionally boost low counts with random number

### For Status Display
```dart
// Convert enum to display string
reviewStatusToSpaceString(channel.status)
// "Under review" | "Approved" | "Rejected"

// Get status color
MyColors.statusColor(channel.status)
// Yellow | Green | Red
```

---

## 8. Recommended Widget for Admin Review

### Based on Analysis
Use **ChannelListTile** pattern with modifications:

**Advantages:**
- Already includes status badge
- Clean, professional layout
- Horizontal layout fits well in lists
- Shows all essential info

**Suggested Modifications:**
- Add owner name/email below channel name
- Add creation date
- Add tap handler for detail view
- Add action buttons (Approve/Reject)

### Example Structure
```dart
Row(
  children: [
    // Avatar (25px radius)
    CircleAvatar(...),
    
    // Channel info
    Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(channelName, style: bold),
        Text(ownerEmail, style: gray),
        Text(createdDate, style: small),
      ],
    ),
    
    // Status badge
    Container(statusBadge),
    
    // Action buttons
    Row(
      children: [
        IconButton(approve),
        IconButton(reject),
      ],
    ),
  ],
)
```

---

## 9. File Locations Quick Reference

### Models
- `lib/core/model/channel.dart`
- `lib/core/enum/channel_status.dart`

### Repositories
- `lib/core/repositories/api_channel_repository.dart`
- `lib/core/repositories/i_channel_repository.dart`

### UI Widgets
- `lib/screens/explore/local_widgets/channels_list_tile.dart` ⭐ Best for lists
- `lib/screens/channel_owner/local_widgets/channel_list_tile.dart` ⭐ Has status badge
- `lib/screens/channel/local_widget/channelimagewidget.dart` ⭐ Full profile header
- `lib/screens/subscription/local_widgets/channellistview.dart`
- `lib/screens/bottomnavbar/local_widgets/mychannellisttile.dart`

### Utilities
- `lib/utils/firebasepath.dart` (AWSPath)
- `lib/utils/custom_colors.dart` (Status colors)

---

## 10. Key Takeaways

1. **Channel.fromApi() exists and works** - Ready for API integration
2. **Status badge pattern is established** - Use `ChannelListTile` as reference
3. **Avatar URLs use CloudFront CDN** - `AWSPath.channelAvatarURL(channelID)`
4. **Subscriber count** - Use `fakeSubscribers` field in API mode
5. **Admin methods are ready** - `getPendingChannels()`, `approveChannel()`, etc.
6. **Three status types** - Under review (yellow), Approved (green), Rejected (red)
7. **Reusable widgets available** - Don't reinvent the wheel

---

## Next Steps for Admin Review Implementation

1. ✅ Model analysis complete
2. Create admin channel review screen
3. Implement list view using ChannelListTile pattern
4. Add filter tabs (pending/approved/rejected)
5. Add approve/reject/delete actions
6. Test with API repository methods
7. Add pagination support
8. Implement search functionality
