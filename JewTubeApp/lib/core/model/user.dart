import 'package:flutter/foundation.dart';
import 'package:jewtubefirestore/core/model/video.dart';

class AppUser with ChangeNotifier {
  String? firstname;
  String? lastname;
  String? email;
  String? profileurl;
  bool? isAdmin;
  List<String> subscribedTo = [];
  List<Video> recentWatchVideos = [];
  // make this value true when user create first channel
  // bool isChannelOwner = false;
  int? channelsCount;
  String? userId;

  String get name => '${firstname ?? ''}${lastname ?? ''}';

  AppUser({
    this.firstname,
    this.lastname,
    this.email,
    this.profileurl,
    this.isAdmin,
    // this.isChannelOwner = true,
    this.channelsCount = 0,
    this.userId,
  });

  void updateCurrentUserData(AppUser user, {bool isNotify = false}) {
    firstname = user.firstname;
    lastname = user.lastname;
    email = user.email;
    profileurl = user.profileurl;
    isAdmin = user.isAdmin;
    subscribedTo = user.subscribedTo;
    recentWatchVideos = user.recentWatchVideos;
    // isChannelOwner = user.isChannelOwner;
    channelsCount = user.channelsCount ?? 0;
    userId = user.userId;
    if (isNotify) notifyListeners();
  }

  void channelCountIncrment(int value) {
    channelsCount = channelsCount ?? 0 + value;
    notifyListeners();
  }

  Map<String, dynamic> basicInfoToMap() {
    return {
      'name': firstname,
      'lastname': lastname,
      'profileurl': profileurl,
      'userId': userId
    };
  }

  Map<String, dynamic> toMap() {
    return {
      'name': firstname,
      'lastname': lastname,
      'email': email,
      'profileurl': profileurl,
      'isadmin': isAdmin,
      'subscribedTo': [],
      // 'isChannelOwner': isChannelOwner,
      'channelsCount': channelsCount ?? 0,
      'userId': userId
    };
  }

  // Constructor for API responses
  AppUser.fromApi(Map<String, dynamic> map)
      : firstname = map['name'],
        lastname = map['lastname'],
        email = map['email'],
        profileurl = map['profileurl'],
        isAdmin = map['isadmin'] ?? false,
        subscribedTo =
            map['subscribedTo'] != null ? List.from(map['subscribedTo']) : [],
        channelsCount = map['channelsCount'] ?? 0,
        recentWatchVideos = map['recent_watch_videos'] != null
            ? List<Video>.from(
                map["recent_watch_videos"].map((video) => Video.fromJson(video)))
            : [],
        userId = map['userId'];

  // Legacy constructor for backward compatibility
  AppUser.fromMap(Map<String, dynamic> map)
      : firstname = map['name'],
        lastname = map['lastname'],
        email = map['email'],
        profileurl = map['profileurl'],
        isAdmin = map['isadmin'] ?? false,
        subscribedTo =
            map['subscribedTo'] != null ? List.from(map['subscribedTo']) : [],
        channelsCount = map['channelsCount'] ?? 0,
        recentWatchVideos = map['recent_watch_videos'] != null
            ? List<Video>.from(
                map["recent_watch_videos"].map((video) => Video.fromJson(video)))
            : [],
        userId = map['userId'];
  AppUser.fromMapAlgolia(Map map)
      : firstname = map['name'],
        email = map['email'],
        profileurl = map['profileurl'],
        isAdmin = map['isadmin'] ?? false,
        subscribedTo =
            map['subscribedTo'] != null ? List.from(map['subscribedTo']) : [],
        // isChannelOwner = map['isChannelOwner'] ?? false,
        channelsCount = map['subscribedTo'] != null ? map['subscribedTo'] : 0,
        recentWatchVideos = map['recent_watch_videos'] != null
            ? List<Video>.from(
                map["recent_watch_videos"].map((video) => Video.fromJson(video)))
            : [],
        userId = map['userId'];
  toggleSubscribedList(String channelid) {
    if (subscribedTo.contains(channelid)) {
      subscribedTo.remove(channelid);
    } else {
      subscribedTo.add(channelid);
    }
    notifyListeners();
  }

  removeVideoFromWatchList(Video video) {
    recentWatchVideos.removeWhere((element) => element.id == video.id);
    // Note: Watch history removal should be handled via IVideoRepository.removeFromWatchHistory()
    notifyListeners();
  }
}
