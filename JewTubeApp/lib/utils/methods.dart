import 'dart:io';
import 'dart:math';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_easy_dialogs/flutter_easy_dialogs.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:gallery_picker/gallery_picker.dart';
import 'package:in_app_purchase/in_app_purchase.dart';
import 'package:intl/intl.dart';
import 'package:jewtubefirestore/core/enum/content_type.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/courses/course.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/courses/payment_service.dart';
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:path_provider/path_provider.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:share_plus/share_plus.dart';
import 'package:video_thumbnail/video_thumbnail.dart';
import '../core/model/comment.dart';
import '../core/viewmodels/theme_provider_view_model.dart';
import '../generated/l10n.dart';
import '../screens/video_player_2/local_widgets/comments_modal.dart';
import '../screens/video_player_2/local_widgets/comments_modal_v2.dart';
import '../screens/video_player_2/player/player_controller.dart';
import 'appdata.dart';

class Methods {
  static showSnackbar(context, {required message}) {
    // scafoldKey.currentState.showSnackBar(SnackBar(content: Text(message)));
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  static Future<void> chooseFileFromGallery(BuildContext context,
      {FileType fileType = FileType.image}) async {
    try {
      final imagePicker =
          Provider.of<FilePickerViewModel>(context, listen: false);
      await imagePicker.pickFile(fileType: fileType);
    } catch (e) {
      print(e.toString());
    }
  }

  static showAlertDialog({@required context, @required dialog}) {
    showDialog(context: context, builder: (context) => dialog);
  }

  static showLoadingDialog({@required context}) {
    showDialog(context: context, builder: (context) => const Center(child: spinkitcircle));
  }

  static showToast(
      {required String? message, toastLenght = Toast.LENGTH_SHORT}) {
    Fluttertoast.showToast(
      msg: message != null ? message : 'Unexpected error',
      toastLength: toastLenght,
      gravity: ToastGravity.BOTTOM,
      backgroundColor: Colors.red,
      textColor: Colors.white,
      fontSize: 16.0,
    );
  }

  // static shareLink({required Video video}) {
  //   Share.share(video.videoURL.toString());
  // }

  // static shareVideoLink(String videoLink) {
  //   Share.share(videoLink.toString());
  // }
  static Future<void> shareVideoLink(String link) async {
    if ((defaultTargetPlatform == TargetPlatform.iOS) ||
        (defaultTargetPlatform == TargetPlatform.android)) {
      if (link.isNotEmpty) {
        Share.share(link);
      }
    } else {
      Methods.showToast(
        message: "Share feature is not supported on web",
        toastLenght: Toast.LENGTH_LONG,
      );
    }
  }

  // static Future<String> createDynamicLink(bool short, String link) async {
  //   final DynamicLinkParameters parameters = DynamicLinkParameters(
  //     uriPrefix: kUriPrefix,
  //     link: Uri.parse(kUriPrefix + link),
  //     androidParameters: AndroidParameters(
  //       packageName: 'com.example.jewtubefirestore',
  //       minimumVersion: 0,
  //     ),
  //     iosParameters: IOSParameters(
  //       bundleId: 'com.jew.jewtube',
  //       minimumVersion: '1.0.1',
  //       appStoreId: '1520428517',
  //     ),
  //   );

  //   Uri url;
  //   if (short) {
  //     // final ShortDynamicLink shortLink = await parameters.buildShortLink();
  //     // url = shortLink.shortUrl;
  //     url = parameters.link;
  //   } else {
  //     // url = await parameters.buildUrl();
  //     url = parameters.link;
  //   }
  //   return url.toString();
  // }

  static navigateToPage(context, page) {
    Navigator.push(context, MaterialPageRoute(builder: (builder) => page));
  }

  static navigateAndReplacePage(context, page) {
    Navigator.pushReplacement(
        context, MaterialPageRoute(builder: (builder) => page));
  }

  static ContentType getContentType(String contenttype) {
    if (contenttype.split("/")[0] == 'video') return ContentType.VIDEO;
    // if (contenttype.split("/")[0] == 'image/png' ||
    //     contenttype.split("/")[0] == 'image/jpeg') return ContentType.IMAGE;
    return ContentType.IMAGE;
  }

  int parseTimeString(String string, {int currentLayer = 0}) {
    if ((string.length) == 0) return 0;
    String splitString = currentLayer == 0 ? "." : ":";
    String substring = string.substring(string.lastIndexOf(splitString) + 1);
    if (currentLayer == 0) {
      while (substring.length < 3) {
        substring += "0";
      }
    }
    int parsed = int.tryParse(substring) ?? 0;
    Duration duration;
    switch (currentLayer) {
      case 0:
        duration = Duration(milliseconds: parsed);
        break;
      case 1:
        duration = Duration(seconds: parsed);
        break;
      case 2:
        duration = Duration(minutes: parsed);
        break;
      case 3:
        duration = Duration(hours: parsed);
        break;
      default:
        duration = Duration(hours: parsed);
    }
    return duration.inMilliseconds +
        parseTimeString(
            string.substring(
                0,
                string.lastIndexOf(splitString) == -1
                    ? 0
                    : string.lastIndexOf(splitString)),
            currentLayer: currentLayer + 1);
  }

  static String timeToString(int millis) {
    print('miliseconds: ' + millis.toString());
    Duration duration = Duration(milliseconds: millis);
    String result = duration.toString();
    while (result.substring(result.length - 1) == "0") {
      result = result.substring(0, result.length - 1);
    }
    if (result.substring(result.length - 1) == ".") result += "0";
    return result;
  }

  /// Format seconds to H:MM:SS or M:SS format
  /// This is the correct method to use with API data (duration_seconds)
  /// Example: 1047 seconds -> "17:27"
  static String secondsToHMS(double seconds) {
    Duration duration = Duration(seconds: seconds.toInt());

    var secs = duration.inSeconds;
    final days = secs ~/ Duration.secondsPerDay;
    secs -= days * Duration.secondsPerDay;
    final hours = secs ~/ Duration.secondsPerHour;
    secs -= hours * Duration.secondsPerHour;
    final minutes = secs ~/ Duration.secondsPerMinute;
    secs -= minutes * Duration.secondsPerMinute;

    final List<String> tokens = [];
    if (days == 0 && hours == 0 && minutes == 0) {
      if (secs < 10) {
        tokens.add('0:0$secs');
      } else {
        tokens.add('0:$secs');
      }
      return tokens.join(':');
    } else {
      if (days != 0) {
        tokens.add('$days');
      }
      if (tokens.isNotEmpty || hours != 0) {
        tokens.add('$hours');
      }
      if (tokens.isNotEmpty || minutes != 0) {
        if (minutes < 10) {
          tokens.add('0$minutes');
        } else {
          tokens.add('$minutes');
        }
      }
      if (secs < 10) {
        tokens.add('0$secs');
      } else {
        tokens.add('$secs');
      }

      return tokens.join(':');
    }
  }

  /// @deprecated Use secondsToHMS() instead for API data
  /// This method is kept for backwards compatibility with Firestore data
  static String millisecondsToHMS(double milliseconds) {
    // milliseconds = 364192.0;
    Duration duration = Duration(milliseconds: milliseconds.toInt());

    var seconds = duration.inSeconds;
    final days = seconds ~/ Duration.secondsPerDay;
    seconds -= days * Duration.secondsPerDay;
    final hours = seconds ~/ Duration.secondsPerHour;
    seconds -= hours * Duration.secondsPerHour;
    final minutes = seconds ~/ Duration.secondsPerMinute;
    seconds -= minutes * Duration.secondsPerMinute;

    final List<String> tokens = [];
    if (days == 0 && hours == 0 && minutes == 0) {
      if (seconds < 10) {
        tokens.add('0:0$seconds');
      } else {
        tokens.add('0:$seconds');
      }
      return tokens.join(':');
    } else {
      if (days != 0) {
        tokens.add('$days');
      }
      if (tokens.isNotEmpty || hours != 0) {
        tokens.add('$hours');
      }
      if (tokens.isNotEmpty || minutes != 0) {
        if (minutes < 10) {
          tokens.add('0$minutes');
        } else {
          tokens.add('$minutes');
        }
      }
      if (seconds < 10) {
        tokens.add('0$seconds');
      } else {
        tokens.add('$seconds');
      }

      return tokens.join(':');
    }
  }

  static Future<Uint8List?> compressFile(String? filepath,
      {bool isThumbnail = false}) async {
    final bytes = File(filepath!).readAsBytesSync().lengthInBytes;
    final sizeInKB = bytes / 1024;
    int quality = calculateImageQualityValue(sizeInKB, isThumbnail);

    // File compressedFile =
    //     await FlutterNativeImage.compressImage(filepath, quality: quality);
    Uint8List? compressedFile =
        await FlutterImageCompress.compressWithFile(filepath, quality: quality);

    return compressedFile;
  }

  static int calculateImageQualityValue(double sizeInKB, bool isThumbnail) {
    print('$sizeInKB KB');
    if (isThumbnail) {
      if (sizeInKB < 400)
        return 40;
      else if (sizeInKB > 400 && sizeInKB < 800)
        return 25;
      else if (sizeInKB > 800 && sizeInKB < 1200)
        return 20;
      else if (sizeInKB > 1200 && sizeInKB < 2000)
        return 15;
      else
        return 10;
    } else {
      if (sizeInKB < 400)
        return 100;
      else if (sizeInKB > 400 && sizeInKB < 800)
        return 95;
      else if (sizeInKB > 800 && sizeInKB < 1200)
        return 85;
      else if (sizeInKB > 1200 && sizeInKB < 2000)
        return 75;
      else
        return 70;
    }
  }

  //   static Future<String> buildDynamicLink() async {
  //   String url = "https://demoflutterdynamic.page.link";
  //   final DynamicLinkParameters parameters = DynamicLinkParameters(
  //     uriPrefix: url,
  //     link: Uri.parse('$url/post/56'),
  //     androidParameters: AndroidParameters(
  //       packageName: "com.example.dynamic_link_demo",
  //       minimumVersion: 0,
  //     ),
  //     iosParameters: IosParameters(
  //       bundleId: "com.example.dynamicLinkDemo",
  //       minimumVersion: '0',
  //     ),
  //     socialMetaTagParameters: SocialMetaTagParameters(
  //         description: "Once upon a time in the town",
  //         imageUrl:
  //             Uri.parse("https://flutter.dev/images/flutter-logo-sharing.png"),
  //         title: "Breaking Code's Post"),
  //   );
  //   final ShortDynamicLink dynamicUrl = await parameters.buildShortLink();
  //   return dynamicUrl.shortUrl.toString();
  // }

  static void isMobileDevice(BuildContext context) async {
    final DeviceInfoPlugin deviceInfoPlugin = DeviceInfoPlugin();
    bool isMobileDevice = true;
    if (Platform.isAndroid) {
      //#TODO: Check on android
      // final AndroidDeviceInfo androidInfo = await deviceInfoPlugin.androidInfo;
      // debugPrint("androidInfo: ${androidInfo.toMap()}");
      // The equivalent of the "smallestWidth" qualifier on Android.
      var shortestSide = MediaQuery.of(context).size.shortestSide;

      // Determine if we should use mobile layout or not, 600 here is
      // a common breakpoint for a typical 7-inch tablet.
      isMobileDevice = shortestSide < 600;
      // }
    } else if (Platform.isIOS) {
      final IosDeviceInfo iosInfo = await deviceInfoPlugin.iosInfo;
      debugPrint("iosInfo: ${iosInfo.toMap()}");
      isMobileDevice = iosInfo.model?.toLowerCase() == 'iphone';
      // if (iosInfo.isTablet) {
      //   print('Tablet device');
      // } else {
      //   print('Mobile device');
      // }
    }

    AppData.isMobileDevice = isMobileDevice;
    debugPrint("isMobileDevice: $isMobileDevice");
  }

  static Future<Uint8List?> generateVideoThumbnail(String videoPath) async {
    return await VideoThumbnail.thumbnailData(
      video: videoPath,
      imageFormat: ImageFormat.PNG,
      maxHeight: 160,
      quality: 75,
    );
  }

  static Future<String> saveFileToDisk(Uint8List bytes, String filename) async {
    final tempDir = await getTemporaryDirectory();
    final file = File('${tempDir.path}/$filename');
    await file.writeAsBytes(bytes);
    return file.path;
  }
}

/// This function will load all downloaded tasks and assign it to [AppData.downloadTaskList]
// Future<void> loadDownloadedFilesList() async {
// AppData.downloadTaskList = await FlutterDownloader.loadTasks();
//   return;
// }

checkPermission() async {
  DeviceInfoPlugin deviceInfo = DeviceInfoPlugin();
  AndroidDeviceInfo? androidInfo;

  if (Platform.isAndroid) {
    androidInfo = await deviceInfo.androidInfo;
  } else if (Platform.isIOS) {
    IosDeviceInfo iosInfo = await deviceInfo.iosInfo;
    debugPrint('iosInfo: ' + iosInfo.toMap().toString());
  }

  if (Platform.isAndroid && androidInfo!.version.sdkInt <= 28) {
    final status = await Permission.storage.status;
    if (status != PermissionStatus.granted) {
      final result = await Permission.storage.request();
      if (result == PermissionStatus.granted) {
        return true;
      }
    } else {
      return true;
    }
  } else {
    return true;
  }
  return false;
}

Future<String?> findLocalPath() async {
  String? externalStorageDirPath;
  if (Platform.isAndroid) {
    try {
      externalStorageDirPath = await getDownloadsDirectoryPath();
    } catch (e) {
      final directory = await getExternalStorageDirectory();
      externalStorageDirPath = directory?.path;
    }
  } else if (Platform.isIOS) {
    externalStorageDirPath =
        (await getApplicationDocumentsDirectory()).absolute.path;
  }
  return externalStorageDirPath;
}

Future<String?> getDownloadsDirectoryPath() async {
  final directory = await getExternalStorageDirectory();
  if (directory != null) {
    final downloadsPath = '${directory.path}/Download';
    final downloadsDir = Directory(downloadsPath);

    // Check if the directory exists, if not create it
    if (!(await downloadsDir.exists())) {
      await downloadsDir.create();
    }

    return downloadsDir.path;
  }
  return null;
}

Future<void> shareFile(String filePath) async {
  debugPrint('share file path: ' + filePath);
  await Share.shareXFiles(
    // [filePath],
    [XFile(filePath)],
    subject: 'Share Video',
    text: 'Share with friends',
  );
}

moveToChannelPage(context, {Video? video, Channel? channel, bool isFromHome = true}) {
  // If a video is playing, minimize it and use the nested navigator
  final playerController = Provider.of<PlayerController>(context, listen: false);
  NavigatorState? navigatorState;

  if (playerController.hasVideo) {
    playerController.requestMinimizeNext();
    // Use the nested navigator (HomeNavigator by default) to push the route
    // This ensures the route is pushed within the tab's navigation stack,
    // not on the root navigator which would cover the mini-player
    navigatorState = AppData.homeNavigatorKey.currentState;
  }

  final channelModel = Provider.of<ChannelViewModel>(context, listen: false);
  if (video != null) {
    channelModel.moveToChannelPage(context, video, isFromHome: isFromHome, navigatorState: navigatorState);
  } else if (channel != null) {
    channelModel.moveToChannelPage2(context, channel, isFromHome: isFromHome, navigatorState: navigatorState);
  }
}

String formatBytes(int bytes, int decimals) {
  if (bytes <= 0) return "0 B";
  const suffixes = ["B", "KB", "MB", "GB", "TB", "PB", "EB", "ZB", "YB"];
  var i = (log(bytes) / log(1024)).floor();
  return ((bytes / pow(1024, i)).toStringAsFixed(decimals)) + ' ' + suffixes[i];
}

/// Check any video in [AppData.videoWatchInfoList], if exists then load it's [watchDuration]
double watchDurationOfVideo(Video video) {
  for (var watchInfo in AppData.videoWatchInfoList) {
    if (watchInfo.videoID == video.id) {
      return watchInfo.watchDuration;
    }
  }

  debugPrint("watchDurationOfVideo Return 0");

  return 0;
}

/// Total Video width on is screensize width (430), minus 32 (side size) = 398
/// #1: First we will get [watchPercentage] from [watchDuration] and [videoDuration]
/// #2: Then we will get value of watchView width with the hlep of [watchPercentage] from [videoViewWidth]
double getVideoWatchLineWidth(Video video, {required double videoViewWidth}) {
  double videoDuration = video.videoduration!;
  double? watchDuration;

  for (var watchInfo in AppData.videoWatchInfoList) {
    if (watchInfo.videoID == video.id) {
      watchDuration = watchInfo.watchDuration;
      break; // Exit the loop early since we found a match
    }
  }

  if (watchDuration != null) {
    double watchPercentage = (watchDuration / videoDuration) * 100;
    // debugPrint("watchPercentage: $watchPercentage");
    return (watchPercentage / 100) * videoViewWidth;
  } else {
    return 0;
  }
}

String timeAgoSinceDate(DateTime dateTime, BuildContext context) {
  final now = DateTime.now();
  final difference = now.difference(dateTime);

  if (difference.inMinutes < 60) {
    return Intl.plural(
      difference.inMinutes,
      one: S.of(context).minute_ago(difference.inMinutes),
      other: S.of(context).minutes_ago(difference.inMinutes),
    );
  } else if (difference.inHours < 24) {
    return Intl.plural(
      difference.inHours,
      one: S.of(context).hour_ago(difference.inHours),
      other: S.of(context).hours_ago(difference.inHours),
    );
  } else if (difference.inDays < 7) {
    return Intl.plural(
      difference.inDays,
      one: S.of(context).day_ago(difference.inDays),
      other: S.of(context).days_ago(difference.inDays),
    );
  } else if (difference.inDays < 30) {
    final weeks = (difference.inDays / 7).floor();
    return Intl.plural(
      weeks,
      one: S.of(context).week_ago(weeks),
      other: S.of(context).weeks_ago(weeks),
    );
  } else if (difference.inDays < 365) {
    final months = (difference.inDays / 30).floor();
    return Intl.plural(
      months,
      one: S.of(context).month_ago(months),
      other: S.of(context).months_ago(months),
    );
  } else {
    final years = (difference.inDays / 365).floor();
    return Intl.plural(
      years,
      one: S.of(context).year_ago(years),
      other: S.of(context).years_ago(years),
    );
  }
}

Comment getNewComment(BuildContext context, String videoId, String userId, String commentS) {
  final comment = Comment(
    videoId: videoId,
    userId: userId,
    comment: commentS,
    likedBy: [],
    dislikedBy: [],
    commentTime: DateTime.now(),
    edited: false,
  );

  return comment;
}

/// Show comments modal - Using new REST API version (v2)
void showCommentsModal(BuildContext context, ThemeProviderViewModel themeProvider, String videoId, {Comment? comment}) {
  // Use the new REST API-based modal (v2)
  showCommentsModalV2(
    context,
    themeProvider,
    videoId,
    comment: comment,
  );
}

/// Legacy function kept for backwards compatibility
/// Can be removed once all code is migrated
void showCommentsModalLegacy(BuildContext context, ThemeProviderViewModel themeProvider, String videoId, {Comment? comment}) {
  showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (BuildContext context) {
      return CommentsModal(themeProvider: themeProvider, videoId: videoId, comment: comment);
    },
  );
}

