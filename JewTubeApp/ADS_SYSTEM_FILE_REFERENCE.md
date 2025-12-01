# Ads/Publicity System - Complete File Reference with Absolute Paths

## Overview
This document contains absolute file paths for all files involved in the ads/publicity system for quick reference and migration planning.

---

## Flutter App Files (Absolute Paths)

### 1. Models (2 files)

#### Ad Model
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/ad_model.dart`
**Purpose**: Data class representing an advertisement
**Key Content**:
- AdModel class definition
- toMap() method
- fromDocSnapshot() factory
- copyWith() method

#### Ad Type Enum
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/enum/ad_type.dart`
**Purpose**: Ad type enumeration and conversion functions
**Key Content**:
- enum AdType { whatsapp, instagram, jewtube, browser }
- adTypeToString() function
- adTypeFromString() function

---

### 2. ViewModels (1 file)

#### Carousel Slider ViewModel
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/carousel_slider_view_model.dart`
**Purpose**: Main business logic for ads management
**Key Methods**:
- changeIndex(int index)
- getAllCarouselImages()
- getAllVideos()
- selectAdType(String? value)
- createAd() - lines 58-120
- incrementAdImpression(String adID) - lines 122-131
- incrementAdClick(String adID) - lines 133-142
- deleteAd() - lines 144-151
- applyFilter(String? filter)
- applyOrderBy(String? orderBy)
- getFilteredQuery() - lines 166-188

---

### 3. Services (2 files)

#### Firestore Service
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/firestoreservice.dart`
**Purpose**: Database operations for ads
**Key Methods Related to Ads**:
- deleteAd(AdModel adModel) - lines 324-332
- uploadAdFileToAWS() - lines 681-701
- getAllAdsFromDB({bool isVideo}) - lines 774-792

**Method Details**:
1. Line 324-332: `deleteAd()` - Deletes ad document from Firestore
2. Line 681-701: `uploadAdFileToAWS()` - Uploads ad media to S3
3. Line 774-792: `getAllAdsFromDB()` - Queries ads by type

#### API Service
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/api_service.dart`
**Purpose**: REST API calls (will need ad endpoints added)

---

### 4. Screens & UI Widgets (4 files)

#### Home Screen
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/home/home.dart`
**Purpose**: Main home screen with ad carousel
**Key Content**:
- Lines 36-75: initState() with startup logic
- Lines 69-74: handleStartUpLogic() - initializes ads
- Lines 110-124: _refreshData() - reloads ads (line 119)
- Lines 117-119: Calls carouselProvider.getAllCarouselImages()
- Lines 173-175: Consumer widget displaying HomeSwiperAdsView

#### Home Carousel Ads View
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/home/local_widgets/home_swiper_ads_view.dart`
**Purpose**: Ad carousel display and interaction tracking
**Key Content**:
- Lines 15-30: openWhatsApp() - WhatsApp link handler
- Lines 32-42: launchInstagram() - Instagram link handler
- Lines 44-50: HomeSwiperAdsView widget definition
- Lines 52-65: initState() - first impression tracking
- Lines 77-116: Ad item builder with click tracking
- Lines 118-134: Carousel options with page change listener
- Lines 139-155: Carousel indicators

**Statistics Tracking**:
- Line 61-63: Impression on load
- Line 127-129: Impression on page change
- Line 80-82: Click tracking

#### All Ads Screen
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/ads/ads_screen.dart`
**Purpose**: Admin screen for managing ads
**Key Content**:
- Lines 17-20: AllAdsScreen widget definition
- Lines 28-44: AppBar with title
- Lines 45-58: Floating action button (Add Ad)
- Lines 64-124: Filter and sort controls
- Lines 126-151: PaginateFirestore list
- Lines 160-227: AdListTile component showing ad details
- Line 221: Delete button with callback

**PaginateFirestore Configuration**:
- Line 131: PaginateFirestore widget
- Line 129: Gets filtered query from ViewModel
- Line 142: isLive: true (real-time updates)
- Line 145: itemsPerPage: 10

#### New Ad Dialog
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/alertdialogs/new_ad_dialog.dart`
**Purpose**: Dialog form for creating new ads
**Key Content**:
- Lines 16-22: CreateNewBannerDialogBox widget
- Lines 24-42: State initialization and disposal
- Lines 46-58: Build method with Consumer
- Lines 60-287: contentBox() - main dialog content
- Lines 75-94: Media type dropdown (Image/Video)
- Lines 208-211: Ad title input
- Lines 215-227: Ad type dropdown
- Lines 230-235: Ad link input
- Lines 307-330: addBanner() method with validation
- Line 318: Calls cSModel.createAd() to save

**Form Validation**:
- Line 309: formKey.currentState!.validate()
- Lines 310-314: File, ad type validation
- Lines 316-323: Upload and save

---

### 5. Navigation & Routing (2 files)

#### Drawer Widget
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/bottomnavbar/local_widgets/drawerwidget.dart`
**Purpose**: Admin menu with quick actions
**Key Content**:
- Lines 18-21: MyDrawer widget definition
- Lines 26: Check if user is admin (AppData.isAdmin)
- Lines 66-77: "ADD NEW AD/BANNER" ListTile
  - Line 68: Clears file picker
  - Line 72: Opens CreateNewBannerDialogBox
  - Line 76: Menu label

