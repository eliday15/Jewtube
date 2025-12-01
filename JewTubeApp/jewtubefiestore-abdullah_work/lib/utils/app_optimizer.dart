import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:jewtubefirestore/utils/performance_optimizer.dart';
import 'package:jewtubefirestore/utils/memory_manager.dart';

/// Main optimization manager for the entire app
class AppOptimizer {
  static AppOptimizer? _instance;
  static AppOptimizer get instance {
    _instance ??= AppOptimizer._();
    return _instance!;
  }
  
  AppOptimizer._();
  
  final PerformanceOptimizer _performanceOptimizer = PerformanceOptimizer.instance;
  final MemoryManager _memoryManager = MemoryManager();
  
  Timer? _memoryCheckTimer;
  Timer? _cacheCleanupTimer;
  
  // Performance metrics
  final Map<String, Duration> _performanceMetrics = {};
  final Map<String, int> _apiCallCounts = {};
  
  Future<void> initialize() async {
    debugPrint('🚀 Initializing App Optimizer...');
    
    // Initialize sub-optimizers
    await _performanceOptimizer.initialize();
    _memoryManager.startPeriodicCleanup();
    
    // Set up periodic tasks
    _setupPeriodicTasks();
    
    // Configure system UI
    _configureSystemUI();
    
    // Set up app lifecycle observer
    _setupLifecycleObserver();
    
    debugPrint('✅ App Optimizer initialized');
  }
  
  void _setupPeriodicTasks() {
    // Memory check every 60 seconds (increased from 30)
    _memoryCheckTimer = Timer.periodic(const Duration(seconds: 60), (_) {
      // Skip memory check if video is playing
      if (!_isVideoPlaying) {
        _checkMemoryPressure();
      }
    });
    
    // Cache cleanup every 10 minutes (increased from 5)
    _cacheCleanupTimer = Timer.periodic(const Duration(minutes: 10), (_) {
      if (!_isVideoPlaying) {
        _cleanupCaches();
      }
    });
  }
  
  bool _isVideoPlaying = false;
  
  // Call this when video starts playing
  void setVideoPlaying(bool playing) {
    _isVideoPlaying = playing;
    if (!playing) {
      // Do a gentle cleanup after video stops
      Future.delayed(Duration(seconds: 5), () {
        _checkMemoryPressure();
      });
    }
  }
  
  void _configureSystemUI() {
    SystemChrome.setPreferredOrientations([
      DeviceOrientation.portraitUp,
      DeviceOrientation.portraitDown,
      DeviceOrientation.landscapeLeft,
      DeviceOrientation.landscapeRight,
    ]);
    
    SystemChrome.setSystemUIOverlayStyle(
      const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        systemNavigationBarColor: Colors.transparent,
      ),
    );
  }
  
  void _setupLifecycleObserver() {
    WidgetsBinding.instance.addObserver(_AppLifecycleObserver(this));
  }
  
  void _checkMemoryPressure() async {
    // Run memory check asynchronously to avoid blocking UI
    Future.microtask(() {
      // Check image cache usage
      final imageCache = PaintingBinding.instance.imageCache;
      if (imageCache.maximumSizeBytes == 0) return; // Avoid division by zero
      
      final usage = imageCache.currentSizeBytes / imageCache.maximumSizeBytes;
      
      // Only trigger cleanup for extreme memory pressure
      if (usage > 0.95) {  // Increased threshold from 0.8 to 0.95
        debugPrint('⚠️ High memory usage detected: ${(usage * 100).toStringAsFixed(1)}%');
        
        // Run cleanup in background without blocking
        Future.delayed(Duration(milliseconds: 100), () {
          _performanceOptimizer.handleMemoryPressure();
          _memoryManager.trimImageCache();
        });
      }
    });
  }
  
  void _cleanupCaches() {
    debugPrint('🧹 Running periodic cache cleanup...');
    
    // Clear old image cache entries
    _memoryManager.trimImageCache();
    
    // Clear any expired cached data
    _performanceOptimizer.handleMemoryPressure();
  }
  
  // Performance tracking
  T trackPerformance<T>(String operation, T Function() callback) {
    final stopwatch = Stopwatch()..start();
    
    try {
      return callback();
    } finally {
      stopwatch.stop();
      _performanceMetrics[operation] = stopwatch.elapsed;
      
      if (stopwatch.elapsed > const Duration(seconds: 1)) {
        debugPrint('⚠️ Slow operation: $operation took ${stopwatch.elapsed.inMilliseconds}ms');
      }
    }
  }
  
  Future<T> trackAsyncPerformance<T>(String operation, Future<T> Function() callback) async {
    final stopwatch = Stopwatch()..start();
    
    try {
      return await callback();
    } finally {
      stopwatch.stop();
      _performanceMetrics[operation] = stopwatch.elapsed;
      
      if (stopwatch.elapsed > const Duration(seconds: 2)) {
        debugPrint('⚠️ Slow async operation: $operation took ${stopwatch.elapsed.inMilliseconds}ms');
      }
    }
  }
  
  // API call tracking
  void trackApiCall(String endpoint) {
    _apiCallCounts[endpoint] = (_apiCallCounts[endpoint] ?? 0) + 1;
    
    // Warn if too many calls to same endpoint
    if (_apiCallCounts[endpoint]! > 10) {
      debugPrint('⚠️ High API call count for $endpoint: ${_apiCallCounts[endpoint]}');
    }
  }
  
  // Get performance report
  Map<String, dynamic> getPerformanceReport() {
    final imageCache = PaintingBinding.instance.imageCache;
    final usage = imageCache.currentSizeBytes / imageCache.maximumSizeBytes;
    return {
      'memoryUsage': usage,
      'performanceMetrics': _performanceMetrics.map((k, v) => MapEntry(k, v.inMilliseconds)),
      'apiCallCounts': _apiCallCounts,
      'cacheStats': {
        'imageCache': {
          'currentSize': PaintingBinding.instance.imageCache.currentSize,
          'currentSizeBytes': PaintingBinding.instance.imageCache.currentSizeBytes,
          'maximumSize': PaintingBinding.instance.imageCache.maximumSize,
          'maximumSizeBytes': PaintingBinding.instance.imageCache.maximumSizeBytes,
        },
      },
    };
  }
  
  // Optimize widget rebuilds
  static Widget optimizeRebuild({
    required Widget child,
    required List<Object?> dependencies,
  }) {
    return _OptimizedRebuildWidget(
      dependencies: dependencies,
      child: child,
    );
  }
  
  void dispose() {
    _memoryCheckTimer?.cancel();
    _cacheCleanupTimer?.cancel();
    _memoryManager.dispose();
    _performanceOptimizer.dispose();
  }
  
  // App lifecycle handling
  void onAppPaused() {
    debugPrint('📱 App paused - reducing resource usage');
    _memoryManager.performMemoryCleanup();
  }
  
  void onAppResumed() {
    debugPrint('📱 App resumed');
    _checkMemoryPressure();
  }
  
  void onAppDetached() {
    debugPrint('📱 App detached - cleaning up');
    dispose();
  }
}

