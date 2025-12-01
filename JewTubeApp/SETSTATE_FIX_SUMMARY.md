# setState() During Build Error Fix

## Problem
```
setState() or markNeedsBuild() called during build.
The widget on which setState() or markNeedsBuild() was called was: _InheritedProviderScope<DownloadViewModel?>
```

The error occurred because `AuthWidget` was calling methods that trigger `setState()` directly in its `build()` method:
- `provider.loadDownloadedFilesList()`
- `homeProvider.loadAllCategories()`
- `CreateChannelViewModel.loadChannelList()`
- `homeSliderProvider.getAllCarouselImages()`

## Solution

Converted `AuthWidget` from `StatelessWidget` to `StatefulWidget` and moved the initialization calls to `initState()` with `addPostFrameCallback`.

### Before (Broken):
```dart
class AuthWidget extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final provider = Provider.of<DownloadViewModel>(context, listen: false);
    provider.loadDownloadedFilesList(); // ❌ setState during build!
    // ... more calls
  }
}
```

### After (Fixed):
```dart
class AuthWidget extends StatefulWidget {
  @override
  _AuthWidgetState createState() => _AuthWidgetState();
}

class _AuthWidgetState extends State<AuthWidget> {
  @override
  void initState() {
    super.initState();
    // Load data after the first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<DownloadViewModel>(context, listen: false);
      provider.loadDownloadedFilesList(); // ✅ Safe to call setState
      // ... more calls
    });
  }

  @override
  Widget build(BuildContext context) {
    // Build method is now clean
  }
}
```

## Why This Works

1. **initState()** is called once when the widget is inserted into the tree
2. **addPostFrameCallback()** ensures the code runs after the current frame is complete
3. This prevents `setState()` from being called during the build phase
4. The providers can safely notify their listeners without causing the error

## Benefits

✅ No more setState during build errors
✅ Cleaner separation of initialization and rendering
✅ Better performance (initialization happens once, not on every rebuild)
✅ More predictable widget lifecycle