#### Router Configuration
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/router/router.dart`
**Purpose**: Navigation routing setup
**Note**: May need updates for admin panel links

---

### 6. Utilities (3 files)

#### Firebase Paths
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`
**Purpose**: Firestore collection and path definitions
**Key Content**:
- Lines 29-32: adsC definition
  ```dart
  static final adsC = db
      .collection('admin')
      .doc('0o0hODIuOSbrKjosaNaY')
      .collection('publicity');
  ```
- Lines 90-93: AWS URL generators
  ```dart
  static adImageUrl(String adId) => '$baseUrl/ads/avatar/$adId.png';
  static adVideoUrl(String adId) => '$baseUrl/ads/avatar/$adId.mp4';
  ```

#### App Data
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/appdata.dart`
**Purpose**: Global app constants
**Key Content**:
- Lines 99-104: Ad type list
  ```dart
  static List<String> adsTypeList = [
    'Whatsapp',
    'Instagram',
    'JewTube',
    'Browser'
  ];
  ```
- Line 31: isAdmin flag

#### Methods Utility
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/methods.dart`
**Purpose**: Helper methods (includes file/image handling)
**Used in**: new_ad_dialog.dart for file picking and thumbnail generation

---

## Localization Files (2 files)

#### English Localization
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/l10n/intl_en.arb`
**Key Strings**:
- Line 11: "add_new_ad_banner": "ADD NEW AD/BANNER"
- Line 61: "ad_type": "Ad Type"
- Line 50: "ads": "Ads"
- Line 60: "select_media_type": "Select Media Type"
- Line 29: "order_by": "Order By"

#### Spanish Localization
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/l10n/intl_es.arb`
**Key Strings**: Same keys with Spanish translations

---

## Generated Localization Files (2 files)

#### Generated Messages (English)
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/intl/messages_en.dart`
**Purpose**: Generated from intl_en.arb

#### Generated Messages (Spanish)
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/intl/messages_es.dart`
**Purpose**: Generated from intl_es.arb

#### Localization Delegate
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/l10n.dart`
**Purpose**: S() delegate for accessing localized strings

---

## Configuration Files

#### Main App Entry Point
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/main.dart`
**Purpose**: App initialization (sets accessKey, secretKey, baseUrl, bucketName)

#### Service Locator (Dependency Injection)
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/locator.dart`
**Purpose**: Provider registration and dependency setup

#### Pubspec (Package Definitions)
**Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/pubspec.yaml`
**Key Dependencies for Ads**:
- cloud_firestore
- carousel_slider
- paginate_firestore
- cached_network_image
- url_launcher
- file_picker
- aws_s3_upload

---

## Laravel Panel Files (To Be Created)

### Models to Create

#### Platform Ad Model
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformAd.php`
**Purpose**: Ad data model
**Should contain**:
- Fillable fields: title, image_url, video_url, is_video, link_url, ad_type, created_at
- Relationships: statisticcs() -> hasOne(PlatformAdStatistic)
- Methods: toArray(), display logic

#### Platform Ad Statistic Model
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformAdStatistic.php`
**Purpose**: Ad statistics tracking
**Should contain**:
- Fillable fields: ad_id, impressions, clicks, updated_at
- Relationships: ad() -> belongsTo(PlatformAd)

---

### Controllers to Create

#### Ad API Controller (V1)
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/AdController.php`
**Methods Needed**:
- index() - GET /api/v1/ads (with filters)
- store() - POST /api/v1/ads (create)
- show() - GET /api/v1/ads/{id}
- update() - PUT /api/v1/ads/{id}
- destroy() - DELETE /api/v1/ads/{id}
- incrementImpression() - PATCH /api/v1/ads/{id}/impression
- incrementClick() - PATCH /api/v1/ads/{id}/click

#### Ad Web Controller
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/AdController.php`
**Methods Needed**:
- index() - List all ads
- create() - Show create form
- store() - Save ad
- edit() - Show edit form
- update() - Update ad
- destroy() - Delete ad
- show() - Show ad details

---

### Migrations to Create

