import 'dart:math';
import 'package:flutter_downloader/flutter_downloader.dart';

class Video {
  String? id;
  String channelID;
  String channelName;
  String? channelImage;
  int? channelSubscriberCount;
  String videoTitle;
  String category;
  String language;
  String? videoURL;
  String? audioURL;
  String? thumbNail;
  double? videoduration;
  DateTime? uploadTime;
  bool? isMp4 = true;

  int? views = 0;
  int likeCount = 0;
  int commentCount = 0;
  DateTime? recentWatchTime;
  bool isPublic = true;

  /// Returns true if this is an audio-only lecture (has audioURL but no videoURL)
  bool get isAudioOnly => (videoURL == null || videoURL!.isEmpty) && (audioURL != null && audioURL!.isNotEmpty);

  /// Getter for backwards compatibility with camelCase naming
  String? get videoUrl => videoURL;

  /// Getter for CloudFront URL (uses videoURL since we migrated from S3 to CloudFront)
  String? get cloudFrontUrl => videoURL;

  /// Validates if this video has all required fields to be displayed
  /// Returns true if video is valid and can be displayed, false if corrupted/incomplete
  bool get isValid {
    // Check essential fields that must exist
    if (channelID == null || channelID.isEmpty) return false;
    if (channelName == null || channelName.isEmpty) return false;
    if (videoTitle == null || videoTitle.isEmpty) return false;
    if (category == null || category.isEmpty) return false;
    if (language == null || language.isEmpty) return false;

    // Reject placeholder/corrupted titles
    final String title = videoTitle.trim().toLowerCase();
    if (title == 'video deleted' ||
        title == 'deleted' ||
        title == 'untitled' ||
        title == 'no title' ||
        title == 'null' ||
        title == 'undefined') {
      return false;
    }

    // For audio-only content, audioURL is required
    if (isAudioOnly) {
      if (audioURL == null || audioURL!.isEmpty) return false;
    } else {
      // For video content, videoURL is required
      if (videoURL == null || videoURL!.isEmpty) return false;
    }

    // Thumbnail is optional for audio-only, but recommended for videos
    // We'll allow videos without thumbnails but they should have at least URL

    return true;
  }

  Video({
    required this.channelID,
    required this.channelName,
    required this.category,
    required this.language,
    required this.videoTitle,
    this.channelImage,
    this.channelSubscriberCount,
    this.videoURL,
    this.audioURL,
    this.videoduration,
    this.uploadTime,
    this.thumbNail,
    this.id,
    this.isMp4,
    this.views,
    this.likeCount = 0,
    this.commentCount = 0,
    this.recentWatchTime,
    this.isPublic = false,
  });

  Map<String, dynamic> toJson() {
    int randomValue = Random().nextInt(1000000);

    return {
      'id': id,
      'channelID': channelID,
      'channelName': channelName,
      'channelImage': channelImage,
      'videoTitle': videoTitle,
      'videoURL': videoURL,
      'audioURL': audioURL,
      'category': category,
      'language': language,
      'videoduration': videoduration,
      'thumbNail': thumbNail,
      'uploadTime': uploadTime?.toIso8601String(),
      'isMp4': isMp4 ?? true,
      'views': views,
      'isPublic': isPublic,
      'random': randomValue,
    };
  }

  /// Add video to [Channel.recentVideosList]
  ///
  /// Removing data from firebase array with [DateTime] doesn't work
  Map<String, dynamic> recenttoMap() {
    return {
      'id': id,
      'channelID': channelID,
      'channelName': channelName,
      'channelImage': channelImage,
      'videoTitle': videoTitle,
      'videoURL': videoURL,
      'audioURL': audioURL,
      'category': category,
      'language': language,
      'videoduration': videoduration,
      'thumbNail': thumbNail,
      'isMp4': isMp4 ?? true,
      'recentWatchTime': DateTime.now(),
    };
  }

