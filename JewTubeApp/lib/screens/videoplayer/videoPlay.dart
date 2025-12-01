// import 'dart:async';
// import 'dart:io';
// import 'dart:isolate';
// import 'dart:ui';
// import 'package:better_player/better_player.dart';
// import 'package:firebase_dynamic_links/firebase_dynamic_links.dart';
// import 'package:flutter/foundation.dart';
// import 'package:flutter/material.dart';
// import 'package:flutter/services.dart';
// import 'package:flutter_downloader/flutter_downloader.dart';
// import 'package:fluttertoast/fluttertoast.dart';
// import 'package:jewtubefirestore/core/enum/viewstate.dart';
// import 'package:jewtubefirestore/core/model/channel.dart';
// import 'package:jewtubefirestore/core/model/video.dart';
// import 'package:jewtubefirestore/core/services/firestoreservice.dart';
// import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
// import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
// import 'package:jewtubefirestore/core/viewmodels/videoplaymodel.dart';
// import 'package:jewtubefirestore/screens/home/local_widgets/subscribewidget.dart';
// import 'package:jewtubefirestore/utils/appdata.dart';
// import 'package:jewtubefirestore/utils/aws_path.dart';
// import 'package:jewtubefirestore/utils/methods.dart';
// import 'package:jewtubefirestore/utils/router/path.constants.dart';
// import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
// import 'package:jiffy/jiffy.dart';
// import 'package:provider/provider.dart';
// import '../../main.dart';
// import 'local_widgets/recommendedvideoslist.dart';

// class VideoPlayerScreen extends StatefulWidget {
//   final Video video;

//   VideoPlayerScreen({required this.video});

//   @override
//   _VideoPlayerScreenState createState() => _VideoPlayerScreenState();
// }

// class _VideoPlayerScreenState extends State<VideoPlayerScreen>
//     with SingleTickerProviderStateMixin {
//   final GlobalKey pipFlutterPlayerKey = GlobalKey();

//   late HomeViewModel videosViewModel;
//   late VideoPlayViewModel currentVideoModel;

//   //download progress (Show download precentage when click on download button)
//   late String _localPath;
//   late bool _permissionReady;

//   final ReceivePort _port = ReceivePort();

//   double aspectRatio = 16 / 9;
//   BoxFit boxFit = BoxFit.contain;

//   @override
//   void initState() {
//     print("init ==================================>");
//     videosViewModel = Provider.of<HomeViewModel>(context, listen: false);
//     currentVideoModel = Provider.of<VideoPlayViewModel>(context, listen: false);
//     initVideoPlayer();
//     super.initState();

//     _bindBackgroundIsolate();

//     FlutterDownloader.registerCallback(downloadCallback);
//     increaseViewCount(context);
//     // allowPermission();
//   }

//   increaseViewCount(context) {
//     Future.delayed(Duration(seconds: 5), () {
//       Timer(Duration(seconds: 3), () {
//         videosViewModel
//             .increaseViewCountInFirestore(context, video: widget.video)
//             .then((value) {
//           if (value) {
//             // widget.video.views = widget.video.views + 1;
//             // print(
//             //     "Yeah, this line is printed after 3 second in Then clause: ${widget.video.id}, before: ${widget.video.views - 1} and after ${widget.video.views}");
//           }
//         });
//       });
//     });
//   }

//   // allowPermission() async {
//   //   Map<Permission, PermissionStatus> statuses = await [
//   //     Permission.accessMediaLocation,
//   //     Permission.storage,
//   //   ].request();
//   //   print(statuses[Permission.location]);
//   // }

//   @override
//   void dispose() {
//     print("dispose ==================================>");

//     disposeProcess();
//     super.dispose();
//   }

//   disposeProcess() {
//     _betterPlayerController.dispose();
//     // pipFlutterPlayerController?.dispose();
//     _unbindBackgroundIsolate();
//   }

// ////////////// replacing pipPlayer with betterPlayer //////////////////

//   late BetterPlayerController _betterPlayerController;
//   late BetterPlayerDataSource _betterPlayerDataSource;

//   void initVideoPlayer() {
//     BetterPlayerConfiguration betterPlayerConfiguration =
//         BetterPlayerConfiguration(
//       aspectRatio: 16 / 9,
//       fit: BoxFit.contain,
//       autoPlay: true,
//       deviceOrientationsAfterFullScreen: [
//         DeviceOrientation.portraitDown,
//         DeviceOrientation.portraitUp
//       ],
//     );

