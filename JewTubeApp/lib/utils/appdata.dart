import 'package:algolia/algolia.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/video_watch_info.dart';
import 'package:jewtubefirestore/core/model/videocategory.dart';
import 'package:jewtubefirestore/utils/config/app_config.dart';

// load these values from main
late String accessKey;
late String secretKey;
late String baseUrl;
late String bucketName;

// AWSPath.urlFromVideo(Video video) => '$baseUrl/${video.channelID}/videos/${video.id}.mp4';
// AWSPath.thumbnailFromVideo(Video video) => '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';
// AWSPath.channelAvatarURL(String channelID) => '$baseUrl/$channelID/avatar/$channelID.png';
// AWSPath.categoryImageUrl(String categoryID) => '$baseUrl/categories/avatar/$categoryID.png';
// ///
// AWSPath.adImageUrl(String adId) => '$baseUrl/ads/avatar/$adId.png';

// urlFromM3U8Video(Video video) => '$baseUrl/${video.channelID}/videos/${video.id}.m3u8';
// AWSPath.thumbnailFromVideoThumbnailId(Video video, String thumbId) => '$baseUrl/${video.channelID}/thumbnails/$thumbId.png';
// AWSPath.channelAvatarURLForOwnerChannel(String channelID, fileId) => '$baseUrl/$channelID/avatar/$fileId.png';

DateTime hlsResolutionDateTime = DateTime.parse('2022-06-08 11:25:50.834');

class AppData {
  static final scaffoldKey = GlobalKey<ScaffoldState>();

  /// Global navigator keys for nested navigators
  /// Used to push routes from video player overlay to the correct nested navigator
  static final GlobalKey<NavigatorState> homeNavigatorKey = GlobalKey<NavigatorState>();
  static final GlobalKey<NavigatorState> exploreNavigatorKey = GlobalKey<NavigatorState>();
  static final GlobalKey<NavigatorState> subscriptionNavigatorKey = GlobalKey<NavigatorState>();
  static final GlobalKey<NavigatorState> libraryNavigatorKey = GlobalKey<NavigatorState>();

  /// Current active tab index (0=Home, 1=Explore, 3=Subscriptions, 4=Library)
  static int currentTabIndex = 0;

  static bool openNewVideo = true;

  static bool isAdmin = false;
  static bool isSignedIn = false;

  /// This variable is getting updated from [Methods.isMobileDevice] and it's getting called from main.dart
  static bool isMobileDevice = true;

  static final Algolia algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  static String get kUriPrefix => AppConfig.dynamicLinksPrefix;
  static final String kvideopageLink = '/videopage?id=QWg0C7KIvl8uC3NttFGv';

  // static List<DownloadTask>? downloadTaskList = [];
  // static List<DownloadedFile> listOfDownloadedFiles = [];
  // static List<VideoModel> downloadingVideosList = [];

  static final Color unselectedColor = Colors.grey.shade700;
  static final Color selectedColor = Colors.red;

  static ThemeMode? themeMode;

  static List<VideoWatchInfo> videoWatchInfoList = [];

  static List<VideoCategory> videosCategoriesList = [
    VideoCategory(iconData: Icons.assignment, title: 'Daily Dose'),
    VideoCategory(iconData: Icons.local_florist, title: 'Torah Classes'),
    VideoCategory(iconData: Icons.movie_filter, title: 'Movies'),
    VideoCategory(iconData: Icons.music_note, title: 'Music'),
  ];

  static List<String> listOfcategories = [
    'Daily Dose',
    'Torah Classes',
    'Movies',
    'Music',
  ];

  static List<String> listOfLanguagesHomePage = [
    'All',
    'English',
    'Hebrew',
    'Spanish'
  ];

  static List<String> listOfLanguages = ['English', 'Hebrew', 'Spanish'];
  static List<String> listOfBadgesFilter = ['All', 'Verified', 'Not Verify'];

  static DateTime hlsResolutionDateTime =
      DateTime.parse('2022-06-08 11:25:50.834');

  static List<Category> categoriesList = [];

  // static List<String> categoriesList = [
  //   'Daily Dose',
  //   'Torah Classes',
  //   'Movies',
  //   'Music',
  //   'Entertainment',
  //   'Funny',
  //   'Pesaj',
  //   'Documentories',
  //   'World of kids',
  //   'Jewtube',
  //   'Recipies'
  // ];

  static List<String> adsTypeList = [
    'Whatsapp',
    'Instagram',
    'JewTube',
    'Browser'
  ];
}
