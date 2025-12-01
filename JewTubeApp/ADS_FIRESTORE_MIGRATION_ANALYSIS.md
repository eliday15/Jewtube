# Home Screen Ads/Swiper Implementation Analysis
## Flutter to Laravel Migration Strategy

**Document Date:** November 12, 2025  
**Task:** Remove all ads from Firestore, migrate to Laravel, and update Flutter app to use Laravel APIs

---

## 1. CURRENT ARCHITECTURE OVERVIEW

### 1.1 Firestore Structure
**Collection Path:** `admin/0o0hODIuOSbrKjosaNaY/publicity`

**Ad Document Fields:**
```
{
  id: String (auto-generated doc ID)
  title: String
  imageUrl: String
  videoUrl: String
  isVideo: Boolean (distinguishes Image vs Video ads)
  linkUrl: String (destination when ad is clicked)
  adType: String (enum: 'whatsapp', 'instagram', 'jewtube', 'browser')
  createdAt: Timestamp
  impressions: Integer (starts at 0)
  clicks: Integer (starts at 0)
}
```

### 1.2 AWS Storage Structure
**Ads are stored in S3 with CloudFront CDN:**
- Path: `s3://bucket/ads/avatar/{adId}.png` (for image ads)
- Path: `s3://bucket/ads/avatar/{adId}.mp4` (for video ads)
- CloudFront URL: `https://cloudfront-url/ads/avatar/{adId}.{ext}`

---

## 2. FLUTTER WIDGET HIERARCHY

### 2.1 Main Ad Display Widget
**File:** `/lib/screens/home/local_widgets/home_swiper_ads_view.dart`

**Class:** `HomeSwiperAdsView` (StatefulWidget)
- **Props:** Accepts `CarouselSliderViewModel model`
- **Purpose:** Renders carousel of ads on home screen
- **Visibility:** Only shows if `imageAdsList` is not empty

**Key Features:**
- Auto-rotating carousel with 10-second interval
- Manual swipe navigation
- Indicator dots showing current slide
- Impression tracking on page change
- Click tracking on tap
- Ad type-specific handling (WhatsApp, Instagram, JewTube links, browser URLs)

### 2.2 Ad List Management Screen
**File:** `/lib/screens/ads/ads_screen.dart`

**Classes:**
1. **AllAdsScreen** (StatefulWidget)
   - Admin panel for managing all ads
   - Filters: Image, Video, All
   - Sort options: Created At, Impressions, Clicks
   - Pagination using `PaginateFirestore` widget
   - 10 items per page

2. **AdListTile** (StatelessWidget)
   - Displays ad thumbnail and stats
   - Shows title, type, impressions, clicks
   - Delete button for removing ads
   - Uses AWS image URLs for thumbnails

---

## 3. STATE MANAGEMENT & VIEWMODEL

### 3.1 CarouselSliderViewModel
**File:** `/lib/core/viewmodels/carousel_slider_view_model.dart`

**Extends:** `BaseModel` (ChangeNotifier)

**Key Properties:**
```dart
List<AdModel> imageAdsList = []      // Ads displayed in home carousel
List<AdModel> videoAdsList = []      // Video ads (currently unused)
int currentIndex = 0                 // Current carousel position
CarouselSliderController carouselController
String? selectedAdType               // For ad creation form
PlatformFile? profileImageFile       // Selected file for upload
String? selectedFilter               // 'Image'/'Video'/null
String? selectedOrderBy              // 'Created At'/'Impressions'/'Clicks'
```

**Key Methods:**

1. **getAllCarouselImages()**
   ```dart
   - Fetches image ads from Firestore (isVideo: false)
   - Populates imageAdsList
   - Calls setState(ViewState.Idle)
   ```

2. **getAllVideos()**
   ```dart
   - Fetches video ads from Firestore (isVideo: true)
   - Populates videoAdsList (unused in UI)
   ```

3. **createAd()**
   ```dart
   - Accepts: adTitle, adLink, selectedMediaType
   - Uploads file to AWS S3 (using FirestoreService)
   - Creates AdModel instance
   - Sets Firestore document with adDocRef.set(adModel.toMap())
   - Initializes impressions and clicks to 0
   - Returns error via toast if upload fails
   ```