String formatNumber(int number) {
  if (number >= 1000000) {
    return (number / 1000000).toStringAsFixed(1) + 'M';
  } else if (number >= 1000) {
    return (number / 1000).toStringAsFixed(1) + 'K';
  } else {
    return number.toString();
  }
}

Future<Uint8List?> getPickerDialog(BuildContext context, {bool pop = false}) async {
  if (pop) {
    await Future.delayed(const Duration(milliseconds: 10));
  }

  // Obtain the picker service
  final pickerService = Provider.of<FilePickerViewModel>(context, listen: false);
  pickerService.clearFilePickItem();

  // Show the selection dialog
  Uint8List? bytes = await showDialog<Uint8List>(
    context: context,
    builder: (BuildContext dialogContext) {
      return AlertDialog(
        title: const Text(
          'Select Video Source',
          style: TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.bold,
            color: Colors.blueAccent,
          ),
        ),
        content: const Text(
          'Choose a method to upload your video:',
          style: TextStyle(fontSize: 16),
        ),
        actionsAlignment: MainAxisAlignment.start, // Align buttons to the left
        actionsPadding: EdgeInsets.symmetric(horizontal: 10),
        actions: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start, // Align buttons to the left
            children: [
              _buildDialogButton(
                context: dialogContext,
                label: 'Gallery',
                icon: Icons.photo_library,
                color: Colors.green,
                onPressed: () async {
                  MediaFile? picked = await pickerService.pickVideoFromGallery(dialogContext);
                  if (picked?.type != MediaType.video) {
                    return;
                  }
                  Uint8List? bytes = await picked?.getData();
                  Navigator.pop(dialogContext, bytes);
                },
              ),
              _buildDialogButton(
                context: dialogContext,
                label: 'Camera',
                icon: Icons.camera_alt,
                color: Colors.orange,
                onPressed: () async {
                  XFile? picked = await pickerService.pickVideoFromCamera(dialogContext);
                  Uint8List? bytes = await picked?.readAsBytes();
                  Navigator.pop(dialogContext, bytes);
                },
              ),
              _buildDialogButton(
                context: dialogContext,
                label: 'Files',
                icon: Icons.insert_drive_file,
                color: Colors.blue,
                onPressed: () async {
                  FilePickerResult? picked = await pickerService.pickVideoFromFiles(dialogContext);
                  if (picked != null && picked.files.first.path != null) {
                    File file = File(picked.files.first.path!);
                    Uint8List bytes = await file.readAsBytes();
                    Navigator.pop(dialogContext, bytes);
                    return;
                  }
                  Navigator.pop(dialogContext, null);
                },
              ),
              _buildDialogButton(
                context: dialogContext,
                label: 'Cancel',
                icon: Icons.cancel,
                color: Colors.red,
                onPressed: () => Navigator.pop(dialogContext, null),
              ),
            ],
          ),
        ],
      );
    },
  );

  return bytes;
}

