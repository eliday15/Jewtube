# Platform Routes - Critical Fix Required

## Issue Summary

**Status:** 🔴 CRITICAL BUG - Will cause 500 error
**Affected Pages:** Video watch page when clicking channel link
**Priority:** HIGH - Must fix before testing/deployment

---

## The Problem

The video watch page (`resources/views/platform/watch.blade.php`) references a route that doesn't exist:

**Referenced in view (line 78):**
```blade
<a href="{{ route('platform.channel.show', $channel->id ?? $video->getChannelId()) }}">
```

**Route that exists:**
```
platform.channel
```

**Route that is referenced (doesn't exist):**
```
platform.channel.show
```

This will throw a `RouteNotFoundException` when users try to click on the channel name/avatar from a video page.

---

## The Fix

You have two options:

### Option 1: Update the View (RECOMMENDED)

**File:** `/resources/views/platform/watch.blade.php`
**Line:** 78

**Change from:**
```blade
<a href="{{ route('platform.channel.show', $channel->id ?? $video->getChannelId()) }}">
```

**Change to:**
```blade
<a href="{{ route('platform.channel', $channel->id ?? $video->getChannelId()) }}">
```

**Pros:**
- Simpler fix
- Maintains consistency with existing route naming
- No risk of breaking other parts of the system

---

### Option 2: Update the Route (Alternative)

**File:** `/routes/web.php`
**Line:** 118

**Change from:**
```php
Route::get('/channel/{id}', [App\Http\Controllers\Platform\ChannelController::class, 'show'])->name('channel');
```

**Change to:**
```php
Route::get('/channel/{id}', [App\Http\Controllers\Platform\ChannelController::class, 'show'])->name('channel.show');
```

**Pros:**
- More semantic naming (follows Laravel conventions with resource.action pattern)

**Cons:**
- Need to search for and update ANY other references to `route('platform.channel')` in the codebase

---

## Recommended Action

**Use Option 1** - Just update the view file.

The route name `platform.channel` is already in use throughout the codebase and follows the established naming pattern for this project where simple resource routes don't include `.show` suffix.

---

## How to Test the Fix

1. Apply the fix (Option 1 recommended)
2. Start the Laravel server: `php artisan serve --port=8081`
3. Visit a video page: `http://localhost:8081/watch/{video_id}`
4. Click on the channel name or avatar
5. Should navigate to channel page without error

---

## Additional Issue Found (Minor)

**File:** `app/Http/Controllers/Platform/CommentController.php`
**Line:** 14

**Problem:** Using wrong auth guard

**Current:**
```php
if (!Auth::check()) {
```

**Should be:**
```php
if (!Auth::guard('platform')->check()) {
```

**Impact:** Low (comment functionality is placeholder anyway, but should be corrected for consistency)

---

## All Platform Routes (29 total)

Verified all routes are correctly mapped to existing controller methods:

```
GET       /                              → platform.home
GET       /auth/login                    → platform.auth.login
POST      /auth/login                    → (unnamed)
POST      /auth/logout                   → platform.auth.logout
GET       /auth/register                 → platform.auth.register
GET       /auth/user                     → platform.auth.user
GET       /category/{id}                 → platform.category.show
GET       /channel/{id}                  → platform.channel ⚠️ (referenced as .show in view)
POST      /comment                       → platform.comment.store
DELETE    /comment/{id}                  → platform.comment.destroy
POST      /dislike/{videoId}             → platform.dislike
POST      /like/{videoId}                → platform.like
GET       /profile                       → platform.profile
PUT       /profile                       → platform.profile.update
DELETE    /profile                       → platform.profile.delete
GET       /profile/channel               → platform.profile.channel
POST      /profile/channel               → platform.profile.channel.create
PUT       /profile/channel               → platform.profile.channel.update
GET       /profile/edit                  → platform.profile.edit
GET       /profile/videos                → platform.profile.videos
GET       /search                        → platform.search
POST      /subscribe/{channelId}         → platform.subscribe
GET       /subscriptions                 → platform.subscriptions
GET       /trending                      → platform.trending
POST      /unsubscribe/{channelId}       → platform.unsubscribe
GET       /upload                        → platform.upload
POST      /upload                        → platform.upload.store
DELETE    /videos/{id}                   → platform.videos.delete
GET       /watch/{id}                    → platform.watch
```

✅ All other routes verified and working correctly!