4. **incrementAdImpression(adID)**
   ```dart
   - Updates Firestore: impressions: FieldValue.increment(1)
   - Called when carousel page changes
   - Uses _countedImpressions list to avoid double-counting
   ```

5. **incrementAdClick(adID)**
   ```dart
   - Updates Firestore: clicks: FieldValue.increment(1)
   - Called on ad tap
   - Uses _countedClicks list to avoid double-counting
   ```

6. **deleteAd(adModel)**
   ```dart
   - Deletes document from Firestore
   - Removes from imageAdsList locally
   - Calls setState(ViewState.Idle)
   ```

7. **applyFilter(filter)** & **applyOrderBy(orderBy)**
   ```dart
   - Updates selectedFilter and selectedOrderBy
   - notifyListeners() to update UI
   ```

8. **getFilteredQuery()**
   ```dart
   - Returns Query object for PaginateFirestore
   - Applies WHERE clause for isVideo if filter is set
   - Applies ORDER BY:
     - 'impressions' (descending) if orderBy is 'Impressions'
     - 'clicks' (descending) if orderBy is 'Clicks'
     - 'createdAt' (descending) otherwise (default)
   ```

---

## 4. AD DATA MODEL

**File:** `/lib/core/model/ad_model.dart`

```dart
class AdModel {
  final String? id;
  final String title;
  final String imageUrl;        // Not used (stored in AWS)
  final String videoUrl;        // Not used (stored in AWS)
  final bool isVideo;           // Determines ad type
  final String linkUrl;         // Destination URL
  final AdType adType;          // Enum for link type
  final DateTime? createdAt;
  final int impressions;        // Click impressions counter
  final int clicks;             // Click counter
}
```

**Factory Constructor:** `AdModel.fromDocSnapshot(DocumentSnapshot)`
- Converts Firestore document to AdModel
- Uses `adTypeFromString()` to parse adType enum

**Methods:**
- `toMap()`: Converts to Firestore-compatible map
- `copyWith()`: Creates copy with updated fields
- `adTypeToString()`: Enum to string conversion
- `adTypeFromString()`: String to enum conversion

---

## 5. AD TYPE ENUM

**File:** `/lib/core/enum/ad_type.dart`

```dart
enum AdType { whatsapp, instagram, jewtube, browser }

// Link handling depends on type:
// - whatsapp: Opens WhatsApp via 'whatsapp://send?phone={number}'
// - instagram: Opens Instagram profile via 'instagram://user?username={username}'
// - jewtube: Opens JewTube deep link via DynamicLinkService
// - browser: Opens URL via canLaunchUrl() / launchUrl()
```

---

## 6. USER INTERACTION FLOW

### 6.1 Viewing Ads (Home Screen)
```
1. HomeScreen initializes
2. _initialLoadVideos() called in initState
3. CarouselSliderViewModel.getAllCarouselImages() fetches ads
4. HomeSwiperAdsView builds with imageAdsList
5. onPageChanged event fires → incrementAdImpression()
6. User taps ad → incrementAdClick() + ad action (link opening)
```

### 6.2 Creating Ads (Admin)
```
1. AllAdsScreen "Add Ad" button
2. CreateNewBannerDialogBox opens
3. User selects media type (Image/Video)
4. User picks file from device
5. User enters title and link
6. Form submission → CarouselSliderViewModel.createAd()
7. File uploaded to AWS via FirestoreService.uploadAdFileToAWS()
8. AdModel created with initial impressions/clicks = 0
9. Firestore document created
10. Dialog closes, list refreshes
```

### 6.3 Managing Ads (Admin)
```
1. AllAdsScreen displays paginated list of ads
2. User filters by Image/Video/All
3. User sorts by Created At/Impressions/Clicks
4. getFilteredQuery() returns updated results
5. User can delete ad → adProvider.deleteAd() → Firestore delete
```

---

## 7. STATISTICS TRACKING