Widget _buildDialogButton({
  required BuildContext context,
  required String label,
  required IconData icon,
  required Color color,
  required VoidCallback onPressed,
}) {
  return Padding(
    padding: const EdgeInsets.symmetric(vertical: 8.0),
    child: ElevatedButton.icon(
      style: ElevatedButton.styleFrom(
        backgroundColor: color,
        foregroundColor: Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
      ),
      icon: Icon(icon),
      label: Text(label),
      onPressed: onPressed,
    ),
  );
}

void showCustomLoadingDialog(BuildContext context, {String? message}) {
  showDialog(
    context: context,
    barrierDismissible: false,
    barrierColor: Colors.black.withOpacity(0.4), // fondo oscuro translúcido
    builder: (BuildContext context) {
      return Dialog(
        elevation: 0,
        backgroundColor: Colors.transparent,
        child: Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.15),
                blurRadius: 20,
                offset: Offset(0, 10),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Glowing circular loader
              Container(
                width: 48,
                height: 48,
                child: CircularProgressIndicator(
                  strokeWidth: 3.5,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.blueAccent),
                ),
              ),
              const SizedBox(height: 24),
              Text(
                message ?? "Un momento por favor...",
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 17,
                  color: Colors.black87,
                  fontWeight: FontWeight.w500,
                  letterSpacing: 0.3,
                ),
              ),
            ],
          ),
        ),
      );
    },
  );
}

