import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/utils/appdata.dart';

/// AWS S3 and CloudFront URL generation utilities
/// Handles video, audio, thumbnail, and channel avatar URLs
class AWSPath {
  /// Generate video URL from Video object
  /// Handles TorahAnytime (TA) external videos
  static String urlFromVideo(Video video) {
    // Check if video is from TA
    if (video.videoURL != null) {
      if (video.videoURL!.startsWith('https://ta-lectures')) {
        return video.videoURL!;
      }
    }

    return '$baseUrl/${video.channelID}/videos/${video.id}.mp4';
  }

  /// Generate audio URL from Video object
  /// Handles TorahAnytime (TA) external audio
  static audioUrlFromVideo(Video video) {
    // Check if audio is from TA
    if (video.audioURL != null) {
      if (video.audioURL!.startsWith('https://ta-lectures')) {
        return video.audioURL!;
      }
    }

    return '$baseUrl/${video.channelID}/audios/${video.id}.mp3';
  }

  /// Generate thumbnail URL from Video object
  /// Handles:
  /// - TorahAnytime (TA) external thumbnails
  /// - YouTube (YT) thumbnails
  /// - Custom uploaded thumbnails
  static thumbnailFromVideoData(Video video) {
    if (video.thumbNail != null) {
      // Check if thumbnail is from TA
      if (video.thumbNail!.startsWith('https://ta-lectures')) {
        return video.thumbNail;
      }

      // Check if thumbnail is from YT
      if (video.thumbNail!.startsWith('https://i.ytimg.com')) {
        return video.thumbNail;
      }

      final thumbId = video.thumbNail!.split('/').last.split('.').first;
      return '$baseUrl/${video.channelID}/thumbnails/$thumbId.png';
    } else {
      return '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';
    }
  }

  /// Generate thumbnail URL from thumbnail URL string and channel ID
  static thumbnailFromThumbnailUrl(String thumbnailUrl, String channelId) {
    final thumbId = thumbnailUrl.split('/').last.split('.').first;
    return '$baseUrl/$channelId/thumbnails/$thumbId.png';
  }

  /// Generate channel avatar URL
  static channelAvatarURL(String channelID) =>
      '$baseUrl/$channelID/avatar/$channelID.png';

  /// Generate category image URL
  static categoryImageUrl(String categoryID) =>
      '$baseUrl/categories/avatar/$categoryID.png';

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