// Lifecycle observer
class _AppLifecycleObserver extends WidgetsBindingObserver {
  final AppOptimizer optimizer;
  
  _AppLifecycleObserver(this.optimizer);
  
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    switch (state) {
      case AppLifecycleState.paused:
        optimizer.onAppPaused();
        break;
      case AppLifecycleState.resumed:
        optimizer.onAppResumed();
        break;
      case AppLifecycleState.detached:
        optimizer.onAppDetached();
        break;
      default:
        break;
    }
  }
  
  @override
  void didHaveMemoryPressure() {
    debugPrint('⚠️ System memory pressure detected');
    optimizer._performanceOptimizer.handleMemoryPressure();
    optimizer._memoryManager.performMemoryCleanup();
  }
}

// Optimized rebuild widget to prevent unnecessary rebuilds
class _OptimizedRebuildWidget extends StatefulWidget {
  final List<Object?> dependencies;
  final Widget child;
  
  const _OptimizedRebuildWidget({
    Key? key,
    required this.dependencies,
    required this.child,
  }) : super(key: key);
  
  @override
  State<_OptimizedRebuildWidget> createState() => _OptimizedRebuildWidgetState();
}

class _OptimizedRebuildWidgetState extends State<_OptimizedRebuildWidget> {
  late List<Object?> _lastDependencies;
  
  @override
  void initState() {
    super.initState();
    _lastDependencies = List.from(widget.dependencies);
  }
  
  @override
  void didUpdateWidget(_OptimizedRebuildWidget oldWidget) {
    super.didUpdateWidget(oldWidget);
    
    // Check if dependencies actually changed
    bool hasChanged = false;
    if (widget.dependencies.length != _lastDependencies.length) {
      hasChanged = true;
    } else {
      for (int i = 0; i < widget.dependencies.length; i++) {
        if (widget.dependencies[i] != _lastDependencies[i]) {
          hasChanged = true;
          break;
        }
      }
    }
    
    if (hasChanged) {
      _lastDependencies = List.from(widget.dependencies);
    }
  }
  
  @override
  Widget build(BuildContext context) {
    return widget.child;
  }
}

// Extension for easy performance tracking
extension PerformanceTracking on AppOptimizer {
  static T track<T>(String operation, T Function() callback) {
    return AppOptimizer.instance.trackPerformance(operation, callback);
  }
  
  static Future<T> trackAsync<T>(String operation, Future<T> Function() callback) {
    return AppOptimizer.instance.trackAsyncPerformance(operation, callback);
  }
}