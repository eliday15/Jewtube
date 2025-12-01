import 'package:flutter/cupertino.dart';
import 'package:flutter/foundation.dart';

class WebCompatibility {
  /// Check if we're running on web platform
  static bool get isWeb => kIsWeb;

  /// Check if we're running on mobile platform
  static bool get isMobile => !kIsWeb && (defaultTargetPlatform == TargetPlatform.iOS ||
                                          defaultTargetPlatform == TargetPlatform.android);

  /// Check if downloads are supported (mobile only)
  static bool get supportsDownloads => isMobile;

  /// Check if PiP is supported (mobile only)
  static bool get supportsPictureInPicture => isMobile;

  /// Check if push notifications are supported
  static bool get supportsPushNotifications => isMobile;

  /// Get the proper base URL for web vs mobile
  static String get baseUrl {
    if (isWeb) {
      // For web, use relative URLs since we're served from the same domain
      return '';
    }
    return '';
  }

  /// Show a message when a feature is not available on web
  static String getUnavailableMessage(String feature) {
    return '$feature is not available in the web version. Please use the mobile app for full functionality.';
  }

  /// Wrap functions that are mobile-only
  static Future<T?> runIfMobile<T>(Future<T> Function() mobileFunction, {T? webFallback}) async {
    if (isMobile) {
      return await mobileFunction();
    }
    return webFallback;
  }

  /// Wrap widget builders for platform-specific UI
  static Widget platformWidget({
    required Widget mobile,
    required Widget web,
  }) {
    return isWeb ? web : mobile;
  }
}