//     ////////////////////////////////////////////////////////////////////////////
//     /////////////////////// Date Check for video resolution ////////////////////
//     ////////////////////////////////////////////////////////////////////////////
//     // String videoUrl = '';
//     // if (widget.video.uploadTime != null) {
//     //   if (widget.video.isMp4 == null || widget.video.isMp4 == true) {
//     //     print('datetime');
//     //     videoUrl = AWSPath.urlFromVideo(widget.video);
//     //   } else if (widget.video.isMp4 != null || widget.video.isMp4 == false) {
//     //     print('hlsResolutionDateTime');
//     //     print(hlsResolutionDateTime.toString());
//     //     videoUrl = urlFromM3U8Video(widget.video);
//     //   } else {
//     //     videoUrl = AWSPath.urlFromVideo(widget.video);
//     //   }
//     // } else {
//     //   videoUrl = AWSPath.urlFromVideo(widget.video);
//     // }
//     // if (widget.video.uploadTime != null) {
//     //   if (widget.video.uploadTime!.isBefore(hlsResolutionDateTime)) {
//     //     print('datetime');
//     //     videoUrl = AWSPath.urlFromVideo(widget.video);
//     //   } else {
//     //     print('hlsResolutionDateTime');
//     //     print(hlsResolutionDateTime.toString());
//     //     videoUrl = urlFromM3U8Video(widget.video);
//     //   }
//     // } else {
//     //   videoUrl = AWSPath.urlFromVideo(widget.video);
//     // }

//     String videoUrl = AWSPath.urlFromVideo(widget.video);
//     _betterPlayerDataSource = BetterPlayerDataSource(
//       BetterPlayerDataSourceType.network,
//       videoUrl,
//       notificationConfiguration: BetterPlayerNotificationConfiguration(
//         showNotification: true,
//         title: widget.video.videoTitle,
//         author: widget.video.channelName,
//         imageUrl: AWSPath.thumbnailFromVideoData(widget.video),
//         activityName: "MainActivity",
//       ),
//     );

//     _betterPlayerController = BetterPlayerController(betterPlayerConfiguration);
//     _betterPlayerController.setupDataSource(_betterPlayerDataSource);

//     _betterPlayerController.setBetterPlayerGlobalKey(pipFlutterPlayerKey);

//     _betterPlayerController.addEventsListener((BetterPlayerEvent event) async {
//       if (event.betterPlayerEventType == BetterPlayerEventType.initialized) {
//         _betterPlayerController.setOverriddenAspectRatio(
//             _betterPlayerController.videoPlayerController!.value.aspectRatio);

//         //add video to recent watch list
//         if (AppData.isSignedIn) {
//           final database = FirestoreService();
//           database.addVideoToRecentWatchList(context, widget.video);
//         }
//         setState(() {});
//       }
//       if (event.betterPlayerEventType == BetterPlayerEventType.finished) {
//         if (_betterPlayerController.isPlaying() == true) {
//           _betterPlayerController.pause();
//         }
//         if (currentVideoModel.recommendedVideosList.isNotEmpty &&
//             currentVideoModel.recommendedVideosList.length > 0) {
//           currentVideoModel.toVideosAndChannel(
//               context, currentVideoModel.recommendedVideosList[1]);
//           print(
//               'Video Ended: ${currentVideoModel.recommendedVideosList[1].id} , ${currentVideoModel.recommendedVideosList[1].videoTitle}');
//         }
//       }
//     });
//   }

//   static void downloadCallback(
//       String id, DownloadTaskStatus status, int progress) {
//     if (debug) {
//       print(
//           'Background Isolate Callback: task ($id) is in status ($status) and process ($progress)');
//     }
//     final SendPort send =
//         IsolateNameServer.lookupPortByName('downloader_send_port')!;
//     send.send([id, status, progress]);
//   }

//   @override
//   Widget build(BuildContext context) {
//     // videosViewModel = Provider.of<HomeViewModel>(context, listen: false);
//     // currentVideoModel = Provider.of<VideoPlayViewModel>(context, listen: false);

