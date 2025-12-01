# START HERE - Architecture Patterns Documentation

**Created**: November 16, 2025

This is your starting point for understanding how to migrate from `database.method()` calls to the REST API architecture.

---

## What You Just Received

A complete set of 6 documentation files covering the architecture patterns established during the Firebase-to-MySQL migration:

1. **ARCHITECTURE_MIGRATION_PATTERNS.md** - Comprehensive guide (read first for understanding)
2. **MIGRATION_CODE_TEMPLATES.md** - 10 copy-paste code templates
3. **QUICK_MIGRATION_REFERENCE.md** - Fast lookup for common patterns
4. **REAL_EXAMPLES_FROM_MIGRATION.md** - Real code from actual files
5. **MIGRATION_PATTERNS_SUMMARY.md** - Navigation guide for all docs
6. **ARCHITECTURE_PATTERNS_INDEX.md** - Complete index

---

## 5-Minute Quick Start

### The Pattern You Need to Know

Every `database.method()` replacement follows 4 steps:

```
Step 1: Check Repository Interface
        ↓
Step 2: Implement in Repository
        ↓
Step 3: Inject in ViewModel Constructor
        ↓
Step 4: Call from ViewModel
```

### Replace This Pattern

**Before (Firebase)**:
```dart
final video = await database.getVideo(videoId);
```

**After (REST API)**:
```dart
// In ViewModel constructor
final IVideoRepository _videoRepository;
HomeViewModel(this._videoRepository);

// In ViewModel method
final video = await _videoRepository.getVideoById(videoId);
try {
  // Success
} on ApiException catch (e) {
  Methods.showSnackbar(context, message: 'Error: ${e.message}');
}
```

### The Architecture (Simple Version)

```
UI Screen
    ↓
ViewModel (state management)
    ↓
Repository Interface (what data?)
    ↓
Repository Implementation (how to get it?)
    ↓
API Service (HTTP client)
    ↓
Laravel REST API
```

---

## Where to Start

### Option A: I want to understand everything (30 minutes)

1. Read this file (5 min)
2. Read **ARCHITECTURE_MIGRATION_PATTERNS.md** (25 min)
3. Skim **REAL_EXAMPLES_FROM_MIGRATION.md** (10 min)

### Option B: I need to implement something now (10 minutes)

1. Read this file (5 min)
2. Find your task in **QUICK_MIGRATION_REFERENCE.md** (5 min)
3. Use code from **MIGRATION_CODE_TEMPLATES.md** or **REAL_EXAMPLES_FROM_MIGRATION.md**

### Option C: I'm implementing a complex feature (20 minutes)

1. Read **ARCHITECTURE_MIGRATION_PATTERNS.md** - relevant sections (15 min)
2. Look for similar example in **REAL_EXAMPLES_FROM_MIGRATION.md** (5 min)
3. Use **MIGRATION_CODE_TEMPLATES.md** for structure

---

## Common Tasks

### I need to replace a `database.method()` call

Go to: **QUICK_MIGRATION_REFERENCE.md** → "Common Replacements" table

Example from that table:
```dart
// OLD
final videos = await database.getHomeVideos();

// NEW
final response = await _videoRepository.getHomeVideos(page: 1, perPage: 20);
final videos = response.items;
```

### I'm creating a new repository

Go to: **MIGRATION_CODE_TEMPLATES.md** → Templates 1-4

Will give you:
- Repository interface template
- Repository implementation template
- Locator registration template
- Complete ViewModel template

### I need working code to start from

Go to: **REAL_EXAMPLES_FROM_MIGRATION.md**

Contains real code from:
- HomeViewModel (complete example)
- ChannelViewModel
- ApiVideoRepository
- Video model
- API service
- Locator setup

### I'm stuck on pagination

Go to: **ARCHITECTURE_MIGRATION_PATTERNS.md** → "Pagination Pattern"

Then look at: **REAL_EXAMPLES_FROM_MIGRATION.md** → Example 1 (HomeViewModel)

