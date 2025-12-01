import 'dart:async';
import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:provider/provider.dart';

/// DynamicLinkService - Handles deep linking using app_links package
///
/// Migrated from Firebase Dynamic Links to app_links (Firebase deprecating August 2025)
///
/// Supports:
/// - Custom URI scheme: jewtube://video/{id}
/// - Alternative format: jewtube://watch/{id}
/// - Query parameters: ?id={id}
class DynamicLinkService {
  final AppLinks _appLinks = AppLinks();
  StreamSubscription<Uri>? _linkSubscription;

  /// Initialize app links handling
  ///
  /// Call this once during app startup to handle:
  /// - Initial link when app opens from cold start
  /// - Links received while app is running
  Future<void> initialize(BuildContext context) async {
    debugPrint('[AppLinks] Initializing dynamic link service');

    // Handle initial link when app opens from cold start
    try {
      final initialUri = await _appLinks.getInitialLink();
      if (initialUri != null) {
        debugPrint('[AppLinks] Found initial link: $initialUri');
        _handleDeepLink(context, initialUri);
      } else {
        debugPrint('[AppLinks] No initial link found');
      }
    } catch (e) {
      debugPrint('[AppLinks] Error getting initial link: $e');
    }

    // Handle links while app is running
    _linkSubscription = _appLinks.uriLinkStream.listen(
      (Uri uri) {
        debugPrint('[AppLinks] Received link while running: $uri');
        _handleDeepLink(context, uri);
      },
      onError: (error) {
        debugPrint('[AppLinks] Link error: $error');
      },
    );

    debugPrint('[AppLinks] Dynamic link service initialized');
  }

  /// Build shareable link for video
  ///
  /// Creates a custom URI scheme link: jewtube://video/{videoId}
  ///
  /// Note: For universal links (https://), you would need backend setup
  /// to redirect to the app. Current implementation uses custom URI scheme.
  String buildVideoLink(Video video) {
    final link = 'jewtube://video/${video.id}';
    debugPrint('[AppLinks] Built video link: $link');
    return link;

    // Alternative: Universal link (requires backend setup)
    // return 'https://jewtube.com/watch/${video.id}';
  }

  /// Public method to handle deep links programmatically
  ///
  /// Use this when you receive a URI from ads or other sources
  /// and want to manually trigger deep link navigation
  void handleDeepLink(BuildContext context, Uri uri) {
    _handleDeepLink(context, uri);
  }

  /// Handle incoming deep link (internal)
  ///
  /// Supports multiple URI formats:
  /// - jewtube://video/{id}
  /// - jewtube://watch/{id}
  /// - Any URI with ?id={id} query parameter
  void _handleDeepLink(BuildContext context, Uri uri) {
    debugPrint('[AppLinks] Handling deep link: $uri');
    debugPrint('[AppLinks] Scheme: ${uri.scheme}, Host: ${uri.host}, Path: ${uri.path}');

    try {
      String? videoId;

      // Parse URI path segments
      if (uri.pathSegments.isNotEmpty) {
        final path = uri.pathSegments;
        debugPrint('[AppLinks] Path segments: $path');

        // Handle: jewtube://video/{id}
        if (path.length >= 2 && path[0] == 'video') {
          videoId = path[1];
          debugPrint('[AppLinks] Extracted video ID from path[1]: $videoId');
        }
        // Handle: jewtube://watch/{id} (alternative format)
        else if (path.length >= 2 && path[0] == 'watch') {
          videoId = path[1];
          debugPrint('[AppLinks] Extracted video ID from watch path: $videoId');
        }
        // Handle single segment: jewtube://video_id
        else if (path.length == 1) {
          videoId = path[0];
          debugPrint('[AppLinks] Extracted video ID from single segment: $videoId');
        }
      }

      // Handle query parameter: ?id={id}
      if (videoId == null && uri.queryParameters.containsKey('id')) {
        videoId = uri.queryParameters['id'];
        debugPrint('[AppLinks] Extracted video ID from query parameter: $videoId');
      }

      // Navigate to video if we found an ID
      if (videoId != null && videoId.isNotEmpty) {
        debugPrint('[AppLinks] Navigating to video: $videoId');

        // Use the existing VideoPlayViewModel method (already migrated to use API in Week 2)
        Provider.of<VideoPlayViewModel>(context, listen: false)
            .getVideoFromFirebaseAndNavigateToVideoPlayer(context, videoId);
      } else {
        debugPrint('[AppLinks] Could not extract video ID from URI: $uri');
      }
    } catch (e) {
      debugPrint('[AppLinks] Error handling deep link: $e');
    }
  }

  /// Cleanup resources
  ///
  /// Call this when disposing the service to cancel link subscriptions
  void dispose() {
    debugPrint('[AppLinks] Disposing dynamic link service');
    _linkSubscription?.cancel();
  }
}
