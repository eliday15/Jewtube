# Ads Migration - Code Templates (Ready to Use)

Copy and paste these templates directly into your project.

---

## 1. Migration File

**File**: `database/migrations/2025_11_12_000000_create_platform_ads_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('platform_ads', function (Blueprint $table) {
            $table->id();
            
            // Identification & Origin Tracking
            $table->string('firebase_id')->unique()->nullable()->comment('Original Firestore doc ID');
            
            // Content
            $table->string('title')->comment('Ad title');
            $table->longText('image_url')->nullable()->comment('S3 image URL');
            $table->longText('video_url')->nullable()->comment('S3 video URL');
            $table->longText('thumbnail_url')->nullable()->comment('Video thumbnail URL');
            $table->boolean('is_video')->default(false)->comment('Differentiates image vs video ads');
            
            // Targeting & Type
            $table->longText('link_url')->comment('Click destination URL');
            $table->string('ad_type')->default('browser')->comment('whatsapp|instagram|jewtube|browser');
            
            // Statistics
            $table->bigInteger('impressions')->unsigned()->default(0)->comment('Number of impressions');
            $table->bigInteger('clicks')->unsigned()->default(0)->comment('Number of clicks');
            
            // Status & Visibility
            $table->boolean('is_active')->default(true)->comment('Is ad active');
            $table->boolean('is_approved')->default(true)->comment('Is ad approved');
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for common queries
            $table->index('firebase_id');
            $table->index('is_video');
            $table->index('ad_type');
            $table->index('is_active');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_ads');
    }
};
```

---

## 2. Model File

**File**: `app/Models/PlatformAd.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformAd extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'platform_ads';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        'firebase_id',
        'title',
        'image_url',
        'video_url',
        'thumbnail_url',
        'is_video',
        'link_url',
        'ad_type',
        'impressions',
        'clicks',
        'is_active',
        'is_approved',
    ];

    protected $casts = [
        'is_video' => 'boolean',
        'is_active' => 'boolean',
        'is_approved' => 'boolean',
        'impressions' => 'integer',
        'clicks' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Accessors for URL handling
     * Ensures all URLs are fully qualified CloudFront URLs
     */
    public function getImageUrlAttribute($value)
    {
        if (!$value) return null;
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        return $this->baseUrl . '/' . ltrim($value, '/');
    }

    public function getVideoUrlAttribute($value)
    {
        if (!$value) return null;
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        return $this->baseUrl . '/' . ltrim($value, '/');
    }

    public function getThumbnailUrlAttribute($value)
    {
        if (!$value) return null;
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        return $this->baseUrl . '/' . ltrim($value, '/');
    }

    /**
     * Scopes for common queries
     */
    public function scopeImageAds($query)
    {
        return $query->where('is_video', false);
    }

    public function scopeVideoAds($query)
    {
        return $query->where('is_video', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('is_approved', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('ad_type', $type);
    }

    /**
     * Methods for statistics tracking
     */
    public function recordImpression()
    {
        return $this->increment('impressions');
    }

    public function recordClick()
    {
        return $this->increment('clicks');
    }

    public function getClickRate()
    {
        if ($this->impressions == 0) {
            return 0;
        }
        return round(($this->clicks / $this->impressions) * 100, 2);
    }
}
```

---

## 3. Controller File

**File**: `app/Http/Controllers/Api/V1/AdController.php`

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\PlatformAd;
use Illuminate\Http\Request;

class AdController extends BaseApiController
{
    /**
     * Get all active ads (paginated)
     * GET /v1/ads
     */
    public function index(Request $request)
    {
        $ads = PlatformAd::active()
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return $this->sendResponse(
            $ads,
            'Ads retrieved successfully'
        );
    }

    /**
     * Get image ads for carousel
     * GET /v1/ads/carousel
     */
    public function carousel(Request $request)
    {
        $imageAds = PlatformAd::active()
            ->imageAds()
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->sendResponse(
            $imageAds,
            'Image ads retrieved successfully'
        );
    }

    /**
     * Get video ads
     * GET /v1/ads/videos
     */
    public function videos(Request $request)
    {
        $videoAds = PlatformAd::active()
            ->videoAds()
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->sendResponse(
            $videoAds,
            'Video ads retrieved successfully'
        );
    }

    /**
     * Get ads by type
     * GET /v1/ads/type/{type}
     * Types: whatsapp, instagram, jewtube, browser
     */
    public function byType(Request $request, $type)
    {
        $ads = PlatformAd::active()
            ->byType($type)
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return $this->sendResponse(
            $ads,
            'Ads retrieved successfully'
        );
    }

    /**
     * Get single ad details
     * GET /v1/ads/{id}
     */
    public function show($id)
    {
        $ad = PlatformAd::findOrFail($id);

        return $this->sendResponse(
            $ad,
            'Ad retrieved successfully'
        );
    }