### 7.1 Impressions
- **Definition:** Each unique ad view when carousel page changes
- **Tracking:** `incrementAdImpression()` in `onPageChanged` callback
- **Deduplication:** Uses `_countedImpressions` list to prevent double-counting
- **Storage:** Incremented in Firestore document field

### 7.2 Clicks
- **Definition:** User taps on ad
- **Tracking:** `incrementAdClick()` in `GestureDetector.onTap`
- **Deduplication:** Uses `_countedClicks` list to prevent double-counting
- **Storage:** Incremented in Firestore document field

### 7.3 Current Limitations
- Impressions/clicks tracked only in current session
- No historical data
- No analytics dashboard
- Statistics reset when document is recreated

---

## 8. AD CREATION FORM DETAILS

**File:** `/lib/widgets/alertdialogs/new_ad_dialog.dart`

**Class:** `CreateNewBannerDialogBox`

**Form Fields:**
1. **Media Type Dropdown**
   - Options: 'Image', 'Video'
   - Required before file selection

2. **File Picker**
   - Image: Uses `FileType.image`
   - Video: Uses `FileType.video`
   - Displays preview (image or video thumbnail)
   - Generates video thumbnail on selection

3. **Ad Title TextField**
   - Text input for ad title
   - Displayed in admin list

4. **Ad Link TextField**
   - Text input for destination URL/contact info
   - Format depends on ad type

5. **Ad Type Dropdown** (inferred from new_ad_dialog logic)
   - Options: 'whatsapp', 'instagram', 'jewtube', 'browser'
   - Determines how link is handled

**Upload Logic:**
- Validates form using `formKey`
- Shows loading state during upload
- Uploads to AWS: `database.uploadAdFileToAWS()`
- Creates Firestore document on success

---

## 9. DEPENDENCIES & PACKAGES

### 9.1 Flutter Packages Used
```yaml
carousel_slider: ^5.0.0          # Carousel widget
file_picker: ^10.1.2             # File selection
cached_network_image: -           # Image caching
url_launcher: -                  # URL opening
fluttertoast: -                  # Toast notifications
paginate_firestore: -            # Pagination for admin list
```

### 9.2 Firebase Services
```dart
CloudFirestore              # Document storage
FieldValue.increment()      # Atomic increment operations
DocumentReference.set()     # Document creation
DocumentReference.delete()  # Document deletion
DocumentReference.update()  # Field updates
```

### 9.3 Custom Services
```dart
FirestoreService            # Database operations
DynamicLinkService          # Deep link handling
```

---

## 10. INTEGRATION POINTS

### 10.1 Provider Setup (main.dart)
```dart
ChangeNotifierProvider(create: (_) => CarouselSliderViewModel())
```
- Registered at app level
- Available to all widgets via Consumer/Provider

### 10.2 Home Screen Integration
```dart
// In HomeScreen._refreshData()
await carouselProvider.getAllCarouselImages()

// In home.dart build()
Consumer<CarouselSliderViewModel>(
  builder: (_, carouselModel, __) => HomeSwiperAdsView(carouselModel)
)
```

### 10.3 Admin Panel Integration
```dart
// Navigated from drawer menu
Navigator.push(context, MaterialPageRoute(builder: (_) => AllAdsScreen()))
```

---

## 11. FIRESTORE QUERIES

### 11.1 Fetch Image Ads (Home Screen)
```javascript
db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')
  .where('isVideo', '==', false)
```

### 11.2 Fetch Video Ads (Admin Screen)
```javascript
db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')
  .where('isVideo', '==', true)
```

### 11.3 Admin List with Filters
```javascript
// Base query
query = db.collection('admin')
  .doc('0o0hODIuOSbrKjosaNaY')
  .collection('publicity')

// Applied filters:
if (selectedFilter == 'Image') {
  query = query.where('isVideo', '==', false)
} else if (selectedFilter == 'Video') {
  query = query.where('isVideo', '==', true)
}

// Applied ordering:
if (selectedOrderBy == 'Impressions') {
  query = query.orderBy('impressions', descending: true)
} else if (selectedOrderBy == 'Clicks') {
  query = query.orderBy('clicks', descending: true)
} else {
  query = query.orderBy('createdAt', descending: true)
}
```

