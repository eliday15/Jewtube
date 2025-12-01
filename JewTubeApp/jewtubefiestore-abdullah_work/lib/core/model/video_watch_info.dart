// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'dart:convert';


class VideoWatchInfo {
  final String videoID;
  final double watchDuration;
  VideoWatchInfo({
    required this.videoID,
    required this.watchDuration,
  });

  VideoWatchInfo copyWith({
    String? videoID,
    double? videoduration,
  }) {
    return VideoWatchInfo(
      videoID: videoID ?? this.videoID,
      watchDuration: videoduration ?? this.watchDuration,
    );
  }

  Map<String, dynamic> toMap() {
    return <String, dynamic>{
      'videoID': videoID,
      'watchDuration': watchDuration,
    };
  }

  factory VideoWatchInfo.fromMap(Map<String, dynamic> map) {
    return VideoWatchInfo(
      videoID: map['videoID'] as String,
      watchDuration: map['watchDuration'].toDouble(),
    );
  }

  String toJson() => json.encode(toMap());

  factory VideoWatchInfo.fromJson(String source) =>
      VideoWatchInfo.fromMap(json.decode(source) as Map<String, dynamic>);

  @override
  String toString() =>
      'VideoWatchInfo(videoID: $videoID, videoduration: $watchDuration)';

  @override
  bool operator ==(covariant VideoWatchInfo other) {
    if (identical(this, other)) return true;

    return other.videoID == videoID && other.watchDuration == watchDuration;
  }

  @override
  int get hashCode => videoID.hashCode ^ watchDuration.hashCode;
}
