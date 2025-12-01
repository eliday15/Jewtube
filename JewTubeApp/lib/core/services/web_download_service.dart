import 'package:flutter/foundation.dart';
import 'dart:html' as html;
import 'package:jewtubefirestore/core/model/video.dart';

class WebDownloadService {
  /// Start a web download using browser's download capability
  static Future<void> downloadVideo(Video video) async {
    if (!kIsWeb) return;

    try {
      // Open the video URL in a new tab for download
      final url = video.videoUrl ?? video.cloudFrontUrl;
      if (url != null && url.isNotEmpty) {
        html.window.open(url, '_blank');
      }
    } catch (e) {
      print('Web download error: $e');
    }
  }

  /// Check if a video can be downloaded on web
  static bool canDownload(Video video) {
    if (!kIsWeb) return false;
    final url = video.videoUrl ?? video.cloudFrontUrl;
    return url != null && url.isNotEmpty;
  }

  /// Show download instructions for web users
  static String getDownloadInstructions() {
    return 'To download this video, right-click on the video player and select "Save video as..." from the context menu.';
  }
}