//     return Scaffold(
//       appBar: AppBar(
//         // backgroundColor: MyColors.primaryColor,
//         backgroundColor: Theme.of(context).scaffoldBackgroundColor,
//         title: Text(
//           widget.video.videoTitle,
//           style: TextStyle(
//               overflow: TextOverflow.ellipsis,
//               color: Theme.of(context).secondaryHeaderColor),
//         ),
//         leading: IconButton(
//           icon: Icon(Icons.arrow_back_ios),
//           color: Theme.of(context).secondaryHeaderColor,
//           onPressed: () {
//             currentVideoModel.resetCurrentVideo();
//             Navigator.pop(context);
//           },
//         ),
//       ),
//       body: Consumer<VideoPlayViewModel>(builder: (_, model, __) {
//         return Column(
//           children: <Widget>[
//             Container(
//               height: AppData.isMobileDevice ? 220.0 : 460,
//               color: Colors.black,
//               child: BetterPlayer(
//                 controller: _betterPlayerController,
//                 key: pipFlutterPlayerKey,
//               ),
//             ),
//             Flexible(
//               child: SingleChildScrollView(
//                 child: Column(
//                   children: [
//                     VideoBottomView(
//                       onActionClick: () => onActionClick(),
//                       onShareLink: () => Methods.shareVideoLink(
//                           currentVideoModel.video.id.toString()),
//                       onPausePlayer: () => pausePlayer(),
//                     ),
//                     RecommendedVideosListView(
//                       currentVideoPlaying: model.video,
//                       onPlay: (video) {
//                         // pipFlutterPlayerController!.pause();
//                         _betterPlayerController.pause();
//                         model.toVideosAndChannel(context, video);
//                       },
//                       onDelete: (video) =>
//                           videosViewModel.deleteVideo(context, video: video),
//                     ),
//                   ],
//                 ),
//               ),
//             ),
//           ],
//         );
//       }),
//     );
//   }

//   // Future<void> shareLink() async {
//   //   if ((defaultTargetPlatform == TargetPlatform.iOS) ||
//   //       (defaultTargetPlatform == TargetPlatform.android)) {
//   //     await Methods.shareLink(
//   //       video: currentVideoModel.video,
//   //     );
//   //   } else {
//   //     Methods.showToast(
//   //         message: "Share feature is not supported on web",
//   //         toastLenght: Toast.LENGTH_LONG);
//   //   }
//   // }
//   // String? _linkMessage;
//   // bool _isCreatingLink = false;
//   FirebaseDynamicLinks dynamicLinks = FirebaseDynamicLinks.instance;

//   // Future<void> shareVideoLink() async {
//   //   if ((defaultTargetPlatform == TargetPlatform.iOS) ||
//   //       (defaultTargetPlatform == TargetPlatform.android)) {
//   //     String videoLlink = await _createDynamicLink(
//   //         false, kBasevideopageLink + currentVideoModel.video.id.toString());

//   //     if (videoLlink.isNotEmpty) {
//   //       await Methods.shareVideoLink(videoLlink);
//   //     }
//   //   } else {
//   //     Methods.showToast(
//   //       message: "Share feature is not supported on web",
//   //       toastLenght: Toast.LENGTH_LONG,
//   //     );
//   //   }
//   // }

//   void _bindBackgroundIsolate() {
//     bool isSuccess = IsolateNameServer.registerPortWithName(
//         _port.sendPort, 'downloader_send_port');
//     if (!isSuccess) {
//       _unbindBackgroundIsolate();
//       _bindBackgroundIsolate();
//       return;
//     }
//     _port.listen((dynamic data) {
//       print('_bindBackgroundIsolate');
//       if (debug) {
//         print('UI Isolate Callback: $data');
//       }
//       String? id = data[0];
//       DownloadTaskStatus? status = data[1];
//       int? progress = data[2];

//       if (status == DownloadTaskStatus.complete) {
//         currentVideoModel.video.downloadTaskID = id;
//         currentVideoModel.video.downloadTaskStatus =
//             DownloadTaskStatus.complete;
//         currentVideoModel.video.downloadProgress = 100;
//         videosViewModel.updateVideoRecordInVideoList(currentVideoModel.video);
//         currentVideoModel.setState(ViewState.Idle);
//       }

//       if (videosViewModel.videosList != null &&
//           videosViewModel.videosList!.isNotEmpty) {
//         try {
//           if (id == currentVideoModel.video.downloadTaskID) {
//             currentVideoModel.video.downloadTaskStatus = status;
//             currentVideoModel.video.downloadProgress = progress;
//             currentVideoModel.setState(ViewState.Idle);
//           }
//         } catch (e) {
//           print(e);
//         }
//       }
//     });
//   }

//   void _unbindBackgroundIsolate() {
//     IsolateNameServer.removePortNameMapping('downloader_send_port');
//   }

//   Future<void> _retryRequestPermission() async {
//     final hasGranted = await checkPermission();

//     if (hasGranted) {
//       await _prepareSaveDir();
//     }

//     setState(() {
//       _permissionReady = hasGranted;
//     });
//   }

//   Future<void> _prepareSaveDir() async {
//     _localPath = (await findLocalPath())!;
//     final savedDir = Directory(_localPath);
//     bool hasExisted = await savedDir.exists();
//     debugPrint('savedDir: ' + savedDir.path);
//     if (!hasExisted) {
//       savedDir.create();
//     }
//   }

