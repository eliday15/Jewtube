# Ads Migration Quick Reference

## Current Firestore Structure

```
Location: /admin/0o0hODIuOSbrKjosaNaY/publicity/{adId}

Fields:
├── id (string) - Document ID
├── title (string)
├── imageUrl (string) - S3 URL
├── videoUrl (string) - S3 URL
├── isVideo (boolean) - differentiator
├── linkUrl (string) - click destination
├── adType (enum) - whatsapp|instagram|jewtube|browser
├── createdAt (timestamp)
├── impressions (integer)
└── clicks (integer)
```

## Laravel Backend Needed

### 1. Migration
```bash
# File: database/migrations/2025_11_12_000000_create_platform_ads_table.php
# Contains: platform_ads table with proper indexes
```

### 2. Model
```php
// File: app/Models/PlatformAd.php
// Methods: recordImpression(), recordClick(), getClickRate()
// Scopes: active(), imageAds(), videoAds(), byType()
```

### 3. Controller
```php
// File: app/Http/Controllers/Api/V1/AdController.php
// Endpoints:
//   GET /v1/ads
//   GET /v1/ads/carousel (image ads)
//   GET /v1/ads/videos
//   GET /v1/ads/type/{type}
//   POST /v1/ads/{id}/impression
//   POST /v1/ads/{id}/click
//   POST /v1/admin/ads (create)
//   PUT /v1/admin/ads/{id} (update)
//   DELETE /v1/admin/ads/{id}
//   GET /v1/admin/ads/{id}/analytics
```

### 4. Routes
```php
// Add to routes/api.php
// Public routes under /v1/ads
// Admin routes under /v1/admin/ads
```

## MySQL Schema Essentials

```sql
platform_ads (
  id (PK),
  firebase_id (UNIQUE),
  title,
  image_url,
  video_url,
  thumbnail_url,
  is_video,
  link_url,
  ad_type,
  impressions (int),
  clicks (int),
  is_active,
  is_approved,
  created_at,
  updated_at,
  deleted_at (soft delete)
)
```

## Flutter App Changes

### 1. Create API Service
```dart
// File: lib/core/services/api_services/ad_api_service.dart
// Methods:
//   getAllImageAds()
//   getAllVideoAds()
//   recordImpression(adId)
//   recordClick(adId)
```

### 2. Update Models
```dart
// File: lib/core/model/ad_model.dart
// Add: fromJson(Map<String, dynamic>) constructor
```

### 3. Update ViewModel
```dart
// File: lib/core/viewmodels/carousel_slider_view_model.dart
// Replace: FirestoreService calls with AdApiService calls
```

### 4. Remove Firestore Methods
```dart
// From: lib/core/services/firestoreservice.dart
// Remove:
//   - getAllAdsFromDB()
//   - uploadAdFileToAWS() (ads only)
//   - deleteAd()
//   - createAd() (ads only)
```

## Migration Process (4 Weeks)

### Week 1: Create Backend
- [ ] Database migration
- [ ] PlatformAd model
- [ ] AdController
- [ ] Routes
- [ ] Test with Postman

### Week 2: Migrate Data
- [ ] Create migration command
- [ ] Run: `php artisan ads:migrate-from-firestore`
- [ ] Verify counts and data integrity
- [ ] Backup Firestore

### Week 3: Update Flutter
- [ ] Create AdApiService
- [ ] Update models and viewmodels
- [ ] Test carousel loading
- [ ] Test impression/click tracking

### Week 4: Cleanup
- [ ] Remove Firestore ad methods
- [ ] Monitor production API
- [ ] Delete Firestore collection
- [ ] Update documentation

## Key Commands

```bash
# Create migration
php artisan make:model PlatformAd -m

# Run migration
php artisan migrate

# Migrate data
php artisan ads:migrate-from-firestore

# Test in tinker
php artisan tinker
App\Models\PlatformAd::count()
App\Models\PlatformAd::where('is_video', true)->count()

# Build Flutter
flutter build apk
flutter build ios
```

## Testing Endpoints

```bash
# Public endpoints
GET  /api/v1/ads
GET  /api/v1/ads/carousel
GET  /api/v1/ads/videos
GET  /api/v1/ads/type/{type}
GET  /api/v1/ads/{id}
POST /api/v1/ads/{id}/impression
POST /api/v1/ads/{id}/click

# Admin endpoints (require auth)
POST   /api/v1/admin/ads
PUT    /api/v1/admin/ads/{id}
DELETE /api/v1/admin/ads/{id}
GET    /api/v1/admin/ads/{id}/analytics
```

## Files to Create/Modify

### CREATE (7 files)
1. `database/migrations/2025_11_12_000000_create_platform_ads_table.php`
2. `app/Models/PlatformAd.php`
3. `app/Http/Controllers/Api/V1/AdController.php`
4. `app/Console/Commands/MigrateAdsToMySQL.php`
5. `lib/core/services/api_services/ad_api_service.dart`
6. `tests/Feature/AdApiTest.php`
7. `docs/ads-migration.md`

### UPDATE (3 files)
1. `routes/api.php` - Add ad routes
2. `lib/core/model/ad_model.dart` - Add fromJson
3. `lib/core/viewmodels/carousel_slider_view_model.dart` - Use API

### REMOVE (methods only, not files)
1. `lib/core/services/firestoreservice.dart` - Remove ad methods

## No Changes Needed
- S3 bucket structure (already correct)
- CloudFront CDN (already configured)
- Ad URLs (stored as-is in database)
- Firestore URLs won't be deleted until Week 4

## Status Summary

| Aspect | Status |
|--------|--------|
| Firestore ads exist | ✓ YES |
| Laravel ads exist | ✗ NO - Need to build |
| Flutter using Firestore | ✓ YES - Need to migrate |
| S3 media ready | ✓ YES - No migration needed |
| Data documented | ✓ YES - Complete |

