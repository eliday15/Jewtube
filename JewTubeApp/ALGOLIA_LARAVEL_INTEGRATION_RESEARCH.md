# Algolia Integration Research for JewTube Laravel Panel

**Date:** November 4, 2025
**Status:** Pre-Implementation Research
**Objective:** Implement Algolia search with suggestions for the JewTube Laravel Admin Panel

---

## Executive Summary

The JewTube project already uses Algolia for search in the Flutter mobile application (custom implementation with a local Algolia package). The Laravel admin panel currently implements basic database search. This document outlines what needs to be done to integrate Algolia search with suggestions into the Laravel panel.

---

## Current State Analysis

### Existing Search Implementation

**Location:** `/JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

**Current Implementation:**
- Database-level MySQL search using LIKE operator
- Searches across PlatformVideo and PlatformChannel models
- Supports pagination with 12 items per page
- Caches results for 3 minutes
- Search fields: `title`, `description`, `channel_name`
- Ordering by relevance (title match first) then by view count
- No autocomplete or suggestions

**Key Features:**
- View: `/JewTubePanel/resources/views/platform/search.blade.php`
- Route: `/search` (GET) - accepts `q` query parameter
- AJAX support for infinite scroll
- Respects `is_public` and `is_approved` flags

### Models Used in Search

**1. PlatformVideo Model**
- File: `/JewTubePanel/app/Models/PlatformVideo.php`
- Searchable fields:
  - `video_title` (primary search field)
  - `description`
  - Relationship: `channel_name` (through relationship)
- Indexing candidates: title, description, view_count, upload_time
- Metadata: channel_id, category_id, is_public, is_approved

**2. PlatformChannel Model**
- File: `/JewTubePanel/app/Models/PlatformChannel.php`
- Searchable fields:
  - `channel_name` (primary)
  - `description`
  - `firebase_id`
- Indexing candidates: channel_name, description, subscriber_count, status
- Metadata: owner_id, is_verified, status (approved/pending/rejected)

### Database Configuration

**Connection:** MySQL
**Relevant Filenames:**
- `.env` - stores database credentials
- `config/database.php` - database configuration

**Important Note:** The application also uses Firebase Firestore for some models (Video, Channel, Category) but the search is currently done on MySQL tables (PlatformVideo, PlatformChannel which are different from Firebase models).

---

## Package Dependencies Analysis

### Installed Packages
From `/JewTubePanel/composer.json`:

**Current packages:**
```json
{
  "kreait/firebase-php": "^7.22",
  "kreait/laravel-firebase": "^6.1",
  "laravel/framework": "^11.9",
  "laravel/sanctum": "^4.0",
  "league/flysystem-aws-s3-v3": "^3.0",
  "php-ffmpeg/php-ffmpeg": "^1.3",
  "stripe/stripe-php": "^16.4"
}
```

**Missing for Algolia:**
- `laravel/scout` - NOT installed
- `algolia/algoliasearch-client-php` - NOT installed

### Flutter App Algolia Setup (Reference)

The Flutter app uses:
- Custom local Algolia package: `../algolia` (path dependency)
- Integration appears to be custom implementation, not standard Algolia SDK

---

## Implementation Roadmap

### Phase 1: Installation & Setup

**Required Packages:**
1. **Laravel Scout** - Search/pagination layer for Laravel
   ```bash
   composer require laravel/scout
   ```
   - Official Laravel package for full-text search
   - Provides searchable trait for models
   - Driver-based architecture (supports multiple search engines)

2. **Algolia PHP Client** - Algolia's official PHP SDK
   ```bash
   composer require algolia/algoliasearch-client-php
   ```
   - Direct integration with Algolia API
   - Handles indexing and querying
   - Version: ^2.0 or ^3.0

**Alternative Single Package:**
- `algolia/scout-extended` - Extended Scout driver with additional features
  ```bash
  composer require algolia/scout-extended
  ```

### Phase 2: Configuration

**Config Files to Create/Update:**
1. `config/scout.php` - Scout configuration
2. `.env` - Environment variables for Algolia credentials
3. ServiceProvider registration

**Environment Variables Needed:**
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_app_secret
```

### Phase 3: Model Updates

**Models to Implement Searchable Trait:**
1. `PlatformVideo`
   - Use `Searchable` trait
   - Define `toSearchableArray()` method
   - Index fields: title, description, video_url, channel_name, view_count
   - Filterable attributes: is_public, is_approved, channel_id, category_id
   - Searchable attributes: title, description, channel_name

2. `PlatformChannel`
   - Use `Searchable` trait
   - Define `toSearchableArray()` method
   - Index fields: channel_name, description, subscriber_count, is_verified
   - Filterable attributes: status, is_verified, owner_id
   - Searchable attributes: channel_name, description

### Phase 4: Controller & Route Updates