---

## 12. MIGRATION CHECKLIST

### Phase 1: Database Setup
- [ ] Create `platform_ads` table in MySQL
- [ ] Create `ad_statistics` table (impressions/clicks tracking)
- [ ] Create migration files
- [ ] Set up Laravel model `PlatformAd`

### Phase 2: Laravel API Implementation
- [ ] Create `PlatformAdController`
- [ ] Implement CRUD endpoints
- [ ] Implement statistics endpoints
- [ ] Add image/video upload endpoints
- [ ] Set up AWS S3 integration in Laravel
- [ ] Create image/video serving endpoints

### Phase 3: Flutter API Integration
- [ ] Create `AdRepository`
- [ ] Update `CarouselSliderViewModel` to use API
- [ ] Create API service methods for ads
- [ ] Update image/video URLs to use Laravel endpoints

### Phase 4: Data Migration
- [ ] Export Firestore ads data
- [ ] Transform to MySQL format
- [ ] Migrate media files to Laravel storage
- [ ] Verify data integrity

### Phase 5: Testing & Cleanup
- [ ] Test home screen carousel
- [ ] Test admin panel functionality
- [ ] Test statistics tracking
- [ ] Delete Firestore collection
- [ ] Monitor logs for errors

---

## 13. KEY IMPLEMENTATION CONSIDERATIONS

### 13.1 Impression & Click Tracking
**Current:** Firestore FieldValue.increment()
**Future:** Could use dedicated statistics table with timestamps for better analytics

### 13.2 Ad Type Handling
**Must Preserve:** WhatsApp phone number format, Instagram username parsing, JewTube deep link handling

### 13.3 Media Storage
**Current:** AWS S3 with CloudFront CDN
**After Migration:** Laravel can serve via disk storage or continue using S3

### 13.4 Carousel Auto-Rotation
**Required:** 10-second interval with manual swipe support
**Must Maintain:** This behavior in new API response handling

### 13.5 Deduplication Logic
**Current:** In-memory lists (_countedImpressions, _countedClicks)
**Risk:** Session-based tracking only
**Future:** Could add timestamp-based tracking for better analytics

### 13.6 Admin Pagination
**Current:** PaginateFirestore with live updates
**Future:** Use API-based pagination (offset/limit or cursor-based)

---

## 14. FILE STRUCTURE REFERENCE

### Flutter Files Involved
```
lib/
├── core/
│   ├── enum/
│   │   └── ad_type.dart              [4 types: whatsapp, instagram, jewtube, browser]
│   ├── model/
│   │   └── ad_model.dart             [10 fields, Firestore serialization]
│   ├── services/
│   │   └── firestoreservice.dart     [3 ad methods, S3 upload]
│   └── viewmodels/
│       └── carousel_slider_view_model.dart  [8 methods, state management]
├── screens/
│   ├── home/
│   │   └── local_widgets/
│   │       └── home_swiper_ads_view.dart   [Carousel rendering, tracking]
│   └── ads/
│       └── ads_screen.dart           [Admin list, filters, pagination]
└── widgets/
    └── alertdialogs/
        └── new_ad_dialog.dart        [Ad creation form]
```

### Key Service Methods
- `FirestoreService.getAllAdsFromDB(isVideo)`
- `FirestoreService.deleteAd(adModel)`
- `FirestoreService.uploadAdFileToAWS(filePath, docID)`

---

## 15. SUMMARY

**Total Components:** 7 main files, 3 viewmodels, 1 service class  
**Main Widget:** `HomeSwiperAdsView` (carousel display)  
**Admin Screen:** `AllAdsScreen` (full management)  
**Data Source:** Firestore collection with 6+ fields  
**Statistics:** Impressions and clicks tracked and stored  
**Integration:** Provider pattern, used throughout app  

**Critical Path for Migration:**
1. Create Laravel database schema
2. Implement REST API endpoints
3. Migrate Firestore data to MySQL
4. Update Flutter to use API instead of Firestore
5. Remove Firestore dependency from ad system
