import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/utils/appdata.dart';

/// AWS S3 and CloudFront URL generation utilities
/// Handles video, audio, thumbnail, and channel avatar URLs
class AWSPath {
  /// Generate video URL from Video object
  /// Priority:
  /// 1. Use videoURL directly if it's a valid CloudFront/external URL
  /// 2. Fall back to constructing URL from baseUrl pattern
  static String urlFromVideo(Video video) {
    // If videoURL is already a complete URL (from API), use it directly
    if (video.videoURL != null && video.videoURL!.isNotEmpty) {
      // Check if it's already a full URL (CloudFront, TA, or any https URL)
      if (video.videoURL!.startsWith('https://') || video.videoURL!.startsWith('http://')) {
        return video.videoURL!;
      }
    }

    // Fall back to constructing URL from base path (legacy behavior)
    return '$baseUrl/${video.channelID}/videos/${video.id}.mp4';
  }

  /// Generate audio URL from Video object
  /// Priority:
  /// 1. Use audioURL directly if it's a valid CloudFront/external URL
  /// 2. Fall back to constructing URL from baseUrl pattern
  static String audioUrlFromVideo(Video video) {
    // If audioURL is already a complete URL (from API), use it directly
    if (video.audioURL != null && video.audioURL!.isNotEmpty) {
      // Check if it's already a full URL (CloudFront, TA, or any https URL)
      if (video.audioURL!.startsWith('https://') || video.audioURL!.startsWith('http://')) {
        return video.audioURL!;
      }
    }

    // Fall back to constructing URL from base path (legacy behavior)
    return '$baseUrl/${video.channelID}/audios/${video.id}.mp3';
  }

  /// Generate thumbnail URL from Video object
  /// Priority:
  /// 1. Use thumbNail directly if it's a valid CloudFront/external URL
  /// 2. Fall back to constructing URL from baseUrl pattern
  static String thumbnailFromVideoData(Video video) {
    if (video.thumbNail != null && video.thumbNail!.isNotEmpty) {
      // Check if thumbnail is already a full URL (CloudFront, TA, YT, or any https URL)
      if (video.thumbNail!.startsWith('https://') || video.thumbNail!.startsWith('http://')) {
        return video.thumbNail!;
      }

      // If it's a partial path, construct the full URL
      final thumbId = video.thumbNail!.split('/').last.split('.').first;
      return '$baseUrl/${video.channelID}/thumbnails/$thumbId.png';
    }

    // Fall back to constructing URL from video ID
    return '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';
  }

  /// Generate thumbnail URL from thumbnail URL string and channel ID
  static thumbnailFromThumbnailUrl(String thumbnailUrl, String channelId) {
    final thumbId = thumbnailUrl.split('/').last.split('.').first;
    return '$baseUrl/$channelId/thumbnails/$thumbId.png';
  }

  /// Generate channel avatar URL
  /// If avatarUrl is provided and is a valid URL, use it directly
  /// Otherwise fall back to constructing URL from channelID
  static String channelAvatarURL(String channelID, {String? avatarUrl}) {
    // If avatarUrl is already a complete URL (from API), use it directly
    if (avatarUrl != null && avatarUrl.isNotEmpty) {
      if (avatarUrl.startsWith('https://') || avatarUrl.startsWith('http://')) {
        return avatarUrl;
      }
    }

    // Fall back to constructing URL from channelID (legacy behavior)
    return '$baseUrl/$channelID/avatar/$channelID.png';
  }

  /// Generate category image URL
  /// If imageUrl is provided and is a valid URL, use it directly
  /// Otherwise fall back to constructing URL from categoryID
  static String categoryImageUrl(String categoryID, {String? imageUrl}) {
    // If imageUrl is already a complete URL (from API), use it directly
    if (imageUrl != null && imageUrl.isNotEmpty) {
      if (imageUrl.startsWith('https://') || imageUrl.startsWith('http://')) {
        return imageUrl;
      }
    }

    // Fall back to constructing URL from categoryID (legacy behavior)
    return '$baseUrl/categories/avatar/$categoryID.png';
  }

  /// Generate ad/publicity image URL
  static adImageUrl(String adId) => '$baseUrl/ads/avatar/$adId.png';

  /// Generate ad/publicity video URL
  static adVideoUrl(String adId) => '$baseUrl/ads/avatar/$adId.mp4';

  /// Generate M3U8 video URL (HLS streaming)
  static urlFromM3U8Video(Video video) =>
      '$baseUrl/${video.channelID}/videos/${video.id}.m3u8';

  /// Generate channel avatar URL for owner channel with custom file ID
  static channelAvatarURLForOwnerChannel(String channelID, fileId) =>
      '$baseUrl/$channelID/avatar/$fileId.png';
}
