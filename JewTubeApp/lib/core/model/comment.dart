
import '../enum/channel_status.dart';

class Comment {
  String? id;
  String videoId;
  String userId;
  String comment;
  List<String> likedBy;
  List<String> dislikedBy;
  DateTime commentTime;
  bool edited;
  ReviewStatus status;

  Comment({
    this.id,
    required this.videoId,
    required this.userId,
    required this.comment,
    required this.likedBy,
    required this.dislikedBy,
    required this.commentTime,
    required this.edited,
    this.status = ReviewStatus.underreview,
  });

  Map<String, dynamic> toMap() {
    return <String, dynamic>{
      'id': id,
      'videoId': videoId,
      'userId': userId,
      'comment': comment,
      'likedBy': likedBy,
      'dislikedBy': dislikedBy,
      'commentTime': commentTime,
      'edited': edited,
      'status': statusToString(status),
    };
  }

  Comment.fromMap(map)
      : id = map['id'],
        videoId = map['videoId'],
        userId = map['userId'],
        comment = map['comment'],
        likedBy = List<String>.from(map['likedBy']),
        dislikedBy = List<String>.from(map['dislikedBy']),
        commentTime = _parseCommentTime(map['commentTime']),
        edited = map['edited'] ?? false,
        status = reviewStatusFromString(map['status']) ?? ReviewStatus.approved;

  // Helper method to parse commentTime from ISO 8601 string
  static DateTime _parseCommentTime(dynamic value) {
    if (value == null) {
      return DateTime.now();
    } else if (value is String) {
      // ISO 8601 string (from Laravel web platform)
      return DateTime.parse(value);
    } else {
      // Fallback for unexpected types
      return DateTime.now();
    }
  }


  // Factory constructor for API JSON response (Laravel backend)
  factory Comment.fromJson(Map<String, dynamic> json) {
    return Comment(
      id: json['firebase_id']?.toString() ?? json['id']?.toString(),
      videoId: json['video_id']?.toString() ?? '',
      userId: json['user_id']?.toString() ?? '',
      comment: json['comment_text']?.toString() ?? '',
      likedBy: json['is_liked'] == true ? [json['user_id']?.toString() ?? ''] : [],
      dislikedBy: [],
      commentTime: json['created_at'] != null
          ? DateTime.parse(json['created_at'])
          : DateTime.now(),
      edited: json['updated_at'] != null && json['created_at'] != null
          ? json['updated_at'] != json['created_at']
          : false,
      status: _parseStatusFromApi(json['status']),
    );
  }

  // Helper to parse status from API response
  static ReviewStatus _parseStatusFromApi(dynamic status) {
    if (status == null) return ReviewStatus.underreview;
    final statusStr = status.toString().toLowerCase();
    switch (statusStr) {
      case 'approved':
        return ReviewStatus.approved;
      case 'rejected':
        return ReviewStatus.rejected;
      case 'underreview':
      case 'pending':
      default:
        return ReviewStatus.underreview;
    }
  }
}

reviewStatusFromString(String channelStatus) {
  switch (channelStatus) {
    case 'underreview':
      return ReviewStatus.underreview;
    case 'approved':
      return ReviewStatus.approved;
    case 'rejected':
      return ReviewStatus.rejected;
  }
}