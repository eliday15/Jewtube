import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';

class PerformanceOptimizer {
  static PerformanceOptimizer? _instance;
  static PerformanceOptimizer get instance {
    _instance ??= PerformanceOptimizer._();
    return _instance!;
  }
  
  PerformanceOptimizer._();
  
  // Device capabilities
  late final DeviceCapabilities deviceCapabilities;
  
  // Request deduplication
  final Map<String, Future<dynamic>> _pendingRequests = {};
  
  // Debounce timers
  final Map<String, Timer> _debounceTimers = {};
  
  Future<void> initialize() async {
    deviceCapabilities = await _detectDeviceCapabilities();
    _configureImageCache();
  }
  
  Future<DeviceCapabilities> _detectDeviceCapabilities() async {
    final memoryInfo = MemoryInfo();
    final totalMemory = memoryInfo.totalPhysicalMemory ?? 4096;
    
    if (totalMemory < 2048) {
      return DeviceCapabilities.low;
    } else if (totalMemory < 4096) {
      return DeviceCapabilities.medium;
    } else {
      return DeviceCapabilities.high;
    }
  }
  
  void _configureImageCache() {
    final cacheSize = _getOptimalCacheSize();
    
    PaintingBinding.instance.imageCache.maximumSize = cacheSize.imageCount;
    PaintingBinding.instance.imageCache.maximumSizeBytes = cacheSize.sizeInBytes;
  }
  
  CacheConfiguration _getOptimalCacheSize() {
    switch (deviceCapabilities) {
      case DeviceCapabilities.low:
        return CacheConfiguration(
          imageCount: 50,
          sizeInBytes: 50 * 1024 * 1024, // 50MB
        );
      case DeviceCapabilities.medium:
        return CacheConfiguration(
          imageCount: 100,
          sizeInBytes: 100 * 1024 * 1024, // 100MB
        );
      case DeviceCapabilities.high:
        return CacheConfiguration(
          imageCount: 200,
          sizeInBytes: 200 * 1024 * 1024, // 200MB
        );
    }
  }
  
  // Request deduplication
  Future<T> deduplicateRequest<T>(
    String key,
    Future<T> Function() requestFactory,
  ) async {
    if (_pendingRequests.containsKey(key)) {
      return await _pendingRequests[key] as T;
    }
    
    final future = requestFactory();
    _pendingRequests[key] = future;
    
    try {
      final result = await future;
      return result;
    } finally {
      _pendingRequests.remove(key);
    }
  }
  
  // Batch request helper
  Future<List<T>> batchRequest<T>(
    List<String> ids,
    Future<T?> Function(String id) requestFactory, {
    int batchSize = 10,
    Duration timeout = const Duration(seconds: 5),
  }) async {
    final results = <T>[];
    
    for (int i = 0; i < ids.length; i += batchSize) {
      final end = (i + batchSize < ids.length) ? i + batchSize : ids.length;
      final batch = ids.sublist(i, end);
      
      try {
        final batchResults = await Future.wait(
          batch.map((id) => requestFactory(id).catchError((_) => null)),
        ).timeout(timeout, onTimeout: () => List.filled(batch.length, null));
        
        results.addAll(batchResults.whereType<T>());
      } catch (e) {
        debugPrint('Batch request error: $e');
      }
    }
    
    return results;
  }
  
  // Debounce helper
  void debounce(
    String key,
    Duration duration,
    VoidCallback callback,
  ) {
    _debounceTimers[key]?.cancel();
    _debounceTimers[key] = Timer(duration, () {
      callback();
      _debounceTimers.remove(key);
    });
  }
  
  // Throttle helper
  final Map<String, DateTime> _throttleTimestamps = {};
  
  bool throttle(String key, Duration duration) {
    final now = DateTime.now();
    final lastRun = _throttleTimestamps[key];
    
    if (lastRun == null || now.difference(lastRun) >= duration) {
      _throttleTimestamps[key] = now;
      return true;
    }
    
    return false;
  }
  