String millisecondsToPrettyTime(int milliseconds) {
  int totalSeconds = milliseconds ~/ 1000;
  int hours = totalSeconds ~/ 3600;
  int minutes = (totalSeconds % 3600) ~/ 60;
  int seconds = totalSeconds % 60;

  StringBuffer buffer = StringBuffer();

  if (hours > 0) buffer.write('${hours} hours ');
  if (minutes > 0) buffer.write('${minutes} minutes ');
  if (seconds > 0 || buffer.isEmpty) buffer.write('${seconds} seconds');

  return buffer.toString().trim();
}

EasyDialog getPaymentDialog(Course course,
    {required Function(Map<String, dynamic> paymentResult) onPaymentResult}) {
  return EasyDialog.positioned(
    position: EasyDialogPosition.center,
    autoHideDuration: null,
    content: Container(
      height: 300,
      width: 300,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              IconButton(
                icon: const Icon(Icons.close),
                color: Colors.red,
                onPressed: () => FlutterEasyDialogs.hide(id: EasyDialogPosition.center),
              ),
            ],
          ),
          const SizedBox(height: 10),
          const Text(
            "Complete Payment",
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 20),
          ElevatedButton(
            onPressed: () async {
              // Realizar la compra in-app

            },
            child: const Text("Buy with In-App Purchase"),
          ),
        ],
      ),
    ),
  );
}