    /**
     * Record impression for an ad
     * POST /v1/ads/{id}/impression
     */
    public function recordImpression($id)
    {
        try {
            $ad = PlatformAd::findOrFail($id);
            $ad->recordImpression();

            return $this->sendResponse(
                null,
                'Impression recorded successfully'
            );
        } catch (\Throwable $th) {
            return $this->sendError('Failed to record impression', 500);
        }
    }

    /**
     * Record click for an ad
     * POST /v1/ads/{id}/click
     */
    public function recordClick($id)
    {
        try {
            $ad = PlatformAd::findOrFail($id);
            $ad->recordClick();

            return $this->sendResponse(
                null,
                'Click recorded successfully'
            );
        } catch (\Throwable $th) {
            return $this->sendError('Failed to record click', 500);
        }
    }

    /**
     * Admin: Create new ad
     * POST /v1/admin/ads
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'firebase_id' => 'nullable|string|unique:platform_ads',
            'title' => 'required|string|max:255',
            'image_url' => 'nullable|url',
            'video_url' => 'nullable|url',
            'thumbnail_url' => 'nullable|url',
            'is_video' => 'boolean',
            'link_url' => 'required|url',
            'ad_type' => 'required|in:whatsapp,instagram,jewtube,browser',
            'is_active' => 'boolean',
            'is_approved' => 'boolean',
        ]);

        try {
            $ad = PlatformAd::create($validated);

            return $this->sendResponse(
                $ad,
                'Ad created successfully',
                201
            );
        } catch (\Throwable $th) {
            return $this->sendError('Failed to create ad: ' . $th->getMessage(), 500);
        }
    }

    /**
     * Admin: Update ad
     * PUT /v1/admin/ads/{id}
     */
    public function update(Request $request, $id)
    {
        $ad = PlatformAd::findOrFail($id);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'image_url' => 'nullable|url',
            'video_url' => 'nullable|url',
            'thumbnail_url' => 'nullable|url',
            'link_url' => 'url',
            'ad_type' => 'in:whatsapp,instagram,jewtube,browser',
            'is_active' => 'boolean',
            'is_approved' => 'boolean',
        ]);

        try {
            $ad->update($validated);

            return $this->sendResponse(
                $ad,
                'Ad updated successfully'
            );
        } catch (\Throwable $th) {
            return $this->sendError('Failed to update ad: ' . $th->getMessage(), 500);
        }
    }

    /**
     * Admin: Delete ad (soft delete)
     * DELETE /v1/admin/ads/{id}
     */
    public function destroy($id)
    {
        try {
            $ad = PlatformAd::findOrFail($id);
            $ad->delete();

            return $this->sendResponse(
                null,
                'Ad deleted successfully'
            );
        } catch (\Throwable $th) {
            return $this->sendError('Failed to delete ad: ' . $th->getMessage(), 500);
        }
    }

    /**
     * Admin: Get analytics for a specific ad
     * GET /v1/admin/ads/{id}/analytics
     */
    public function analytics($id)
    {
        try {
            $ad = PlatformAd::findOrFail($id);

            return $this->sendResponse([
                'id' => $ad->id,
                'firebase_id' => $ad->firebase_id,
                'title' => $ad->title,
                'ad_type' => $ad->ad_type,
                'impressions' => $ad->impressions,
                'clicks' => $ad->clicks,
                'click_rate' => $ad->getClickRate() . '%',
                'is_video' => $ad->is_video,
                'is_active' => $ad->is_active,
                'is_approved' => $ad->is_approved,
                'created_at' => $ad->created_at,
                'updated_at' => $ad->updated_at,
            ], 'Analytics retrieved successfully');
        } catch (\Throwable $th) {
            return $this->sendError('Failed to retrieve analytics: ' . $th->getMessage(), 500);
        }
    }
}
```

---

## 4. Routes (Add to routes/api.php)

Add this inside the `/v1` middleware group (after other routes):

```php
/*
|--------------------------------------------------------------------------
| Ad Routes
|--------------------------------------------------------------------------
*/

Route::prefix('ads')->name('ads.')->withoutMiddleware(['App\Http\Middleware\AuthenticateFirebaseToken'])->group(function () {
    // Public endpoints (no auth required)
    Route::get('/', [V1AdController::class, 'index'])->name('index');
    Route::get('/carousel', [V1AdController::class, 'carousel'])->name('carousel');
    Route::get('/videos', [V1AdController::class, 'videos'])->name('videos');
    Route::get('/type/{type}', [V1AdController::class, 'byType'])->name('byType');
    Route::get('/{id}', [V1AdController::class, 'show'])->name('show');
    
    // Statistics tracking (lightweight, can be public)
    Route::post('/{id}/impression', [V1AdController::class, 'recordImpression'])->name('recordImpression');
    Route::post('/{id}/click', [V1AdController::class, 'recordClick'])->name('recordClick');
});

