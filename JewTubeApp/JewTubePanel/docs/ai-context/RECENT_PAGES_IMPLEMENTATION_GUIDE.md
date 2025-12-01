# Recent Channels & Recent Videos Pages - Implementation Guide

## Quick Summary

This guide provides step-by-step instructions for adding "Recent Channels" and "Recent Videos" pages to the JewTube admin panel, including sidebar integration, routes, controllers, and views.

---

## Implementation Steps

### Step 1: Update Sidebar Navigation

**File**: `resources/views/web/includes/sidebar.blade.php`

Add this section after the Content Management section (around line 92):

```blade
<!-- Recent Content Section -->
<div class="nav-section">
    <div class="nav-section-title">Monitoring</div>
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="{{ route('web.recent.channels') }}" 
               class="nav-link {{ request()->is('recent/channels*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-play-circle"></i></span>
                <span class="nav-text">Recent Channels</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('web.recent.videos') }}" 
               class="nav-link {{ request()->is('recent/videos*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-film"></i></span>
                <span class="nav-text">Recent Videos</span>
            </a>
        </li>
    </ul>
</div>
```

**Alternative**: Group as dropdown:

```blade
<!-- Recent Content Section -->
<div class="nav-section">
    <div class="nav-section-title">Monitoring</div>
    <ul class="nav-menu">
        <li class="nav-item nav-dropdown" id="recentActivityDropdown">
            <button class="nav-link nav-dropdown-toggle" onclick="toggleDropdown('recentActivityDropdown')">
                <span class="nav-icon"><i class="bi bi-clock-history"></i></span>
                <span class="nav-text">Recent Activity</span>
                <span class="nav-dropdown-icon"><i class="bi bi-chevron-down"></i></span>
            </button>
            <div class="nav-dropdown-menu">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="{{ route('web.recent.channels') }}" 
                           class="nav-link {{ request()->is('recent/channels*') ? 'active' : '' }}">
                            <span class="nav-icon"><i class="bi bi-play-circle"></i></span>
                            <span class="nav-text">Recent Channels</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('web.recent.videos') }}" 
                           class="nav-link {{ request()->is('recent/videos*') ? 'active' : '' }}">
                            <span class="nav-icon"><i class="bi bi-film"></i></span>
                            <span class="nav-text">Recent Videos</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
    </ul>
</div>
```

---

### Step 2: Add Routes

**File**: `routes/web.php`

Add this route group (around line 88, after notifications):

```php
/*
Recent Content routes
*/
Route::prefix('recent')->name('recent.')->group(function () {
    Route::get('/channels', [WebController::class, 'recentChannels'])->name('channels');
    Route::get('/videos', [WebController::class, 'recentVideos'])->name('videos');
});
```

---

### Step 3: Create Controller Methods

**File**: `app/Http/Controllers/Web/WebController.php`

Add these methods to the WebController class:

```php
/**
 * Show recently created channels
 */
public function recentChannels()
{
    // Get recent channels (adjust limit/order as needed)
    $recentChannels = Channel::orderBy('created_at', 'desc')
        ->limit(50)
        ->get();
    
    // Calculate stats
    $totalChannels = Channel::count();
    
    return view('web.recent.channels', [
        'channels' => $recentChannels,
        'totalChannels' => $totalChannels,
    ]);
}

/**
 * Show recently uploaded videos
 */
public function recentVideos()
{
    // Get recent videos (adjust limit/order as needed)
    $recentVideos = Video::orderBy('created_at', 'desc')
        ->limit(50)
        ->get();
    
    // Calculate stats
    $totalVideos = Video::count();
    
    return view('web.recent.videos', [
        'videos' => $recentVideos,
        'totalVideos' => $totalVideos,
    ]);
}
```

---

### Step 4: Create Views

#### 4a. Recent Channels View

**File**: `resources/views/web/recent/channels.blade.php`

```blade
@extends('layouts.admin')

@section('title', 'Recent Channels - JewTube Admin')
@section('page-title', 'Recent Channels')
@section('breadcrumb', 'Recent Channels')

@section('content')
<div class="row g-4">
    <!-- Stats Row -->
    <div class="col-12">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="stat-card-modern">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Channels</div>
                            <div class="stat-value">{{ number_format($totalChannels) }}</div>
                        </div>
                        <div class="stat-icon-wrapper primary">
                            <i class="bi bi-play-circle-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Channels Table -->
    <div class="col-12">
        <div class="modern-card">
            <div class="card-header-modern d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recently Created Channels</h5>
                <span class="badge bg-primary-subtle text-primary">{{ count($channels) }} channels</span>
            </div>
            <div class="card-body-modern p-0">
                @if(count($channels) > 0)
                    <div class="table-responsive">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Channel Name</th>
                                    <th>Description</th>
                                    <th>Created</th>
                                    <th>Videos</th>
                                    <th>Subscribers</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($channels as $channel)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="stat-icon-wrapper primary me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    <i class="bi bi-play-circle"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ Str::limit($channel->name ?? 'Unnamed', 30) }}</h6>
                                                    <small class="text-muted">ID: {{ Str::limit($channel->id ?? '', 20) }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="mb-0">{{ Str::limit($channel->description ?? 'No description', 50) }}</p>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $channel->created_at ? $channel->created_at->format('M d, Y') : 'N/A' }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info">
                                                {{ isset($channel->videos) ? count($channel->videos) : 0 }} videos
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success">
                                                {{ $channel->subscribers_count ?? 0 }} subs
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $channel->active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $channel->active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="/channel/{{ $channel->id }}" 
                                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body-modern text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3 mb-0">No channels created yet</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
```