Shows you:
- Tracking `_currentPage` and `_hasMoreData`
- Filtering duplicates
- Loading more items
- Complete implementation

### I need to handle errors properly

Go to: **QUICK_MIGRATION_REFERENCE.md** → "Error Handling Quick Pattern"

Or detailed: **ARCHITECTURE_MIGRATION_PATTERNS.md** → "Error Handling Strategy"

Standard pattern:
```dart
try {
  final result = await _repository.method();
} on ApiException catch (e) {
  Methods.showSnackbar(context, message: 'Error: ${e.message}');
} catch (e) {
  debugPrint('Error: $e');
}
```

---

## Key Files in Your Codebase

These files show the actual implementation:

```
/lib/utils/locator.dart
    ↓ Registers all repositories and viewmodels

/lib/core/services/api_service.dart
    ↓ HTTP client, authentication, token refresh

/lib/core/repositories/
    ├─ i_video_repository.dart (interface - what methods)
    ├─ api_video_repository.dart (implementation - how to get)
    ├─ i_channel_repository.dart
    ├─ api_channel_repository.dart
    └─ ... (other repositories)

/lib/core/viewmodels/
    ├─ homeviewmodel.dart (uses repositories)
    ├─ channelpagemodel.dart
    └─ ... (other viewmodels)

/lib/core/model/
    ├─ video.dart (fromApi() + toJson())
    └─ ... (other models)
```

---

## The 4-Step Pattern (Detailed)

### Step 1: Check Repository Interface
```dart
// File: lib/core/repositories/i_video_repository.dart
abstract class IVideoRepository {
  // Does this method exist?
  Future<Video> getVideoById(String id);  // ← Look for this
}
```

### Step 2: Implement in Repository
```dart
// File: lib/core/repositories/api_video_repository.dart
class ApiVideoRepository implements IVideoRepository {
  @override
  Future<Video> getVideoById(String id) async {
    try {
      final response = await _apiService.dio.get('/videos/$id');
      return _apiService.handleResponse(response, (json) => Video.fromApi(json));
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }
}
```

### Step 3: Inject in ViewModel
```dart
// File: lib/core/viewmodels/homeviewmodel.dart
class HomeViewModel extends BaseModel {
  final IVideoRepository _videoRepository;  // ← Injected here

  HomeViewModel(this._videoRepository);  // ← Via constructor
}
```

### Step 4: Call from ViewModel
```dart
Future<void> loadVideo(BuildContext context) async {
  try {
    final video = await _videoRepository.getVideoById(videoId);
    // Update state
    notifyListeners();
  } on ApiException catch (e) {
    Methods.showSnackbar(context, message: 'Error: ${e.message}');
  }
}
```

---

## Standard Code Patterns

### Getting Single Item
```dart
final video = await _videoRepository.getVideoById(videoId);
```

### Getting List (with pagination)
```dart
final response = await _videoRepository.getHomeVideos(
  page: _currentPage,
  perPage: 20,
);
final videos = response.items;
```

### Creating Item
```dart
final created = await _videoRepository.create(item);
list.insert(0, created);
notifyListeners();
```

### Updating Item
```dart
final updated = await _videoRepository.update(item);
list[index] = updated;
notifyListeners();
```

### Deleting Item
```dart
await _videoRepository.delete(item.id!);
list.remove(item);
notifyListeners();
```

### Toggle Boolean (Like/Subscribe)
```dart
final isLiked = await _videoRepository.toggleLike(videoId);
video.isLiked = isLiked;
notifyListeners();
```

---

## Error Handling Pattern

Always use this in every try-catch:

```dart
try {
  final result = await _repository.method();
  // Success - update state
  notifyListeners();
} on ApiException catch (e) {
  // API error - show user
  debugPrint('API Error: ${e.message}');
  Methods.showSnackbar(context, message: 'Error: ${e.message}');
} catch (e) {
  // Unexpected error
  debugPrint('Error: $e');
  Methods.showSnackbar(context, message: 'Something went wrong');
}
```