  /// This method will help us delete videos from recent list
  static recentFromMapForDelete(map) {
    return Video(
      id: map['id'] ?? '',
      channelID: map['channelID'] != null ? map['channelID'] : null,
      channelName: map['channelName'] != null ? map['channelName'] : null,
      channelImage: map['channelImage'] != null ? map['channelImage'] : null,
      videoTitle: map['videoTitle'] != null ? map['videoTitle'] : null,
      videoURL: map['videoURL'] != null ? map['videoURL'] : null,
      audioURL: map['audioURL'] != null ? map['audioURL'] : null,
      category: map['category'] != null ? map['category'] : null,
      language: map['language'] != null ? map['language'] : 'English',
      videoduration:
      map['videoduration'] != null ? map['videoduration'].toDouble() : null,
      isMp4: map['isMp4'] ?? true,
      recentWatchTime: map['recentWatchTime'] != null
          ? map['recentWatchTime'].toDate()
          : null,
      thumbNail:
      map['customThumb'] != null ? map['customThumb'] : map['thumbNail'],
    );
  }

  Map<String, dynamic> recenttoMapForRemove() {
    final Map<String, dynamic> _data = {};
    print("watch time recetn #$recentWatchTime");
    if (recentWatchTime != null) {
      _data.addAll({'recentWatchTime': recentWatchTime});
    }
    _data.addAll({
      'id': id,
      'channelID': channelID,
      'channelName': channelName,
      'channelImage': channelImage,
      'videoTitle': videoTitle,
      'videoURL': videoURL,
      'audioURL': audioURL,
      'category': category,
      'language': language,
      'videoduration': videoduration,
      'thumbNail': thumbNail,
      'isMp4': isMp4 ?? true,
    });
    return _data;
  }

  Video.fromJson(
      map, {
        String? videoid,
      })  : id = videoid != null ? videoid : map['id'],
        channelID = map['channelID'] != null ? map['channelID'] : null,
        channelName = map['channelName'] != null ? map['channelName'] : null,
        channelImage = map['channelImage'] != null ? map['channelImage'] : null,
        videoTitle = map['videoTitle'] != null ? map['videoTitle'] : null,
        videoURL = map['videoURL'] != null ? map['videoURL'] : null,
        audioURL = map['audioURL'] != null ? map['audioURL'] : null,
        category = map['category'] != null ? map['category'] : null,
        language = map['language'] != null ? map['language'] : 'English',
        views = map['views'] ?? 0,
        uploadTime = map['uploadTime'] != null
            ? (map['uploadTime'] is String
                ? DateTime.parse(map['uploadTime'])
                : map['uploadTime'].toDate())
            : null,
        videoduration = map['videoduration'] != null
            ? map['videoduration'].toDouble()
            : null,
        isMp4 = map['isMp4'] ?? true,
        thumbNail =
        map['customThumb'] != null ? map['customThumb'] : map['thumbNail'],
        isPublic = map['isPublic'] != null ? map['isPublic'] : true;

  Video.recentFromMap(
      map, {
        String? videoid,
      })  : id = videoid != null ? videoid : map['id'],
        channelID = map['channelID'] != null ? map['channelID'] : null,
        channelName = map['channelName'] != null ? map['channelName'] : null,
        channelImage = map['channelImage'] != null ? map['channelImage'] : null,
        videoTitle = map['videoTitle'] != null ? map['videoTitle'] : null,
        videoURL = map['videoURL'] != null ? map['videoURL'] : null,
        audioURL = map['audioURL'] != null ? map['audioURL'] : null,
        category = map['category'] != null ? map['category'] : null,
        language = map['language'] != null ? map['language'] : 'English',
        views = map['views'] ?? 0,
        uploadTime = map['uploadTime'] != null
            ? (map['uploadTime'] is String
                ? DateTime.parse(map['uploadTime'])
                : map['uploadTime'].toDate())
            : null,
        videoduration = map['videoduration'] != null
            ? map['videoduration'].toDouble()
            : null,
        isMp4 = map['isMp4'] ?? true,
        recentWatchTime = map['recentWatchTime'] != null
            ? map['recentWatchTime'].toDate()
            : null,
        thumbNail =
        map['customThumb'] != null ? map['customThumb'] : map['thumbNail'];

