import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/video.dart';

class Channel {
  Channel({
    this.id = '',
    required this.channelName,
    required this.profileurl,
    this.recentVideosList = const [],
    this.subscriberlist = const [],
    this.fakeSubscribers,
    this.ownerID,
    this.numberofcounts = 0,
    this.status = ReviewStatus.underreview,
    this.createdAt,
    this.isSubscribed = false,
  });

  String channelName;
  String profileurl;
  List<dynamic> subscriberlist;
  int? fakeSubscribers;
  List<Video> recentVideosList;
  DateTime? recentUploadTime;
  String id;
  int numberofcounts;
  String? ownerID;
  ReviewStatus status;
  List<String>? rejectionReasonList;
  DateTime? createdAt;
  DateTime? approvedAt;
  bool isSubscribed;

  Map<String, dynamic> toJson() {
    return {
      'channelname': channelName,
      'profileurl': profileurl,
      'subscriberlist': [],
      'fakeSubscribers': fakeSubscribers,
      'owner': ownerID,
      'status': statusToString(status),
      'createdAt': createdAt?.toIso8601String(),
    };
  }

  Map<String, dynamic> updateToMap() {
    return {
      'numberofcounts': numberofcounts + 1,
      'recentUploadTime': recentUploadTime,
      'recentvideoslist':
          recentVideosList.map((video) => video.recenttoMap()).toList()
    };
  }

  Channel.fromJson(map, {required this.id})
      : channelName = map['channelname'] ?? '',
        profileurl = map['profileurl'] ?? '',
        numberofcounts =
            map['numberofcounts'] != null ? map['numberofcounts'] : 0,
        recentUploadTime = _parseDateTime(map['recentUploadTime']),
        recentVideosList = map['recentvideoslist'] != null
            ? List<Video>.from(
                map["recentvideoslist"].map((item) => Video.fromJson(item)))
            : [],
        subscriberlist =
            map['subscriberlist'] != null ? map["subscriberlist"] : [],
        fakeSubscribers = map['fakeSubscribers'],
        ownerID = map['owner'],
        status = map['status'] != null
            ? reviewStatusFromString(map['status'])
            : ReviewStatus.approved,
        rejectionReasonList = map['rejectionReasonList'] != null
            ? List<String>.from(map['rejectionReasonList'])
            : null,
        createdAt = _parseDateTime(map['createdAt']),
        approvedAt = _parseDateTime(map['approvedAt']),
        isSubscribed = false;

  Channel.fromJsonWithoutId(map)
      : id = map['id'] ?? '',
        channelName = map['channelname'] ?? '',
        profileurl = map['profileurl'] ?? '',
        numberofcounts =
            map['numberofcounts'] != null ? map['numberofcounts'] : 0,
        recentUploadTime = _parseDateTime(map['recentUploadTime']),
        recentVideosList = map['recentvideoslist'] != null
            ? List<Video>.from(
                map["recentvideoslist"].map((item) => Video.fromJson(item)))
            : [],
        subscriberlist =
            map['subscriberlist'] != null ? map["subscriberlist"] : [],
        fakeSubscribers = map['fakeSubscribers'],
        ownerID = map['owner'],
        status = map['status'] != null
            ? reviewStatusFromString(map['status'])
            : ReviewStatus.approved,
        rejectionReasonList = map['rejectionReasonList'] != null
            ? List<String>.from(map['rejectionReasonList'])
            : null,
        createdAt = _parseDateTime(map['createdAt']),
        approvedAt = _parseDateTime(map['approvedAt']),
        isSubscribed = false;

  /// Helper to parse DateTime from either Firestore Timestamp or ISO string
  static DateTime? _parseDateTime(dynamic value) {
    if (value == null) return null;
    if (value is String) {
      return DateTime.tryParse(value);
    }
    // Firestore Timestamp
    try {
      return value.toDate();
    } catch (_) {
      return null;
    }
  }

  /// Factory constructor for REST API responses from Laravel backend
  /// This is used when migrating from Firebase to MySQL backend
  Channel.fromApi(Map<String, dynamic> json)
      : id = json['firebase_id']?.toString() ?? json['id']?.toString() ?? '',
        channelName = json['channel_name'] ?? json['name'] ?? '',
        profileurl = json['profile_image_url'] ?? json['avatar_url'] ?? '',
        subscriberlist = [], // Not included in API response
        fakeSubscribers = json['subscriber_count'] ?? json['fake_subscribers'] ?? 0,
        recentVideosList = [], // Not included in list response
        numberofcounts = json['video_count'] ?? 0,
        ownerID = json['owner']?['firebase_id'] ?? null,
        status = _parseStatus(json['status']),
        rejectionReasonList = json['rejection_reasons'] != null
            ? List<String>.from(json['rejection_reasons'] ?? [])
            : null,
        createdAt =
            json['created_at'] != null ? DateTime.parse(json['created_at']) : null,
        approvedAt =
            json['approved_at'] != null ? DateTime.parse(json['approved_at']) : null,
        isSubscribed = json['is_subscribed'] ?? false;

  static ReviewStatus _parseStatus(dynamic status) {
    if (status == null) return ReviewStatus.underreview;
    if (status is String) {
      switch (status.toLowerCase()) {
        case 'approved':
          return ReviewStatus.approved;
        case 'rejected':
          return ReviewStatus.rejected;
        case 'pending':
        case 'underreview':
        default:
          return ReviewStatus.underreview;
      }
    }
    return ReviewStatus.underreview;
  }



  // Channel.fromMapForDeletion(map, {required this.id})
  //     : channelName = map['channelname'],
  //       profileurl = map['profileurl'],
  //       numberofcounts =
  //           map['numberofcounts'] != null ? map['numberofcounts'] : 0,
  //       recentUploadTime = map['recentUploadTime'] != null
  //           ? map['recentUploadTime'].toDate()
  //           : null,
  //       recentVideosList = map['recentvideoslist'] != null
  //           ? List<Video>.from(map["recentvideoslist"]
  //               .map((item) => Video.recentFromMapForDelete(item)))
  //           : [],
  //       subscriberlist =
  //           map['subscriberlist'] != null ? map["subscriberlist"] : [];
}
