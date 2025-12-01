# Channel & Subscription System - Quick Reference

**For:** Web Platform Development Team
**Date:** 2025-09-30

---

## Overview

This is a quick reference guide for implementing the channel and subscription system on the web platform. For full details, see `channel-subscription-implementation-analysis.md`.

---

## Key Screens to Build

### 1. **Channel Page** (`/channel/:channelId`)
- Channel profile header (avatar, name, subscribers, subscribe button)
- Infinite scroll list of channel videos
- Admin controls (if admin user)

### 2. **All Channels** (`/channels`)
- Searchable list of all approved channels
- Grid or list layout with avatars and names
- Click to navigate to channel page

### 3. **Subscriptions Feed** (`/subscriptions`)
- Top row: 7 channel avatars + "ALL" link
- Per-channel sections showing recent videos
- Pull to refresh / Load more

### 4. **Explore - Channels Section** (`/explore`)
- Horizontal scrolling channel carousel
- "View All" link to channels page

---

## Core Data Models

### Channel
```typescript
interface Channel {
  id: string;
  channelName: string;
  profileurl: string;  // Legacy, use AWS S3 URL
  subscriberlist: string[];  // User IDs
  fakeSubscribers?: number;
  recentVideosList: Video[];  // Last 7 videos
  recentUploadTime: Date;
  numberofcounts: number;  // Total videos
  ownerID: string;
  status: 'approved' | 'underreview' | 'rejected';
  createdAt: Date;
  approvedAt?: Date;
}
```

### Video
```typescript
interface Video {
  id: string;
  channelID: string;
  channelName: string;
  channelImage: string;
  videoTitle: string;
  category: string;
  language: string;
  videoURL: string;
  thumbNail: string;
  videoduration: number;
  uploadTime: Date;
  views: number;
  isPublic: boolean;
}
```

---

## Key API Calls

### Firestore Queries

**Get Channel by ID:**
```javascript
db.collection('channels').doc(channelId).get()
```

**Get Channel Videos (Paginated):**
```javascript
db.collection('all_videos')
  .where('isPublic', '==', true)
  .where('channelID', '==', channelId)
  .orderBy('uploadTime', 'desc')
  .limit(11)
  .get()
```

**Get All Approved Channels:**
```javascript
db.collection('channels')
  .where('status', '==', 'approved')
  .get()
```

**Get Subscribed Channels:**
```javascript
db.collection('channels')
  .where('subscriberlist', 'array-contains', userId)
  .orderBy('recentUploadTime', 'desc')
  .limit(8)
  .get()
```

**Subscribe to Channel:**
```javascript
// User doc
db.collection('users').doc(userId).update({
  subscribedTo: FieldValue.arrayUnion(channelId)
});

// Channel doc
db.collection('channels').doc(channelId).update({
  subscriberlist: FieldValue.arrayUnion(userId)
});
```

**Unsubscribe from Channel:**
```javascript
// User doc
db.collection('users').doc(userId).update({
  subscribedTo: FieldValue.arrayRemove(channelId)
});

// Channel doc
db.collection('channels').doc(channelId).update({
  subscriberlist: FieldValue.arrayRemove(userId)
});
```

---

## Media URLs (AWS S3 + CloudFront)

```javascript
const baseUrl = 'https://your-cloudfront-domain.net';

// Channel avatar
`${baseUrl}/${channelId}/avatar/${channelId}.png`

// Video thumbnail
`${baseUrl}/${channelId}/thumbnails/${videoId}.png`

// Video file
`${baseUrl}/${channelId}/videos/${videoId}.mp4`
```

---

## Subscribe Button Implementation

### Visual States

**Not Subscribed:**
- Text: "Subscribe"
- Background: Black (white in dark mode)
- Text Color: White (black in dark mode)
- Border: 2px solid black (white in dark mode)

**Subscribed:**
- Text: "Subscribed"
- Background: Black (white in dark mode)
- Text Color: White (black in dark mode)
- Border: 2px solid black (white in dark mode)

### Logic Flow

```javascript
handleSubscribeClick() {
  // 1. Check auth
  if (!isAuthenticated) {
    showLoginDialog();
    return;
  }

  // 2. Toggle subscription
  if (isSubscribed) {
    await unsubscribeFromChannel(userId, channelId);
  } else {
    await subscribeToChannel(userId, channelId);
  }

  // 3. Update UI
  setIsSubscribed(!isSubscribed);
}
```