**SearchController Enhancements:**
1. Replace database LIKE queries with Algolia search
2. Add suggestion/autocomplete endpoint
3. Implement faceted search (optional)
4. Update pagination to use Algolia results

**New Endpoints Needed:**
- `GET /search` - Main search (existing, update implementation)
- `GET /search/suggestions?q=term` - Autocomplete suggestions (NEW)
- Optional: `GET /search/api/autocomplete` - AJAX endpoint for frontend

### Phase 5: Frontend Integration

**Current Search Form:**
- Location: `resources/views/platform/layouts/app.blade.php` (assumed)
- Needs update to support autocomplete

**View Files to Update:**
1. Search bar component - add autocomplete suggestions
2. `search.blade.php` - display Algolia results
3. JavaScript for autocomplete UI

---

## Algolia Index Configuration

### Index Structure

**Index: `platform_videos`**
```json
{
  "name": "platform_videos",
  "searchableAttributes": [
    "video_title",
    "description",
    "channel_name"
  ],
  "attributesForFaceting": [
    "channel_id",
    "category_id",
    "is_public",
    "is_approved"
  ],
  "rankingAndSorting": {
    "ranking": [
      "typo",
      "geo",
      "words",
      "filters",
      "proximity",
      "attribute",
      "exact",
      "custom"
    ],
    "customRanking": [
      "desc(view_count)",
      "desc(upload_time)"
    ]
  }
}
```

**Index: `platform_channels`**
```json
{
  "name": "platform_channels",
  "searchableAttributes": [
    "channel_name",
    "description"
  ],
  "attributesForFaceting": [
    "status",
    "is_verified",
    "owner_id"
  ],
  "rankingAndSorting": {
    "customRanking": [
      "desc(subscriber_count)"
    ]
  }
}
```

---

## Code Examples & Patterns

### Example 1: Model Implementation (PlatformVideo)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class PlatformVideo extends Model
{
    use Searchable;

    // ... existing code ...

    /**
     * Get the indexable data array for the model.
     */
    public function toSearchableArray()
    {
        return [
            'id' => $this->id,
            'firebase_id' => $this->firebase_id,
            'video_title' => $this->video_title,
            'description' => $this->description,
            'channel_name' => $this->channel ? $this->channel->channel_name : '',
            'channel_id' => $this->channel_id,
            'category_id' => $this->category_id,
            'view_count' => $this->view_count,
            'upload_time' => $this->upload_time?->timestamp,
            'is_public' => $this->is_public,
            'is_approved' => $this->is_approved,
            'thumbnail_url' => $this->getThumbnailUrl(),
        ];
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable()
    {
        return $this->is_public && $this->is_approved;
    }
}
```

### Example 2: Controller Implementation

```php
<?php

namespace App\Http\Controllers\Platform;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('q', '');
        $page = $request->get('page', 1);
        $perPage = 12;

        if (empty($query)) {
            return view('platform.search', [
                'query' => '',
                'results' => collect(),
            ]);
        }

        try {
            // Search using Algolia through Scout
            $results = PlatformVideo::search($query)
                ->where('is_public', true)
                ->where('is_approved', true)
                ->paginate($perPage, 'page', $page);

            if ($request->ajax()) {
                return view('platform.partials.video-list', [
                    'videos' => $results
                ])->render();
            }

            return view('platform.search', [
                'query' => $query,
                'results' => $results,
            ]);
        } catch (\Exception $e) {
            \Log::error('Search error: ' . $e->getMessage());
            return view('platform.search', [
                'query' => $query,
                'results' => collect(),
            ]);
        }
    }

    /**
     * Suggestions/autocomplete endpoint
     */
    public function suggestions(Request $request)
    {
        $query = $request->get('q', '');

        if (empty($query) || strlen($query) < 2) {
            return response()->json(['suggestions' => []]);
        }

        try {
            $videos = PlatformVideo::search($query)
                ->where('is_public', true)
                ->where('is_approved', true)
                ->take(5)
                ->get();

            $suggestions = $videos->map(fn($video) => [
                'text' => $video->video_title,
                'type' => 'video',
                'url' => route('platform.search', ['q' => $video->video_title])
            ])->values();

            return response()->json(['suggestions' => $suggestions]);
        } catch (\Exception $e) {
            return response()->json(['suggestions' => []]);
        }
    }
}
```

### Example 3: Commands for Index Management

```php
<?php

namespace App\Console\Commands;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use Illuminate\Console\Command;

class IndexAlgolia extends Command
{
    protected $signature = 'algolia:index';
    protected $description = 'Index all searchable models in Algolia';

