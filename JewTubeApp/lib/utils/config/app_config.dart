/// Application Configuration
///
/// This file centralizes all environment-specific configuration for the app.
/// Change [isProduction] to true when building for production,
/// or false when developing locally.

class AppConfig {
  // ============================================================
  // MAIN TOGGLE: Set to true for production, false for development
  // ============================================================
  static const bool isProduction = true;

  // ============================================================
  // API Configuration
  // ============================================================

  /// Base URL for the Laravel API
  /// Production: https://jewtubeapp.com/api/v1
  /// Development: http://127.0.0.1:8081/api/v1 (iOS Simulator)
  ///              http://10.0.2.2:8081/api/v1 (Android Emulator)
  static String get apiBaseUrl {
    if (isProduction) {
      return 'https://jewtubeapp.com/api/v1';
    }
    // For development, use localhost
    // iOS Simulator: 127.0.0.1
    // Android Emulator: 10.0.2.2
    return 'http://127.0.0.1:8081/api/v1';
  }

  /// Base URL for the course server (without /api/v1)
  static String get courseServerBaseUrl {
    if (isProduction) {
      return 'https://jewtubeapp.com/';
    }
    return 'http://127.0.0.1:8081/';
  }

  // ============================================================
  // CDN / Media Configuration
  // ============================================================

  /// CloudFront CDN base URL for media files
  static String get cdnBaseUrl {
    // Same CDN is used for both production and development
    return 'https://dpaskz9rj5m2w.cloudfront.net';
  }

  /// AWS S3 bucket name for videos
  static const String videoBucketName = 'video-origin-cdn';

  // ============================================================
  // Dynamic Links Configuration
  // ============================================================

  /// Firebase Dynamic Links prefix
  static const String dynamicLinksPrefix = 'https://jewtube.page.link';

  // ============================================================
  // Firebase Cloud Functions
  // ============================================================

  /// Base URL for Firebase Cloud Functions
  static const String firebaseFunctionsBaseUrl =
      'https://us-central1-jewtube-77fb7.cloudfunctions.net';

  /// Algolia reindex function URL
  static String get algoliaReindexUrl =>
      '$firebaseFunctionsBaseUrl/addAllVideoCollectionDataToAlgolia';

  /// Delete AWS path function URL
  static String get deleteAwsPathUrl =>
      '$firebaseFunctionsBaseUrl/deletePathAWS';

  /// Update channel avatar function URL
  static String get updateChannelAvatarUrl =>
      '$firebaseFunctionsBaseUrl/updateChannelAvatar';

  // ============================================================
  // Algolia Configuration
  // ============================================================

  /// Algolia Insights API URL
  static const String algoliaInsightsApiUrl =
      'https://insights.algolia.io/1/events';

  // ============================================================
  // Helper Methods
  // ============================================================

  /// Get the appropriate localhost URL based on platform
  /// iOS Simulator uses 127.0.0.1, Android Emulator uses 10.0.2.2
  static String getLocalhostUrl(int port, {bool isAndroid = false}) {
    final host = isAndroid ? '10.0.2.2' : '127.0.0.1';
    return 'http://$host:$port';
  }
}
