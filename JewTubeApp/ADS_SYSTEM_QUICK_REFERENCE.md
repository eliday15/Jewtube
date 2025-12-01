# Ads/Publicity System - Quick Reference Guide

## TL;DR

**Status**: Fully documented Firebase implementation ready for migration
**Complexity**: Medium
**Est. Time**: 10-15 hours
**Current Location**: `admin/{uid='0o0hODIuOSbrKjosaNaY'}/publicity` collection in Firestore

---

## Data Model

```dart
AdModel {
  id: String                  // Document ID
  title: String              // Display name
  imageUrl: String           // Thumbnail/image URL
  videoUrl: String           // Video URL (if isVideo==true)
  isVideo: Boolean           // Type: image or video
  linkUrl: String            // Action URL/identifier
  adType: String             // 'whatsapp'|'instagram'|'jewtube'|'browser'
  createdAt: DateTime        // Creation timestamp
  impressions: Int           // Display count
  clicks: Int                // Interaction count
}
```

---

## Complete File List

### Flutter Files (12 total)

**Models** (2):
- `lib/core/model/ad_model.dart` - Ad data class
- `lib/core/enum/ad_type.dart` - Ad type enum

**ViewModels** (1):
- `lib/core/viewmodels/carousel_slider_view_model.dart` - Main logic

**Services** (2):
- `lib/core/services/firestoreservice.dart` - DB operations (deleteAd, uploadAdFileToAWS, getAllAdsFromDB)
- `lib/core/services/api_service.dart` - Will need ad endpoints added

**Screens & Widgets** (4):
- `lib/screens/home/home.dart` - Loads ads on init
- `lib/screens/home/local_widgets/home_swiper_ads_view.dart` - Carousel display + tracking
- `lib/screens/ads/ads_screen.dart` - Admin management (AllAdsScreen)
- `lib/widgets/alertdialogs/new_ad_dialog.dart` - Create ad form

**Navigation & Utils** (3):
- `lib/screens/bottomnavbar/local_widgets/drawerwidget.dart` - Admin drawer menu
- `lib/utils/firebasepath.dart` - Firestore path: adsC
- `lib/utils/appdata.dart` - Ad type list

---

## Key Operations

### 1. Create Ad
**File**: `new_ad_dialog.dart` → `carousel_slider_view_model.dart::createAd()`
**Steps**:
- Upload media to AWS `/ads/{avatar|video}/$adId.{ext}`
- Create document in Firestore with metadata
- Return AdModel

### 2. Read Ads
**File**: `firestoreservice.dart::getAllAdsFromDB(isVideo)`
**Firestore Query**:
```
db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')
  .where('isVideo', isEqualTo: isVideo)
  .get()
```

### 3. Delete Ad
**File**: `firestoreservice.dart::deleteAd()`
- Removes document from Firestore
- Media files left in S3 (no cleanup)

### 4. Track Impression
**File**: `home_swiper_ads_view.dart::initState()` + `onPageChanged`
**Method**: `carousel_slider_view_model.dart::incrementAdImpression()`
- Firestore: `update({'impressions': FieldValue.increment(1)})`

### 5. Track Click
**File**: `home_swiper_ads_view.dart::onTap`
**Method**: `carousel_slider_view_model.dart::incrementAdClick()`
- Firestore: `update({'clicks': FieldValue.increment(1)})`

---

## Firestore Queries

### Query 1: Get Image Ads
```dart
db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')
  .where('isVideo', isEqualTo: false)
  .get()
```
**Used in**: `carousel_slider_view_model.dart::getAllCarouselImages()`

### Query 2: Get Video Ads
```dart
db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')
  .where('isVideo', isEqualTo: true)
  .get()
```
**Used in**: `carousel_slider_view_model.dart::getAllVideos()`

### Query 3: Filtered & Sorted (Admin Screen)
```dart
Query getFilteredQuery() {
  Query query = FirebasePath.adsC;
  
  // Apply type filter
  if (selectedFilter == 'Video') {
    query = query.where('isVideo', isEqualTo: true);
  } else if (selectedFilter == 'Image') {
    query = query.where('isVideo', isEqualTo: false);
  }
  
  // Apply ordering
  if (selectedOrderBy == 'Impressions') {
    query = query.orderBy('impressions', descending: true);
  } else if (selectedOrderBy == 'Clicks') {
    query = query.orderBy('clicks', descending: true);
  } else {
    query = query.orderBy('createdAt', descending: true);
  }
  
  return query;
}
```
**Used in**: `ads_screen.dart` via PaginateFirestore (10 items/page)

---

## Ad Type Behaviors

| Type | linkUrl Contains | Action |
|------|-----------------|--------|
| WhatsApp | Phone number | `whatsapp://send?phone=XXXX` |
| Instagram | Username | `instagram://user?username=XXXX` |
| JewTube | Video ID | Deep link to video (via DynamicLinkService) |
| Browser | URL | `launchUrl(Uri.parse(url))` |

---

## UI Components

### Home Page Carousel
- **File**: `home_swiper_ads_view.dart`
- **Shows**: Image ads only
- **Auto-rotate**: 10 second interval
- **Indicators**: Red dots at bottom
- **Tracking**: Impression on load/page change, click on tap
- **Actions**: Type-specific handlers (WhatsApp, Instagram, etc.)

### Admin Ads Screen
- **File**: `ads_screen.dart`
- **Component**: AllAdsScreen widget
- **Features**:
  - Filter by: Image / Video / All
  - Sort by: Created At / Impressions / Clicks
  - Paginated list (10 per page)
  - Delete button per item
  - Create new ad button