EasyDialog getProcessingPaymentDialog() {
  return EasyDialog.positioned(
    position: EasyDialogPosition.center,
    autoHideDuration: null,
    content: Container(
      height: 200,
      width: 200,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Text(
            "Processing Payment...",
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 20),
          const Center(child: spinkitcircle),
        ],
      ),
    ),
  );
}

EasyDialog getRejectedPaymentDialog(String message) {
  return EasyDialog.positioned(
    position: EasyDialogPosition.center,
    autoHideDuration: null,
    content: Container(
      height: 250,
      width: 250,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Text(
            "Payment Rejected",
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.red),
          ),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 16, color: Colors.black54),
          ),
          const SizedBox(height: 10),
          const Icon(Icons.close, color: Colors.red, size: 50),
          const SizedBox(height: 30),
          ElevatedButton(
            style: ButtonStyle(
              backgroundColor: const WidgetStatePropertyAll(Colors.red),
            ),
            child: const Text("Close", style: TextStyle(color: Colors.white)),
            onPressed: () => FlutterEasyDialogs.hide(id: EasyDialogPosition.center),
          ),
        ],
      ),
    ),
  );
}

EasyDialog getSuccessPaymentDialog() {
  return EasyDialog.positioned(
    position: EasyDialogPosition.center,
    autoHideDuration: null,
    content: Container(
      height: 250,
      width: 250,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Text(
            "Payment Successful!",
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.green),
          ),
          const SizedBox(height: 10),
          const Icon(Icons.check_circle, color: Colors.green, size: 50),
          const SizedBox(height: 30),
          ElevatedButton(
            style: ButtonStyle(
              backgroundColor: const WidgetStatePropertyAll(Colors.green),
              shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(20))),
            ),
            child: const Text("Close", style: TextStyle(color: Colors.white)),
            onPressed: () => FlutterEasyDialogs.hide(id: EasyDialogPosition.center),
          )
        ],
      ),
    ),
  );
}

EasyDialog getDeniedPermissionDialog(String permissionMessage) {
  return EasyDialog.positioned(
    position: EasyDialogPosition.center,
    autoHideDuration: null,
    content: Container(
      height: 250,
      width: 250,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Text(
            "Permission Denied",
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.red),
          ),
          Text(
            permissionMessage,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 16, color: Colors.black54),
          ),
          const SizedBox(height: 10),
          const Icon(Icons.close, color: Colors.red, size: 50),
          const SizedBox(height: 30),

          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              ElevatedButton(
                style: ButtonStyle(
                  backgroundColor: const WidgetStatePropertyAll(Colors.red),
                ),
                child: const Text("Close", style: TextStyle(color: Colors.white)),
                onPressed: () => FlutterEasyDialogs.hide(id: EasyDialogPosition.center),
              ),
              const SizedBox(width: 10),
              ElevatedButton(
                style: ButtonStyle(
                  backgroundColor: const WidgetStatePropertyAll(Colors.green),
                  shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(20))),
                ),
                child: const Text("Settings", style: TextStyle(color: Colors.white)),
                onPressed: () => openAppSettings(),
              )
            ],
          )
        ],
      ),
    ),
  );
}