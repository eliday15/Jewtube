import 'package:dio/dio.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';

class CDownloadTask {
  final DownloadType type;
  final String id;
  final String url;
  final String fileName;
  final Video video;
  final Channel channel;
  int progress;
  DownloadTaskStatus status;
  int downloadedBytes;
  CancelToken? cancelToken;
  ConversionPhase conversionPhase; // Track if converting or downloading

  CDownloadTask({
    required this.type,
    required this.id,
    required this.url,
    required this.fileName,
    required this.video,
    required this.channel,
    this.progress = 0,
    this.status = DownloadTaskStatus.undefined,
    this.downloadedBytes = 0,
    this.cancelToken,
    this.conversionPhase = ConversionPhase.none,
  });

  Map<String, dynamic> toJson() => {
    'type': type.name,
    'id': id,
    'url': url,
    'fileName': fileName,
    'video': video.toJson(),
    'channel': channel.toJson(),
    'progress': progress,
    'status': status.name,
    'downloadedBytes': downloadedBytes,
    'conversionPhase': conversionPhase.name,
  };

  static CDownloadTask fromJson(Map<String, dynamic> json) => CDownloadTask(
    type: DownloadType.values.firstWhere((e) => e.name == json['type']),
    id: json['id'],
    url: json['url'],
    fileName: json['fileName'],
    video: Video.fromJson(json['video']),
    channel: Channel.fromJsonWithoutId(json['channel']),
    progress: json['progress'],
    status: DownloadTaskStatus.values.firstWhere((e) => e.name == json['status']),
    downloadedBytes: json['downloadedBytes'],
    conversionPhase: json['conversionPhase'] != null
        ? ConversionPhase.values.firstWhere((e) => e.name == json['conversionPhase'])
        : ConversionPhase.none,
  );
}

@pragma('vm:entry-point')
enum DownloadType {
  video,
  audio,
}

@pragma('vm:entry-point')
enum DownloadTaskStatus {
  /// Status of the task is either unknown or corrupted.
  undefined,

  /// The task is scheduled, but is not running yet.
  enqueued,

  /// The task is in progress.
  running,

  /// The task has completed successfully.
  complete,

  /// The task has failed.
  failed,

  /// The task was canceled and cannot be resumed.
  canceled,

  /// The task was paused and can be resumed
  paused;

  /// Creates a new [DownloadTaskStatus] from an [int].
  factory DownloadTaskStatus.fromInt(int value) {
    switch (value) {
      case 0:
        return DownloadTaskStatus.undefined;
      case 1:
        return DownloadTaskStatus.enqueued;
      case 2:
        return DownloadTaskStatus.running;
      case 3:
        return DownloadTaskStatus.complete;
      case 4:
        return DownloadTaskStatus.failed;
      case 5:
        return DownloadTaskStatus.canceled;
      case 6:
        return DownloadTaskStatus.paused;
      default:
        throw ArgumentError('Invalid value: $value');
    }
  }
}

@pragma('vm:entry-point')
enum ConversionPhase {
  /// Not converting - either video download or already converted audio
  none,

  /// Converting video to audio on server
  converting,

  /// Downloading the converted audio file
  downloading,
}