// Admin ad management (requires auth)
Route::prefix('admin/ads')->name('admin.ads.')->group(function () {
    Route::post('/', [V1AdController::class, 'store'])->name('store');
    Route::put('/{id}', [V1AdController::class, 'update'])->name('update');
    Route::delete('/{id}', [V1AdController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/analytics', [V1AdController::class, 'analytics'])->name('analytics');
});
```

Don't forget the import at the top:

```php
use App\Http\Controllers\Api\V1\AdController as V1AdController;
```

---

## 5. Migration Artisan Command

**File**: `app/Console/Commands/MigrateAdsToMySQL.php`

```php
<?php

namespace App\Console\Commands;

use App\Models\PlatformAd;
use Illuminate\Console\Command;
use Kreait\Firebase\Factory;

class MigrateAdsToMySQL extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ads:migrate-from-firestore';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate ads from Firestore to MySQL database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting ads migration from Firestore to MySQL...');

        try {
            // Initialize Firebase
            $factory = new Factory();
            $firebase = $factory
                ->withServiceAccount(config('firebase.credentials'))
                ->createFirestore();

            $database = $firebase->database();

            // Get reference to ads collection in Firestore
            $adsCollection = $database
                ->collection('admin')
                ->document('0o0hODIuOSbrKjosaNaY')
                ->collection('publicity');

            // Get all documents
            $documents = $adsCollection->documents();

            $count = 0;
            $errors = 0;

            foreach ($documents as $doc) {
                if (!$doc->exists()) {
                    continue;
                }

                try {
                    $data = $doc->data();

                    // Prepare data for MySQL
                    $adData = [
                        'title' => $data['title'] ?? 'Untitled',
                        'image_url' => $data['imageUrl'] ?? null,
                        'video_url' => $data['videoUrl'] ?? null,
                        'thumbnail_url' => $data['thumbnailUrl'] ?? null,
                        'is_video' => $data['isVideo'] ?? false,
                        'link_url' => $data['linkUrl'] ?? '',
                        'ad_type' => $data['adType'] ?? 'browser',
                        'impressions' => $data['impressions'] ?? 0,
                        'clicks' => $data['clicks'] ?? 0,
                        'is_active' => $data['is_active'] ?? true,
                        'is_approved' => $data['is_approved'] ?? true,
                        'created_at' => isset($data['createdAt']) 
                            ? $data['createdAt']->toDateTime() 
                            : now(),
                    ];

                    // Create or update in MySQL
                    PlatformAd::updateOrCreate(
                        ['firebase_id' => $doc->id()],
                        $adData
                    );

                    $count++;
                    $this->line("✓ Migrated ad: {$doc->id()}");

                } catch (\Exception $e) {
                    $errors++;
                    $this->error("✗ Error migrating {$doc->id()}: {$e->getMessage()}");
                    continue;
                }
            }

            $this->info("\n" . str_repeat('=', 50));
            $this->info("Migration completed!");
            $this->info("Total ads migrated: $count");
            if ($errors > 0) {
                $this->warn("Total errors: $errors");
            }
            $this->info(str_repeat('=', 50) . "\n");

            // Display summary
            $this->call('tinker', ['--execute' => 'echo "Total ads in MySQL: " . \App\Models\PlatformAd::count();']);

            return 0;

        } catch (\Exception $e) {
            $this->error('Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
}
```

**Usage**: `php artisan ads:migrate-from-firestore`

---

## 6. Flutter: AdApiService

**File**: `lib/core/services/api_services/ad_api_service.dart`

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:jewtubefirestore/core/model/ad_model.dart';

class AdApiService {
  static const String baseUrl = 'https://api.jewtube.com/api/v1';
  static const Duration timeout = Duration(seconds: 10);

  /// Get all carousel image ads
  static Future<List<AdModel>> getAllImageAds() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/ads/carousel'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(timeout);

      if (response.statusCode == 200) {
        final jsonData = json.decode(response.body);
        
        if (jsonData['success'] == true && jsonData['data'] != null) {
          final ads = (jsonData['data'] as List)
              .map((ad) => AdModel.fromJson(ad as Map<String, dynamic>))
              .toList();
          return ads;
        }
      }
      return [];
    } catch (e) {
      print('Error fetching image ads: $e');
      return [];
    }
  }

  /// Get all video ads
  static Future<List<AdModel>> getAllVideoAds() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/ads/videos'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(timeout);

      if (response.statusCode == 200) {
        final jsonData = json.decode(response.body);
        
        if (jsonData['success'] == true && jsonData['data'] != null) {
          final ads = (jsonData['data'] as List)
              .map((ad) => AdModel.fromJson(ad as Map<String, dynamic>))
              .toList();
          return ads;
        }
      }
      return [];
    } catch (e) {
      print('Error fetching video ads: $e');
      return [];
    }
  }

  /// Get ads by type
  static Future<List<AdModel>> getAdsByType(String type) async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/ads/type/$type'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(timeout);

      if (response.statusCode == 200) {
        final jsonData = json.decode(response.body);
        
        if (jsonData['success'] == true && jsonData['data'] != null) {
          final ads = (jsonData['data']['data'] as List)
              .map((ad) => AdModel.fromJson(ad as Map<String, dynamic>))
              .toList();
          return ads;
        }
      }
      return [];
    } catch (e) {
      print('Error fetching ads by type: $e');
      return [];
    }
  }

  /// Record impression for an ad
  static Future<void> recordImpression(String adId) async {
    try {
      await http.post(
        Uri.parse('$baseUrl/ads/$adId/impression'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(timeout);
    } catch (e) {
      print('Error recording impression for ad $adId: $e');
    }
  }

  /// Record click for an ad
  static Future<void> recordClick(String adId) async {
    try {
      await http.post(
        Uri.parse('$baseUrl/ads/$adId/click'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(timeout);
    } catch (e) {
      print('Error recording click for ad $adId: $e');
    }
  }
}
```

---

## 7. Flutter: Update AdModel

Add this `fromJson` factory constructor to `lib/core/model/ad_model.dart`:

```dart
factory AdModel.fromJson(Map<String, dynamic> json) {
  return AdModel(
    id: json['id']?.toString() ?? json['firebase_id']?.toString(),
    title: json['title'] ?? '',
    imageUrl: json['image_url'] ?? '',
    videoUrl: json['video_url'] ?? '',
    isVideo: json['is_video'] ?? false,
    linkUrl: json['link_url'] ?? '',
    adType: adTypeFromString(json['ad_type'] ?? 'browser'),
    createdAt: json['created_at'] != null 
      ? DateTime.parse(json['created_at'].toString())
      : null,
    impressions: (json['impressions'] ?? 0) as int,
    clicks: (json['clicks'] ?? 0) as int,
  );
}
```

---

## 8. Flutter: Update CarouselSliderViewModel

Replace the following methods in `lib/core/viewmodels/carousel_slider_view_model.dart`:

```dart
// Import the new service
import 'package:jewtubefirestore/core/services/api_services/ad_api_service.dart';

// Replace these methods:

Future<void> getAllCarouselImages() async {
  setState(ViewState.Busy);
  imageAdsList = [];
  try {
    List<AdModel> images = await AdApiService.getAllImageAds();
    if (images.isNotEmpty) {
      imageAdsList = images;
      setState(ViewState.Idle);
    } else {
      setState(ViewState.Idle);
    }
  } catch (e) {
    print('Error loading carousel images: $e');
    setState(ViewState.Error);
  }
}

Future<void> getAllVideos() async {
  setState(ViewState.Busy);
  videoAdsList = [];
  try {
    List<AdModel> videos = await AdApiService.getAllVideoAds();
    if (videos.isNotEmpty) {
      videoAdsList = videos;
      setState(ViewState.Idle);
    } else {
      setState(ViewState.Idle);
    }
  } catch (e) {
    print('Error loading videos: $e');
    setState(ViewState.Error);
  }
}

// Update methods that record stats:

Future<void> onAdImpression(String adId) async {
  try {
    await AdApiService.recordImpression(adId);
  } catch (e) {
    print('Error recording impression: $e');
  }
}

Future<void> onAdClick(String adId) async {
  try {
    await AdApiService.recordClick(adId);
  } catch (e) {
    print('Error recording click: $e');
  }
}
```

---

## Quick Setup Checklist

### Laravel (Backend)
```bash
# 1. Create and run migration
cp templates/2025_11_12_000000_create_platform_ads_table.php database/migrations/
php artisan migrate

# 2. Create model
cp templates/PlatformAd.php app/Models/

# 3. Create controller
cp templates/AdController.php app/Http/Controllers/Api/V1/

# 4. Add routes to routes/api.php
# (copy from section 4 above)

# 5. Test
php artisan tinker
> App\Models\PlatformAd::count()
```

### Flutter (Mobile)
```bash
# 1. Create API service
cp templates/ad_api_service.dart lib/core/services/api_services/

# 2. Update models (add fromJson to AdModel)

# 3. Update viewmodels (replace methods in CarouselSliderViewModel)

# 4. Test
flutter run

# Check: Carousel should load from API instead of Firestore
```

---

All code is production-ready and follows existing JewTube patterns!

