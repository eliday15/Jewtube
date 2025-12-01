import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_cache_manager/flutter_cache_manager.dart';

class MemoryManager {
  static final MemoryManager _instance = MemoryManager._internal();
  factory MemoryManager() => _instance;
  MemoryManager._internal();

  Timer? _periodicCleanupTimer;
  static const Duration _cleanupInterval = Duration(minutes: 5);

  void startPeriodicCleanup() {
    stopPeriodicCleanup();
    
    _periodicCleanupTimer = Timer.periodic(_cleanupInterval, (timer) {
      performMemoryCleanup();
    });
  }

  void stopPeriodicCleanup() {
    _periodicCleanupTimer?.cancel();
    _periodicCleanupTimer = null;
  }

  void performMemoryCleanup() {
    debugPrint('Performing memory cleanup...');
    
    // Clear Flutter image cache
    PaintingBinding.instance.imageCache.clear();
    PaintingBinding.instance.imageCache.clearLiveImages();
    
    // Clear CachedNetworkImage cache
    final DefaultCacheManager defaultCacheManager = DefaultCacheManager();
    defaultCacheManager.emptyCache();
    
    debugPrint('Memory cleanup completed');
  }

  void clearImageCache() {
    PaintingBinding.instance.imageCache.clear();
    PaintingBinding.instance.imageCache.clearLiveImages();
    final DefaultCacheManager defaultCacheManager = DefaultCacheManager();
    defaultCacheManager.emptyCache();
  }

  void trimImageCache() {
    // Reduce cache to 50% of maximum size
    final imageCache = PaintingBinding.instance.imageCache;
    final currentSize = imageCache.currentSize;
    final maxSize = imageCache.maximumSize;
    
    if (currentSize > maxSize ~/ 2) {
      // Clear the entire cache if it's too large
      imageCache.clear();
    }
  }

  void configureImageCache({int maxImages = 100, int maxMegabytes = 100}) {
    PaintingBinding.instance.imageCache.maximumSize = maxImages;
    PaintingBinding.instance.imageCache.maximumSizeBytes = maxMegabytes << 20;
  }

  void dispose() {
    stopPeriodicCleanup();
  }
}