#### Create Ads Table Migration
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/[timestamp]_create_platform_ads_table.php`
**Table Structure**:
```sql
CREATE TABLE platform_ads (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL,
  image_url VARCHAR(500),
  video_url VARCHAR(500),
  is_video BOOLEAN DEFAULT FALSE,
  link_url VARCHAR(500),
  ad_type VARCHAR(50),  -- 'whatsapp', 'instagram', 'jewtube', 'browser'
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  INDEXES: (is_video, created_at)
)
```

#### Create Ad Statistics Table Migration
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/[timestamp]_create_platform_ad_statistics_table.php`
**Table Structure**:
```sql
CREATE TABLE platform_ad_statistics (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  ad_id BIGINT NOT NULL FOREIGN KEY,
  impressions INT DEFAULT 0,
  clicks INT DEFAULT 0,
  updated_at TIMESTAMP,
  INDEXES: (ad_id, impressions, clicks)
)
```

---

### Views to Create

#### Ads List View
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/ads/index.blade.php`
**Content**: Table with all ads, filters, sort, create/edit/delete buttons

#### Create Ad Form View
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/ads/create.blade.php`
**Content**: Form for creating new ad (similar to Flutter dialog)

#### Edit Ad Form View
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/ads/edit.blade.php`
**Content**: Form for editing existing ad

#### Ad Details View
**Suggested Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/ads/show.blade.php`
**Content**: Single ad details with statistics

---

### Route Configurations

#### API Routes File
**Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/api.php`
**Routes to Add**:
```php
Route::prefix('v1')->group(function () {
    Route::apiResource('ads', AdController::class);
    Route::patch('ads/{id}/impression', [AdController::class, 'incrementImpression']);
    Route::patch('ads/{id}/click', [AdController::class, 'incrementClick']);
});
```

#### Web Routes File
**Path**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php`
**Routes to Add**:
```php
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('ads', AdController::class);
    Route::post('ads/upload-media', [AdController::class, 'uploadMedia']);
});
```

---

## Summary Table

| Component | File Path | Type | Status |
|-----------|-----------|------|--------|
| Ad Model | `lib/core/model/ad_model.dart` | Model | Exists |
| Ad Type Enum | `lib/core/enum/ad_type.dart` | Enum | Exists |
| ViewModel | `lib/core/viewmodels/carousel_slider_view_model.dart` | Logic | Exists |
| Firestore Service | `lib/core/services/firestoreservice.dart` | Service | Exists (remove) |
| Home Screen | `lib/screens/home/home.dart` | Screen | Exists (update) |
| Carousel View | `lib/screens/home/local_widgets/home_swiper_ads_view.dart` | Widget | Exists (update) |
| Ads Screen | `lib/screens/ads/ads_screen.dart` | Screen | Exists (update) |
| New Ad Dialog | `lib/widgets/alertdialogs/new_ad_dialog.dart` | Dialog | Exists (update) |
| Drawer | `lib/screens/bottomnavbar/local_widgets/drawerwidget.dart` | Widget | Exists (update) |
| Firebase Paths | `lib/utils/firebasepath.dart` | Utility | Exists (remove) |
| App Data | `lib/utils/appdata.dart` | Utility | Exists (keep) |
| Localization EN | `lib/l10n/intl_en.arb` | i18n | Exists (keep) |
| Localization ES | `lib/l10n/intl_es.arb` | i18n | Exists (keep) |
| Ad API Controller | `app/Http/Controllers/Api/V1/AdController.php` | Controller | TODO |
| Ad Web Controller | `app/Http/Controllers/Web/AdController.php` | Controller | TODO |
| Platform Ad Model | `app/Models/PlatformAd.php` | Model | TODO |
| Ad Stats Model | `app/Models/PlatformAdStatistic.php` | Model | TODO |
| Ads Table Migration | `database/migrations/[date]_create_platform_ads_table.php` | Migration | TODO |
| Stats Table Migration | `database/migrations/[date]_create_platform_ad_statistics_table.php` | Migration | TODO |
| Ads List View | `resources/views/web/ads/index.blade.php` | View | TODO |
| Create Ad View | `resources/views/web/ads/create.blade.php` | View | TODO |
| Edit Ad View | `resources/views/web/ads/edit.blade.php` | View | TODO |
| Show Ad View | `resources/views/web/ads/show.blade.php` | View | TODO |

---

## Quick Copy-Paste Paths

### All Flutter Files
```
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/ad_model.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/enum/ad_type.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/carousel_slider_view_model.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/firestoreservice.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/home/home.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/home/local_widgets/home_swiper_ads_view.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/ads/ads_screen.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/alertdialogs/new_ad_dialog.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/bottomnavbar/local_widgets/drawerwidget.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/router/router.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/appdata.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/methods.dart
```

### All Localization Files
```
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/l10n/intl_en.arb
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/l10n/intl_es.arb
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/intl/messages_en.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/intl/messages_es.dart
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/generated/l10n.dart
```

### Laravel Root
```
/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/
```