  Video.fromAlgoliaMap(map)
      : id = map['id'] != null ? map['id'] : null,
        channelID = map['channelID'] != null ? map['channelID'] : null,
        channelName = map['channelName'] != null ? map['channelName'] : null,
        channelImage = map['channelImage'] != null ? map['channelImage'] : null,
        videoTitle = map['videoTitle'] != null ? map['videoTitle'] : null,
        videoURL = map['videoURL'] != null ? map['videoURL'] : null,
        audioURL = map['audioURL'] != null ? map['audioURL'] : null,
        category = map['category'] != null ? map['category'] : null,
        language = map['language'] != null ? map['language'] : 'English',
        videoduration = map['videoduration'] != null
            ? map['videoduration'].toDouble()
            : null,
        isMp4 = map['isMp4'] ?? true,
        thumbNail =
        map['customThumb'] != null ? map['customThumb'] : map['thumbNail'];

  /// Factory constructor for REST API responses from Laravel backend
  /// This is used when migrating from Firebase to MySQL backend
  Video.fromApi(Map<String, dynamic> json)
      : id = json['firebase_id']?.toString() ?? json['id']?.toString() ?? '',
        channelID = json['channel']['firebase_id']?.toString() ??
                    json['channel']['id']?.toString() ?? '',
        channelName = json['channel']['name'] ?? '',
        channelImage = json['channel']['avatar_url'] ?? '',
        channelSubscriberCount = json['channel']['subscriber_count'] ?? 0,
        videoTitle = json['title'] ?? '',
        category = 'Unknown', // Category will be fetched separately
        language = json['language'] ?? 'English',
        videoURL = json['video_url'] ?? '',
        audioURL = json['audio_url'],
        videoduration = json['duration_seconds']?.toDouble() ??
            (json['duration_ms'] != null ? (json['duration_ms'] / 1000.0) : null),
        isMp4 = json['is_mp4'] ?? true,
        views = json['view_count'] ?? 0,
        likeCount = json['like_count'] ?? 0,
        commentCount = json['comment_count'] ?? 0,
        uploadTime = json['upload_time'] != null
            ? DateTime.parse(json['upload_time'])
            : null,
        thumbNail = json['thumbnail_url'] ?? '',
        isPublic = true;


  Video copyWith({
    String? id,
    String? channelID,
    String? channelName,
    String? channelImage,
    String? videoTitle,
    String? category,
    String? language,
    String? videoURL,
    String? thumbNail,
    double? videoduration,
    DateTime? uploadTime,
    int? views,
    DateTime? recentWatchTime,
    bool? isPublic,
    String? downloadTaskID,
    DownloadTaskStatus? downloadTaskStatus,
    int? downloadProgress,
    String? audioDownloadTaskID,
    DownloadTaskStatus? audioDownloadTaskStatus,
    int? audioDownloadProgress,
  }) {
    return Video(
      id: id ?? this.id,
      channelID: channelID ?? this.channelID,
      channelName: channelName ?? this.channelName,
      channelImage: channelImage ?? this.channelImage,
      videoTitle: videoTitle ?? this.videoTitle,
      category: category ?? this.category,
      language: language ?? this.language,
      videoURL: videoURL ?? this.videoURL,
      thumbNail: thumbNail ?? this.thumbNail,
      videoduration: videoduration ?? this.videoduration,
      uploadTime: uploadTime ?? this.uploadTime,
      isMp4: isMp4 ?? this.isMp4,
      views: views ?? this.views,
      recentWatchTime: recentWatchTime ?? this.recentWatchTime,
      isPublic: isPublic ?? this.isPublic,
    );
  }
}