---

## Pagination Pattern

Track these state variables:

```dart
List<Item> items = [];
Set<String> loadedIds = {};
int _currentPage = 1;
bool _hasMoreData = true;
bool isFetchingMore = false;
```

When loading more:

```dart
if (isFetchingMore || !_hasMoreData) return;

isFetchingMore = true;

try {
  final response = await _repository.getItems(page: _currentPage + 1);

  // Filter duplicates
  final newItems = response.items
      .where((item) => !loadedIds.contains(item.id))
      .toList();

  items.addAll(newItems);
  loadedIds.addAll(newItems.map((i) => i.id!));
  _currentPage++;
  _hasMoreData = response.hasMore;
} finally {
  isFetchingMore = false;
  notifyListeners();
}
```

---

## Available Repositories

Access via constructor injection in ViewModel or via locator:

```dart
// Via constructor (PREFERRED)
final IVideoRepository _videoRepository;
HomeViewModel(this._videoRepository);

// Via locator (FALLBACK)
import 'package:jewtubefirestore/utils/locator.dart';
final repo = locator<IVideoRepository>();
```

### Available Repositories

| Repository | Purpose |
|-----------|---------|
| `IVideoRepository` | Videos, likes, views, watch history |
| `IChannelRepository` | Channels, subscriptions, videos |
| `ICommentRepository` | Comments, replies, moderation |
| `ICategoryRepository` | Categories, filtering |
| `ApiReportRepository` | Reports, flagging content |
| `AdApiRepository` | Advertisements |

---

## State Management

### Update State
```dart
myVariable = newValue;
notifyListeners();  // Tell UI to rebuild
```

### Loading States
```dart
setState(ViewState.Busy);    // Show loading
setState(ViewState.Idle);    // Hide loading
setState(ViewState.Error);   // Show error
```

### In UI
```dart
Consumer<HomeViewModel>(
  builder: (context, viewModel, _) {
    if (viewModel.state == ViewState.Busy) {
      return CircularProgressIndicator();
    }
    return ListView(...);
  },
)
```

---

## Data Models

Every model should have:

```dart
class Video {
  final String? id;
  final String? title;

  Video({this.id, this.title});

  // Parse from API
  factory Video.fromApi(Map<String, dynamic> json) {
    return Video(
      id: json['id'] as String?,
      title: json['title'] as String?,
    );
  }

  // Convert to JSON for API requests
  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
  };
}
```

---

## Testing Checklist

Before committing your code:

- [ ] Method exists in repository interface
- [ ] Method implemented in repository
- [ ] Repository registered in locator
- [ ] ViewModel receives repository via constructor
- [ ] Try-catch handles `ApiException` and generic errors
- [ ] User gets feedback via `Methods.showSnackbar()`
- [ ] State updates with `notifyListeners()` or `setState()`
- [ ] Pagination tracks page state properly
- [ ] Logging added with `debugPrint()`
- [ ] No direct `database.method()` calls remain
- [ ] No direct `ApiService` calls from screens

---

## Common Mistakes to Avoid

1. **Calling repository from UI without ViewModel**
   ```dart
   // WRONG - Don't do this in Screen
   final repo = locator<IVideoRepository>();
   final video = await repo.getVideoById(id);

   // RIGHT - Do this in ViewModel
   final video = await _videoRepository.getVideoById(id);
   ```

2. **Forgetting to handle exceptions**
   ```dart
   // WRONG
   final video = await _videoRepository.getVideoById(id);

   // RIGHT
   try {
     final video = await _videoRepository.getVideoById(id);
   } on ApiException catch (e) {
     Methods.showSnackbar(context, message: 'Error');
   }
   ```

3. **Not calling notifyListeners()**
   ```dart
   // WRONG - UI won't update
   items.add(newItem);

   // RIGHT - UI will update
   items.add(newItem);
   notifyListeners();
   ```