//   onActionClick() {
//     if (currentVideoModel.video.downloadTaskStatus ==
//             DownloadTaskStatus.undefined ||
//         currentVideoModel.video.downloadTaskStatus == null) {
//       currentVideoModel.video.downloadTaskStatus = DownloadTaskStatus.undefined;
//       _requestDownload();
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.running) {
//       _pauseDownload();
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.paused) {
//       _resumeDownload();
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.complete) {
//       _delete();
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.failed) {
//       _retryDownload();
//     }
//   }

//   void _requestDownload() async {
//     _permissionReady = await checkPermission();

//     if (_permissionReady) {
//       await _prepareSaveDir();

//       currentVideoModel.video.downloadTaskID = await FlutterDownloader.enqueue(
//         url: AWSPath.urlFromVideo(currentVideoModel.video),
//         headers: {"auth": "test_for_sql_encoding"},
//         savedDir: _localPath,
//         fileName: '${currentVideoModel.video.videoTitle}.mp4',
//         showNotification: true,
//         openFileFromNotification: true,
//         saveInPublicStorage: true,
//       );
//       currentVideoModel.setState(ViewState.Idle);
//       // await currentVideoModel.loadDownloadTasks(context);
//     } else {
//       _retryRequestPermission();
//     }
//   }

//   void _delete() async {
//     await FlutterDownloader.remove(
//         taskId: currentVideoModel.video.downloadTaskID!,
//         shouldDeleteContent: true);
//     // await _prepare();
//     currentVideoModel.video.downloadTaskStatus = DownloadTaskStatus.undefined;
//     videosViewModel.updateVideoRecordInVideoList(currentVideoModel.video);
//     currentVideoModel.setState(ViewState.Idle);
//   }

//   // void _cancelDownload(Video video) async {
//   //   await FlutterDownloader.cancel(taskId: video.downloadTaskID!);
//   // }

//   void _pauseDownload() async {
//     await FlutterDownloader.pause(
//         taskId: currentVideoModel.video.downloadTaskID!);
//   }

//   void _resumeDownload() async {
//     String? newTaskId = await FlutterDownloader.resume(
//         taskId: currentVideoModel.video.downloadTaskID!);
//     currentVideoModel.video.downloadTaskID = newTaskId;
//     videosViewModel.updateVideoRecordInVideoList(currentVideoModel.video);
//     currentVideoModel.setState(ViewState.Idle);
//   }

//   void _retryDownload() async {
//     String? newTaskId = await FlutterDownloader.retry(
//         taskId: currentVideoModel.video.downloadTaskID!);
//     currentVideoModel.video.downloadTaskID = newTaskId;
//     videosViewModel.updateVideoRecordInVideoList(currentVideoModel.video);
//     currentVideoModel.setState(ViewState.Idle);
//   }

//   void pausePlayer() {
//     _betterPlayerController.pause();
//     // pipFlutterPlayerController!.pause();
//   }
// }



//   Widget? _buildActionForTask(BuildContext context) {
//     themeProvider = Provider.of<ThemeProviderViewModel>(context, listen: false);
//     debugPrint(
//         'video.downloadTaskStatus: ${currentVideoModel.video.downloadTaskStatus}');
//     if (currentVideoModel.video.downloadTaskStatus == null ||
//         currentVideoModel.video.downloadTaskStatus ==
//             DownloadTaskStatus.undefined) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: Icon(
//           Icons.file_download,
//           color: themeProvider.isDarkMode ? Colors.white54 : Colors.black54,
//         ),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.running) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: Icon(Icons.pause, color: Colors.red),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.paused) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: Icon(Icons.play_arrow, color: Colors.green),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.complete) {
//       return RawMaterialButton(
//         // onPressed: () => onActionClick(video),
//         onPressed: null,
//         child: const Icon(Icons.download_done, color: Colors.green),
//         shape: const CircleBorder(),
//         constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.canceled) {
//       return const Text('Canceled', style: TextStyle(color: Colors.red));
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.failed) {
//       return Row(
//         mainAxisSize: MainAxisSize.min,
//         mainAxisAlignment: MainAxisAlignment.end,
//         children: [
//           const Text('Failed', style: TextStyle(color: Colors.red)),
//           RawMaterialButton(
//             onPressed: onActionClick,
//             child: const Icon(Icons.refresh, color: Colors.green),
//             shape: const CircleBorder(),
//             constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//           ),
//         ],
//       );
//     } else if (currentVideoModel.video.downloadTaskStatus ==
//         DownloadTaskStatus.enqueued) {
//       return const Text('Pending', style: TextStyle(color: Colors.orange));
//     } else {
//       return null;
//     }
//   }
// }