#### 4b. Recent Videos View

**File**: `resources/views/web/recent/videos.blade.php`

```blade
@extends('layouts.admin')

@section('title', 'Recent Videos - JewTube Admin')
@section('page-title', 'Recent Videos')
@section('breadcrumb', 'Recent Videos')

@section('content')
<div class="row g-4">
    <!-- Stats Row -->
    <div class="col-12">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="stat-card-modern">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Videos</div>
                            <div class="stat-value">{{ number_format($totalVideos) }}</div>
                        </div>
                        <div class="stat-icon-wrapper success">
                            <i class="bi bi-film"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Videos Table -->
    <div class="col-12">
        <div class="modern-card">
            <div class="card-header-modern d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recently Uploaded Videos</h5>
                <span class="badge bg-primary-subtle text-primary">{{ count($videos) }} videos</span>
            </div>
            <div class="card-body-modern p-0">
                @if(count($videos) > 0)
                    <div class="table-responsive">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Video Title</th>
                                    <th>Channel</th>
                                    <th>Uploaded</th>
                                    <th>Views</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($videos as $video)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="stat-icon-wrapper success me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    <i class="bi bi-film"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ Str::limit($video->title ?? 'Untitled', 35) }}</h6>
                                                    <small class="text-muted">ID: {{ Str::limit($video->id ?? '', 20) }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info">
                                                {{ $video->channel_name ?? 'Unknown' }}
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $video->created_at ? $video->created_at->format('M d, Y') : 'N/A' }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ number_format($video->views ?? 0) }}</strong>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $video->duration ?? 'N/A' }}</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ isset($video->published) && $video->published ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                                                {{ isset($video->published) && $video->published ? 'Published' : 'Draft' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="/watch/{{ $video->id }}" 
                                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body-modern text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3 mb-0">No videos uploaded yet</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
```

---

## Folder Structure

After implementation, your directory structure should include:

```
resources/views/
├── layouts/
│   └── admin.blade.php
├── web/
│   ├── includes/
│   │   ├── sidebar.blade.php      (UPDATED)
│   │   └── topbar.blade.php
│   ├── recent/                     (NEW FOLDER)
│   │   ├── channels.blade.php     (NEW)
│   │   └── videos.blade.php       (NEW)
│   └── index.blade.php
```

---

## Testing Checklist

After implementing, test the following:

- [ ] Sidebar shows both "Recent Channels" and "Recent Videos" links
- [ ] Links are highlighted as "active" when viewing those pages
- [ ] Routes are accessible at `/recent/channels` and `/recent/videos`
- [ ] Pages display correctly with data from database
- [ ] Tables render properly with Bootstrap styling
- [ ] Responsive design works on mobile (768px)
- [ ] Sidebar collapse works correctly
- [ ] Badge counts display correct numbers
- [ ] No console JavaScript errors
- [ ] Active link styling is visible and clear

---

## Key Files to Modify/Create

| File | Action | Status |
|------|--------|--------|
| `resources/views/web/includes/sidebar.blade.php` | Add navigation items | Modify |
| `routes/web.php` | Add route group | Modify |
| `app/Http/Controllers/Web/WebController.php` | Add controller methods | Modify |
| `resources/views/web/recent/channels.blade.php` | Create view | Create |
| `resources/views/web/recent/videos.blade.php` | Create view | Create |

---

## Notes

1. **Model Assumptions**: Examples assume `Channel` and `Video` models exist. Adjust based on your actual model names.
2. **Relationships**: Ensure proper relationships exist (Channel hasMany Videos, etc.)
3. **Styling**: Views use existing CSS classes from `admin-dashboard.css`
4. **Icons**: All icons are from Bootstrap Icons CDN
5. **Timestamps**: `created_at` fields are assumed to exist in both models

---

## Troubleshooting

### Links Not Showing in Sidebar
- Clear browser cache
- Run `php artisan view:clear`
- Verify blade syntax is correct

### Active State Not Working
- Check `request()->is()` patterns match route paths
- Verify route names match in controller and sidebar

### Page Not Loading
- Check controller methods exist in WebController
- Verify route name matches `@section('content')` in view
- Check model references in controller

### Styling Issues
- Ensure admin.blade.php includes CSS files
- Check for typos in class names
- Verify Bootstrap Icons CDN is loaded

---

## Performance Notes

1. Use pagination for large datasets:
   ```php
   $recentChannels = Channel::orderBy('created_at', 'desc')
       ->paginate(15);
   ```

2. Add database indexes on `created_at` column for faster queries

3. Cache if data doesn't change frequently:
   ```php
   $channels = Cache::remember('recent.channels', 3600, function () {
       return Channel::orderBy('created_at', 'desc')->limit(50)->get();
   });
   ```