4. **Forgetting to filter duplicates in pagination**
   ```dart
   // WRONG - Will have duplicates
   items.addAll(response.items);

   // RIGHT - No duplicates
   final newItems = response.items
       .where((item) => !loadedIds.contains(item.id))
       .toList();
   items.addAll(newItems);
   loadedIds.addAll(newItems.map((i) => i.id!));
   ```

---

## Documentation Navigation

```
├─ START_HERE_ARCHITECTURE_PATTERNS.md ← You are here
│
├─ QUICK_MIGRATION_REFERENCE.md
│  └─ Fast lookup for patterns
│
├─ ARCHITECTURE_MIGRATION_PATTERNS.md
│  └─ Comprehensive guide
│
├─ MIGRATION_CODE_TEMPLATES.md
│  └─ 10 copy-paste templates
│
├─ REAL_EXAMPLES_FROM_MIGRATION.md
│  └─ Real code from actual files
│
├─ MIGRATION_PATTERNS_SUMMARY.md
│  └─ Navigation guide
│
└─ ARCHITECTURE_PATTERNS_INDEX.md
   └─ Complete index
```

---

## Next Steps

1. **Understand the architecture**: Read ARCHITECTURE_MIGRATION_PATTERNS.md (25 min)

2. **See real examples**: Look at REAL_EXAMPLES_FROM_MIGRATION.md

3. **Use templates**: Copy from MIGRATION_CODE_TEMPLATES.md

4. **Reference patterns**: Use QUICK_MIGRATION_REFERENCE.md while coding

5. **Verify checklist**: Before committing, verify against testing checklist

6. **Ask for help**: If stuck, check MIGRATION_PATTERNS_SUMMARY.md

---

## File Locations

All documentation is at:
```
/Users/ech/Documents/Programacion/Jewtube/
├── ARCHITECTURE_MIGRATION_PATTERNS.md
├── MIGRATION_CODE_TEMPLATES.md
├── QUICK_MIGRATION_REFERENCE.md
├── REAL_EXAMPLES_FROM_MIGRATION.md
├── MIGRATION_PATTERNS_SUMMARY.md
├── ARCHITECTURE_PATTERNS_INDEX.md
└── START_HERE_ARCHITECTURE_PATTERNS.md (this file)
```

Real code examples:
```
/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/
├── lib/utils/locator.dart
├── lib/core/services/api_service.dart
├── lib/core/repositories/
│   ├── i_video_repository.dart
│   └── api_video_repository.dart
├── lib/core/viewmodels/homeviewmodel.dart
└── lib/core/model/video.dart
```

---

## Quick Reference Table

| What | Pattern | File |
|------|---------|------|
| Replace `database.get()` | Use repository | QUICK_MIGRATION_REFERENCE.md |
| Create repository | Templates 1-2 | MIGRATION_CODE_TEMPLATES.md |
| Create ViewModel | Template 3 | MIGRATION_CODE_TEMPLATES.md |
| Handle errors | Try-catch pattern | QUICK_MIGRATION_REFERENCE.md |
| Implement pagination | Page state tracking | ARCHITECTURE_MIGRATION_PATTERNS.md |
| Register DI | Template 4 | MIGRATION_CODE_TEMPLATES.md |
| Real working code | See examples | REAL_EXAMPLES_FROM_MIGRATION.md |

---

## You're Ready!

You now have everything needed to:

1. Understand the architecture ✓
2. Replace `database` calls with REST API ✓
3. Implement repositories and viewmodels ✓
4. Handle errors properly ✓
5. Implement pagination ✓
6. Follow best practices ✓

**Start with**: ARCHITECTURE_MIGRATION_PATTERNS.md (25 min read)

**Then use**: QUICK_MIGRATION_REFERENCE.md (while coding)

**Reference**: REAL_EXAMPLES_FROM_MIGRATION.md (when stuck)

---

**Good luck with the migration!**

These documents represent months of successful migration work. They will guide you through replacing any remaining `database.method()` calls with the clean REST API architecture.