---

## Important Business Rules

### 1. **Subscriber Count Display**
```javascript
const displayCount = (channel.fakeSubscribers || 0) + channel.subscriberlist.length;

// Boost if low
if (displayCount < 200) {
  displayCount = Math.random() * 300 + 200;
}

return `${displayCount} subscribers`;
```

### 2. **Channel Visibility**
Only show channels where `status === 'approved'`

### 3. **Recent Videos**
Channels store their 7 most recent videos in `recentVideosList` for fast loading

### 4. **Language Filtering**
Apply user's language preferences to video queries:
```javascript
if (!languages.includes('All')) {
  query = query.where('language', 'in', languages);
}
```

### 5. **Pagination**
- Channel videos: 11 per page
- Subscribed channels: 8 first load, 6 subsequent
- Explore channels: 6 per page

---

## UI Components Needed

### Essential Components

1. **SubscribeButton**
   - Props: `channelId`
   - Shows subscribe/subscribed state
   - Handles auth check

2. **ChannelProfile**
   - Props: `channel`, `subscriberCount`
   - Shows avatar, name, subscriber count
   - Includes subscribe button

3. **ChannelCard**
   - Props: `channel`
   - Clickable card with avatar + name
   - Used in grids/lists

4. **VideoThumbnail**
   - Props: `video`
   - Shows thumbnail, duration, title
   - Watch progress bar

5. **SubscriptionItem**
   - Props: `channel`
   - Channel header + recent videos
   - Horizontal video scroll

6. **InfiniteScroll**
   - Props: `onLoadMore`, `hasMore`, `loading`
   - Triggers pagination

---

## Styling Reference

### Channel Avatar Sizes
- Channel page header: 140px diameter
- Channel list: 100px diameter
- Subscription row: 54px diameter

### Video Thumbnails
- Aspect ratio: 16:9
- Border radius: 8px
- Duration badge: bottom right, black bg, white text
- Progress bar: 6px height, red color

### Subscribe Button
- Padding: 10px 15px
- Border radius: 25px (pill shape)
- Border: 2px solid
- Font size: 13px
- Font weight: 500

---

## Testing Priorities

### Must Test
- [ ] Subscribe/unsubscribe updates Firestore correctly
- [ ] Subscriber count displays accurately
- [ ] Only approved channels shown
- [ ] Login required for subscribe
- [ ] Pagination works smoothly
- [ ] Images load from CDN
- [ ] Language filter applies

### Should Test
- [ ] Search filters channels
- [ ] Empty states display
- [ ] Loading states show
- [ ] Responsive on all devices
- [ ] Dark mode works
- [ ] Navigation works correctly

---

## Common Pitfalls to Avoid

1. **Don't** load all videos at once - use pagination
2. **Don't** forget to check `status === 'approved'` for channels
3. **Don't** hardcode image URLs - use AWS S3 CDN construction
4. **Don't** forget auth check before subscribe
5. **Don't** query videos separately for subscription feed - use `recentVideosList`
6. **Don't** forget to apply language filter to queries
7. **Don't** show admin controls to non-admin users

---

## Quick Start Checklist

- [ ] Set up Firebase SDK in web project
- [ ] Create `channelService.js` with API functions
- [ ] Build `SubscribeButton` component
- [ ] Build `ChannelPage` component
- [ ] Build `ChannelsListPage` component
- [ ] Build `SubscriptionFeed` component
- [ ] Add routes: `/channels`, `/channel/:id`, `/subscriptions`
- [ ] Integrate with auth system
- [ ] Test with production Firestore data
- [ ] Deploy and monitor

---

## Reference Files

**Full Documentation:**
- `/Users/ech/Documents/Programacion/Jewtube/docs/channel-subscription-implementation-analysis.md`

**Mobile App Files:**
- Channel Screen: `lib/screens/channel/open_channel_screen.dart`
- Subscribe Widget: `lib/screens/home/local_widgets/subscribewidget.dart`
- Subscription Screen: `lib/screens/subscription/subscription_screen.dart`
- Channel ViewModel: `lib/core/viewmodels/channelpagemodel.dart`
- Firestore Service: `lib/core/services/firestoreservice.dart`

---

**Questions?** See the full analysis document for detailed implementation examples, React code samples, and comprehensive testing checklists.