    public function handle()
    {
        $this->info('Indexing PlatformVideos...');
        PlatformVideo::makeSearchable();
        
        $this->info('Indexing PlatformChannels...');
        PlatformChannel::makeSearchable();
        
        $this->info('Algolia indexing completed!');
    }
}
```

---

## Algolia Account Requirements

### Setup Steps
1. Create Algolia account at https://www.algolia.com/
2. Create new application
3. Generate API keys:
   - **Search-Only API Key** - for frontend searches
   - **Admin API Key** - for backend indexing (keep secret)
4. Copy credentials to `.env`

### Estimated Costs
- **Free Tier:** Up to 10,000 records and 100,000 operations/month
- **Current Data:** ~10,000 videos × 2 indexes = manageable
- **Pricing:** Starts at $0 for hobby tier

---

## Testing & Validation

### Unit Tests to Create
1. Test model `toSearchableArray()` method
2. Test search filtering by `is_public` and `is_approved`
3. Test suggestions endpoint
4. Test pagination

### Manual Testing
1. Index data: `php artisan scout:import "App\Models\PlatformVideo"`
2. Search test queries
3. Verify suggestions appear
4. Test filtering

---

## Performance Considerations

### Current vs Algolia
| Metric | MySQL LIKE | Algolia |
|--------|-----------|---------|
| Response Time | 200-500ms | <100ms |
| Scalability | Limited | Excellent |
| Typo Tolerance | No | Yes |
| Suggestions | No | Yes |
| Faceting | Manual | Built-in |
| Cost | Free | Paid (free tier available) |

### Optimization Tips
1. Use `shouldBeSearchable()` to exclude unpublished content
2. Implement queue for bulk indexing
3. Cache results on frontend (5-10 seconds)
4. Use rate limiting on suggestion endpoint

---

## Migration Strategy

### Step 1: Install & Configure
- Install packages
- Add Algolia credentials to `.env`
- Publish Scout configuration

### Step 2: Update Models
- Add `Searchable` trait to PlatformVideo and PlatformChannel
- Define `toSearchableArray()` and `shouldBeSearchable()`
- Create/update relationships if needed

### Step 3: Index Data
- Run: `php artisan scout:import "App\Models\PlatformVideo"`
- Run: `php artisan scout:import "App\Models\PlatformChannel"`
- Verify indexes in Algolia dashboard

### Step 4: Update Controller
- Replace database queries with Scout queries
- Add suggestions endpoint
- Test all functionality

### Step 5: Update Frontend
- Add autocomplete JavaScript
- Update search form
- Test user experience

### Step 6: Monitor & Optimize
- Monitor query performance
- Check indexing queue
- Adjust ranking settings if needed

---

## Potential Challenges & Solutions

### Challenge 1: Firebase vs MySQL Models
**Problem:** Some models use Firebase, others use MySQL
**Solution:** Only index MySQL-based models (PlatformVideo, PlatformChannel). Firebase models can be indexed separately if needed.

### Challenge 2: Real-time Sync
**Problem:** New videos/channels should appear in search immediately
**Solution:** Scout automatically queues updates. Configure queue driver in `.env` (use `database` for simplicity).

### Challenge 3: Filtering Logic
**Problem:** Need to filter by `is_public`, `is_approved`, `category_id`, etc.
**Solution:** Use Algolia's faceted search with filters in Scout query.

### Challenge 4: Pagination with Algolia
**Problem:** Algolia has different pagination model
**Solution:** Use Scout's built-in pagination which handles Algolia pagination transparently.

### Challenge 5: Cost Management
**Problem:** Algolia is paid service
**Solution:** Start with free tier, monitor usage, upgrade when needed.

---

## Related Files & Dependencies

### Critical Files to Modify
1. `composer.json` - Add packages
2. `app/Models/PlatformVideo.php` - Add Searchable trait
3. `app/Models/PlatformChannel.php` - Add Searchable trait
4. `app/Http/Controllers/Platform/SearchController.php` - Update search logic
5. `routes/web.php` - Add suggestions route
6. `config/scout.php` - Scout configuration (create new)
7. `.env` - Add Algolia credentials
8. Frontend search form - Add autocomplete

### Optional Enhancements
1. `app/Console/Commands/IndexAlgolia.php` - Custom indexing command
2. `database/migrations/*.php` - Add columns for Algolia if needed
3. `resources/js/search.js` - Frontend autocomplete implementation

---

## Next Steps

1. **Confirm Requirements** - Verify exact search behavior needed
2. **Get Algolia Credentials** - Set up Algolia account
3. **Install Packages** - Run composer require
4. **Create Configuration** - Publish and configure Scout
5. **Implement Models** - Add Searchable trait and mapping
6. **Build Controller Logic** - Update SearchController
7. **Add Frontend** - Implement autocomplete UI
8. **Test & Deploy** - Comprehensive testing before production

---

## References

- **Laravel Scout Documentation:** https://laravel.com/docs/11.x/scout
- **Algolia PHP SDK:** https://github.com/algolia/algoliasearch-client-php
- **Algolia Scout Extended:** https://github.com/algolia/scout-extended
- **Algolia Dashboard:** https://dashboard.algolia.com/

---

**Document Status:** READY FOR REVIEW
**Last Updated:** November 4, 2025