  // Memory pressure handling
  void handleMemoryPressure() {
    // Run cleanup asynchronously to avoid blocking UI
    Future.microtask(() {
      // Clear only excess cache, not everything
      final imageCache = PaintingBinding.instance.imageCache;
      
      // Only clear if we're really over limit
      if (imageCache.currentSizeBytes > imageCache.maximumSizeBytes * 0.9) {
        // Clear only 50% of cache to avoid aggressive cleanup
        final targetSize = imageCache.maximumSize ~/ 2;
        while (imageCache.currentSize > targetSize && imageCache.currentSize > 0) {
          imageCache.evict(imageCache.liveImageCount.toString());
        }
        
        if (kDebugMode) {
          debugPrint('Memory pressure handled - reduced cache size');
        }
      }
    });
  }
  
  // Widget optimization helpers
  static Widget optimizedImage({
    required String imageUrl,
    double? width,
    double? height,
    BoxFit? fit,
  }) {
    final optimizer = PerformanceOptimizer.instance;
    final quality = optimizer._getImageQuality();
    
    return CachedNetworkImage(
      imageUrl: imageUrl,
      width: width,
      height: height,
      fit: fit ?? BoxFit.cover,
      memCacheWidth: quality.cacheWidth,
      memCacheHeight: quality.cacheHeight,
      maxWidthDiskCache: quality.diskCacheWidth,
      maxHeightDiskCache: quality.diskCacheHeight,
      fadeInDuration: const Duration(milliseconds: 200),
      placeholder: (context, url) => Container(
        color: Colors.grey[200],
        child: const Center(
          child: CircularProgressIndicator(strokeWidth: 2),
        ),
      ),
      errorWidget: (context, url, error) => const Icon(Icons.error),
    );
  }
  
  ImageQuality _getImageQuality() {
    switch (deviceCapabilities) {
      case DeviceCapabilities.low:
        return ImageQuality(
          cacheWidth: 200,
          cacheHeight: 200,
          diskCacheWidth: 400,
          diskCacheHeight: 400,
        );
      case DeviceCapabilities.medium:
        return ImageQuality(
          cacheWidth: 400,
          cacheHeight: 400,
          diskCacheWidth: 800,
          diskCacheHeight: 800,
        );
      case DeviceCapabilities.high:
        return ImageQuality(
          cacheWidth: 600,
          cacheHeight: 600,
          diskCacheWidth: 1200,
          diskCacheHeight: 1200,
        );
    }
  }
  
  void dispose() {
    _debounceTimers.forEach((_, timer) => timer.cancel());
    _debounceTimers.clear();
    _throttleTimestamps.clear();
    _pendingRequests.clear();
  }
}

enum DeviceCapabilities {
  low,
  medium,
  high,
}

class CacheConfiguration {
  final int imageCount;
  final int sizeInBytes;
  
  const CacheConfiguration({
    required this.imageCount,
    required this.sizeInBytes,
  });
}

class ImageQuality {
  final int cacheWidth;
  final int cacheHeight;
  final int diskCacheWidth;
  final int diskCacheHeight;
  
  const ImageQuality({
    required this.cacheWidth,
    required this.cacheHeight,
    required this.diskCacheWidth,
    required this.diskCacheHeight,
  });
}

class MemoryInfo {
  int? get totalPhysicalMemory {
    // This would need platform-specific implementation
    // For now, return a default value
    return 4096; // 4GB default
  }
}

// LRU Cache implementation for general use
class LRUCache<K, V> {
  final int maxSize;
  final Map<K, V> _cache = {};
  final List<K> _keys = [];
  
  LRUCache({required this.maxSize});
  
  V? get(K key) {
    if (_cache.containsKey(key)) {
      _keys.remove(key);
      _keys.add(key);
      return _cache[key];
    }
    return null;
  }
  
  void put(K key, V value) {
    if (_cache.containsKey(key)) {
      _keys.remove(key);
    } else if (_cache.length >= maxSize) {
      final oldestKey = _keys.removeAt(0);
      _cache.remove(oldestKey);
    }
    
    _cache[key] = value;
    _keys.add(key);
  }
  
  void clear() {
    _cache.clear();
    _keys.clear();
  }
  
  int get size => _cache.length;
}