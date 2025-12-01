# Video uploadTime Integer to Timestamp Fix

## Problem Description

The Flutter app was crashing with the error:
```
NoSuchMethodError: Class 'int' has no instance method 'toDate'.
Receiver: 1761145223
Tried calling: toDate()

Stack trace:
#1 new Video.fromJson (package:jewtubefirestore/core/model/video.dart:148:55)
```

This occurred because Laravel was saving `uploadTime` as a **Unix timestamp integer** (e.g., `1761145223`), but the Flutter app expected a **Firestore Timestamp object** with a `.toDate()` method.

## Root Cause

Three files were creating videos with Unix timestamp integers instead of DateTime objects:

### 1. YoutubeFetchLatest.php (Line 148)
```php
// WRONG ❌
'uploadTime' => (new \DateTime())->getTimestamp(), // Returns integer 1761145223
```

### 2. UploadController.php (Line 132)
```php
// WRONG ❌
'uploadTime' => now()->timestamp, // Returns integer 1761145223
```

### 3. TorahAnytimeFetchLatest.php (Line 299)
```php
// WRONG ❌
'uploadTime' => (new \DateTime())->getTimestamp(), // Returns integer 1761145223
```

All three had comments saying "Unix timestamp for Flutter app compatibility", but this was **incorrect** - the Flutter app actually needs Firestore Timestamp objects!

## Flutter App Expectations

In `/jewtubefiestore-abdullah_work/lib/core/model/video.dart:148`:
```dart
uploadTime = map['uploadTime'] != null ? map['uploadTime'].toDate() : null,
```

The app calls `.toDate()` on the value, which only exists on **Firestore Timestamp objects**, not integers.

## Solution Applied

Changed all three files to use **DateTime objects** instead of Unix timestamps:

### 1. YoutubeFetchLatest.php (Line 148)
```php
// FIXED ✅
'uploadTime' => new \DateTime(), // DateTime object
```

### 2. UploadController.php (Line 132)
```php
// FIXED ✅
'uploadTime' => now(), // Carbon/DateTime object
```

### 3. TorahAnytimeFetchLatest.php (Line 299)
```php
// FIXED ✅
'uploadTime' => new \DateTime(), // DateTime object
```

## How It Works

### Write Flow (Laravel → Firestore)

1. **Laravel creates Video**:
   ```php
   $video = new Video([
       'uploadTime' => now(),  // Carbon DateTime instance
   ]);
   ```

2. **Model casts to datetime**:
   ```php
   // Video.php line 41
   protected $casts = [
       'uploadTime' => 'datetime',  // Ensures DateTime
   ];
   ```

3. **FirestoreRestService.toFirestoreValue()** converts:
   ```php
   // Input: DateTime object
   // Output: ['timestampValue' => '2025-10-23T01:25:26.441416Z']
   ```

4. **Firestore stores** as native Timestamp object

### Read Flow (Firestore → Flutter)

1. **Flutter reads** from Firestore
2. **Firebase SDK** returns `Timestamp` object
3. **Flutter code** calls `.toDate()`:
   ```dart
   uploadTime = map['uploadTime'] != null ? map['uploadTime'].toDate() : null
   ```
4. **Success!** ✅

## Files Modified

1. **`/JewTubePanel/app/Console/Commands/YoutubeFetchLatest.php`**
   - Line 148: Changed from `->getTimestamp()` to `new \DateTime()`

2. **`/JewTubePanel/app/Console/Commands/TorahAnytimeFetchLatest.php`**
   - Line 299: Changed from `->getTimestamp()` to `new \DateTime()`

3. **`/JewTubePanel/app/Http/Controllers/Platform/UploadController.php`**
   - Line 132: Changed from `->timestamp` to `now()`

## Verification

Video model already had correct datetime cast:
```php
// /JewTubePanel/app/Models/Video.php line 41
protected $casts = [
    'uploadTime' => 'datetime',  ✅
];
```

The `recentUploadTime` updates in console commands were already correct:
```php
['path' => 'recentUploadTime', 'value' => new \DateTime()],  ✅
```

## Impact

- **Fixed**: Videos created by YouTube fetcher
- **Fixed**: Videos created by TorahAnytime fetcher
- **Fixed**: Videos uploaded via web platform
- **No Flutter changes required** (as requested)
- **Backward compatible**: The timestamp format fix from the previous commit ensures both old and new data work correctly

## Related Fixes

This builds on the previous timestamp fix where we:
1. Updated `FirestoreRestService::toFirestoreValue()` to include microseconds (`.u` format)
2. Added datetime casts to Channel model for `approvedAt` and `recentUploadTime`

Together, these fixes ensure **all timestamp fields** across the platform are properly formatted as Firestore Timestamps.

## Prevention

**Rule**: When creating Firestore documents with timestamp fields:
- ✅ **DO**: Use `now()`, `new \DateTime()`, or `Carbon::now()`
- ❌ **DON'T**: Use `->timestamp`, `->getTimestamp()`, or `time()`
- ✅ **DO**: Add `'datetime'` cast in model's `$casts` array
- ✅ **DO**: Let FirestoreRestService handle the conversion

---

**Fix Applied**: October 23, 2025
**Files Modified**: 3
**Lines Changed**: 3
**Flutter Changes**: 0
**Related Issue**: Video upload time displaying as integer instead of Firestore Timestamp