### Create Ad Dialog
- **File**: `new_ad_dialog.dart`
- **Fields**: Media Type, Title, Ad Type, Link URL
- **Validation**: Form validation before submit
- **Upload**: Shows loading indicator during upload

---

## AWS Storage Paths

Pattern: `$baseUrl/ads/{avatar|video}/$adId{.png|.mp4}`

Examples:
```
Image Ad:     https://jewtube-cdn.cloudfront.net/ads/avatar/abc123.png
Video Ad:     https://jewtube-cdn.cloudfront.net/ads/avatar/abc123.mp4
Thumbnail:    https://jewtube-cdn.cloudfront.net/ads/avatar/abc123.png
```

**Upload Method**: `firestoreservice.dart::uploadAdFileToAWS()`
- Bucket: `jewtube-source-14c5ef0ws4cpc`
- Region: `us-west-2`
- ACL: Private

---

## Localization Strings

**English** (`intl_en.arb`):
```json
"add_new_ad_banner": "ADD NEW AD/BANNER",
"ad_type": "Ad Type",
"ads": "Ads",
"select_media_type": "Select Media Type",
"order_by": "Order By"
```

**Spanish** (`intl_es.arb`): Same keys with Spanish translations

---

## Flow Diagrams

### Home Screen Ad Loading Flow
```
HomeScreen.initState()
    ↓
handleStartUpLogic()
    ↓
_initialLoadVideos()
    ↓ (User pulls refresh)
_refreshData()
    ↓
CarouselSliderViewModel.getAllCarouselImages()
    ↓
FirestoreService.getAllAdsFromDB(isVideo: false)
    ↓
Firestore Query: where('isVideo', false)
    ↓
Return List<AdModel>
    ↓
HomeSwiperAdsView displays carousel
```

### Ad Interaction Flow
```
User sees ad on home carousel
    ↓
incrementAdImpression(adID) triggered
    ↓
Firestore increment: impressions += 1
    ↓
User taps ad
    ↓
incrementAdClick(adID) triggered
    ↓
Firestore increment: clicks += 1
    ↓
Execute action (WhatsApp/Instagram/JewTube/Browser)
```

### Create Ad Flow
```
Admin taps "Add Ad" in drawer
    ↓
ShowDialog(CreateNewBannerDialogBox)
    ↓
Select media type (Image/Video)
    ↓
Pick file from gallery
    ↓
Enter title, ad type, link
    ↓
Validate form
    ↓
uploadAdFileToAWS() to S3
    ↓
If video: generate thumbnail, upload separate
    ↓
Create AdModel with URLs
    ↓
FirebasePath.adsC.doc().set(adModel.toMap())
    ↓
Show success toast, close dialog
```

---

## Double-Counting Prevention

Currently handled by maintaining local lists:

```dart
List<String> _countedImpressions = [];
List<String> _countedClicks = [];

// In initState
if (!_countedImpressions.contains(ad.id)) {
  incrementAdImpression(ad.id);
  _countedImpressions.add(ad.id);
}

// On page change / click
if (!_countedClicks.contains(ad.id)) {
  incrementAdClick(ad.id);
  _countedClicks.add(ad.id);
}
```

**Issue**: Not atomic at database level. Laravel should use atomic operations.

---

## Known Issues / Quirks

1. **Hardcoded Admin UID**: `0o0hODIuOSbrKjosaNaY` is global constant
2. **Video Ads Not Displayed**: Loaded but not shown in home carousel
3. **No Approval Workflow**: Ads published immediately
4. **Manual Double-Counting Prevention**: Should be atomic at DB
5. **No Analytics Beyond Clicks/Impressions**: No view duration, conversions, etc.
6. **S3 Files Never Cleaned Up**: Deleted ads leave orphaned S3 objects

---

## Admin Access

**Entry Points**:
1. **Drawer Menu** (`drawerwidget.dart`):
   - Shows only if `AppData.isAdmin == true`
   - "ADD NEW AD/BANNER" button opens dialog

2. **Admin Drawer Links** (future):
   - Could add "Manage Ads" link to AllAdsScreen

**Admin User Detection**:
```dart
AppData.isAdmin = user.isAdmin!  // Set during login
```

---

## Database Statistics

- **Total Ads Fields**: 10
- **Indexed Fields**: isVideo, createdAt, impressions, clicks
- **Document Size**: ~1-2 KB (without media URLs)
- **Update Operations**: 2 per ad view (impression + click)
- **Read Operations**: 2 per app session (home load + refresh)

---

## Migration Checklist

- [ ] Create MySQL tables (platform_ads, platform_ad_statistics)
- [ ] Create Laravel migration files
- [ ] Create PlatformAd and PlatformAdStatistic models
- [ ] Create API endpoints (GET, POST, PUT, DELETE, PATCH for stats)
- [ ] Create Laravel admin panel views
- [ ] Update Flutter AdModel to use API
- [ ] Update CarouselSliderViewModel to call API
- [ ] Update FirestoreService to remove ad methods
- [ ] Update home screen ad loading
- [ ] Update admin drawer to link to web panel
- [ ] Test complete flow
- [ ] Migrate existing data from Firestore to MySQL
- [ ] Remove Firestore collection
- [ ] Remove Flutter Firestore ad references

---

## Performance Considerations

**Current**:
- Image ads query: Single `.where()` call
- Statistics updates: Atomic Firestore increments
- Pagination: PaginateFirestore (real-time)

**For Laravel Migration**:
- Add DB indexes on: is_video, created_at, impressions, clicks
- Use atomic increments: `->increment('impressions')`
- Cache ad list: Consider Redis for frequently-accessed ads
- Pagination: Use Laravel's `->paginate(10)`

