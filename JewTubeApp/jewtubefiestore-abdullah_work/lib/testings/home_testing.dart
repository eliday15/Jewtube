// import 'dart:io';
// import 'dart:isolate';
// import 'dart:ui';
// import 'package:flutter/foundation.dart';
// import 'package:flutter/material.dart';
// import 'package:flutter/services.dart';
// import 'package:flutter_downloader/flutter_downloader.dart';
// import 'package:fluttertoast/fluttertoast.dart';
// import 'package:jewtubefirestore/core/model/channel.dart';
// import 'package:jewtubefirestore/core/model/video.dart';
// import 'package:jewtubefirestore/core/services/firestoreservice.dart';
// import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
// import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
// import 'package:jewtubefirestore/core/viewmodels/videoplaymodel.dart';
// import 'package:jewtubefirestore/screens/home/local_widgets/subscribewidget.dart';
// import 'package:jewtubefirestore/utils/appdata.dart';
// import 'package:jewtubefirestore/utils/methods.dart';
// import 'package:jewtubefirestore/utils/router/router.dart';
// import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
// import 'package:jiffy/jiffy.dart';
// import 'package:pip_flutter/pipflutter_player.dart';
// import 'package:pip_flutter/pipflutter_player_configuration.dart';
// import 'package:pip_flutter/pipflutter_player_controller.dart';
// import 'package:pip_flutter/pipflutter_player_controls_configuration.dart';
// import 'package:pip_flutter/pipflutter_player_data_source.dart';
// import 'package:pip_flutter/pipflutter_player_data_source_type.dart';
// import 'package:pip_flutter/pipflutter_player_event.dart';
// import 'package:pip_flutter/pipflutter_player_event_type.dart';
// import 'package:pip_flutter/pipflutter_player_notification_configuration.dart';
// import 'package:provider/provider.dart';
// import '../../main.dart';
// import 'local_widgets/recommendedvideoslist.dart';

// class VideoPlayerScreen extends StatefulWidget {
//   final Video video;
//   final Channel? channel;

//   VideoPlayerScreen({required this.video, this.channel});

//   @override
//   _VideoPlayerScreenState createState() =>
//       _VideoPlayerScreenState(videoModel: video, channel: channel);
// }

// class _VideoPlayerScreenState extends State<VideoPlayerScreen>
//     with SingleTickerProviderStateMixin {
//   Video videoModel;

//   Channel? channel;

//   _VideoPlayerScreenState({required this.videoModel, this.channel});

//   final GlobalKey pipFlutterPlayerKey = GlobalKey();

//   PipFlutterPlayerController? pipFlutterPlayerController;
//   late PipFlutterPlayerDataSource betterPlayerDataSource;
//   late PipFlutterPlayerControlsConfiguration controlsConfiguration;
//   late PipFlutterPlayerConfiguration pipFlutterPlayerConfiguration;

//   late HomeViewModel videosViewModel;

//   //download progress (Show download precentage when click on download button)
//   late String _localPath;
//   late bool _permissionReady;

//   final ReceivePort _port = ReceivePort();

//   double aspectRatio = 16 / 9;

//   @override
//   void initState() {
//     initVideoPlayer();
//     super.initState();

//     _bindBackgroundIsolate();

//     FlutterDownloader.registerCallback(downloadCallback);
//   }

//   @override
//   void dispose() {
//     disposeProcess();
//     super.dispose();
//   }

//   disposeProcess() {
//     pipFlutterPlayerController?.dispose();
//     _unbindBackgroundIsolate();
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

//   void initVideoPlayer() {
//     controlsConfiguration = PipFlutterPlayerControlsConfiguration(
//         enableSkips: false, enablePip: true);

//     pipFlutterPlayerConfiguration = PipFlutterPlayerConfiguration(
//       aspectRatio: aspectRatio,
//       autoPlay: true,
//       fit: BoxFit.contain,
//       controlsConfiguration: controlsConfiguration,
//       deviceOrientationsAfterFullScreen: const [
//         DeviceOrientation.portraitUp,
//         DeviceOrientation.portraitDown,
//       ],
//       deviceOrientationsOnFullScreen: const [
//         DeviceOrientation.landscapeLeft,
//         DeviceOrientation.landscapeRight,
//         DeviceOrientation.portraitUp,
//         DeviceOrientation.portraitDown
//       ],
//     );

//     String videoUrl = AWSPath.urlFromVideo(videoModel);
//     betterPlayerDataSource = PipFlutterPlayerDataSource(
//       PipFlutterPlayerDataSourceType.network,
//       videoUrl,
//       notificationConfiguration: PipFlutterPlayerNotificationConfiguration(
//         showNotification: true,
//         title: videoModel.videoTitle,
//         author: videoModel.channelName,
//         // imageUrl: videoModel.thumbNail,
//         imageUrl: AWSPath.thumbnailFromVideo(videoModel),
//         activityName: "MainActivity",
//       ),
//     );

//     pipFlutterPlayerController = PipFlutterPlayerController(
//       pipFlutterPlayerConfiguration,
//       pipFlutterPlayerDataSource: betterPlayerDataSource,
//     );

//     pipFlutterPlayerController!.setupDataSource(betterPlayerDataSource);
//     pipFlutterPlayerController!
//         .setPipFlutterPlayerGlobalKey(pipFlutterPlayerKey);

//     pipFlutterPlayerController!
//         .addEventsListener((PipFlutterPlayerEvent event) {
//       if (event.pipFlutterPlayerEventType ==
//           PipFlutterPlayerEventType.initialized) {
//         pipFlutterPlayerController!.setOverriddenAspectRatio(
//             pipFlutterPlayerController!
//                 .videoPlayerController!.value.aspectRatio);
//         //add video to recent watch list
//         if (AppData.isSignedIn) {
//           final database = FirestoreService();
//           database.addVideoToRecentWatchList(context, videoModel);
//         }
//         setState(() {});
//       }
//     });
//   }

//   @override
//   Widget build(BuildContext context) {
//     videosViewModel = Provider.of<HomeViewModel>(context, listen: false);
//     return Scaffold(
//       appBar: AppBar(
//         // backgroundColor: MyColors.primaryColor,
//         backgroundColor: Theme.of(context).scaffoldBackgroundColor,
//         title: Text(
//           videoModel.videoTitle,
//           style: TextStyle(
//             overflow: TextOverflow.ellipsis,
//             color: Colors.black,
//           ),
//         ),
//         leading: IconButton(
//           icon: Icon(Icons.arrow_back_ios),
//           color: Colors.black,
//           onPressed: () => Navigator.pop(context),
//         ),
//       ),
//       body: Consumer<VideoPlayViewModel>(builder: (_, model, __) {
//         return Column(
//           children: <Widget>[
//             // if (!overlayProvider.inPipMode) SizedBox(height: 32.0),
//             Container(
//               height: 220.0,
//               child: PipFlutterPlayer(
//                 controller: pipFlutterPlayerController!,
//                 key: pipFlutterPlayerKey,
//               ),
//             ),
//             Container(
//               height: MediaQuery.of(context).size.height * 0.88 - 220.0,
//               child: SingleChildScrollView(
//                 child: Column(
//                   children: [
//                     VideoBottomView(
//                       video: videoModel,
//                       onActionClick: () => onActionClick(videoModel),
//                       onShareLink: shareLink,
//                       onPusePlayer: () => pausePlayer(),
//                     ),
//                     RecommendedVideosListView(
//                       currentVideoPlaying: videoModel,
//                       onPlay: (video) {
//                         pipFlutterPlayerController!.pause();
//                         navigateTo(context,
//                             page: VideoPlayerScreen(video: video));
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

//   Future<void> shareLink() async {
//     if ((defaultTargetPlatform == TargetPlatform.iOS) ||
//         (defaultTargetPlatform == TargetPlatform.android)) {
//       await Methods.shareLink(video: videoModel);
//     } else {
//       Methods.showToast(
//           message: "Share feature is not supported on web",
//           toastLenght: Toast.LENGTH_LONG);
//     }
//   }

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
//         if (!videosViewModel.videosList!.contains(videoModel)) {
//           print('object:' + 'videoModel not found in videosList');
//           setState(() {
//             videoModel.downloadTaskID = id;
//             videoModel.downloadTaskStatus = DownloadTaskStatus.complete;
//             videoModel.downloadProgress = 100;
//             var provider =
//                 Provider.of<SubscriptionViewModel>(context, listen: false);
//             var currentVideoChannel = provider.subscribedChannelsList
//                 .firstWhere((element) => channel!.id == element.id);
//             provider.updateVideoRecordInSubscribedVideoList(
//                 videoModel, currentVideoChannel);
//           });
//         } else {
//           final justCompleted = videosViewModel.videosList!
//               .firstWhere((task) => task.downloadTaskID == id);
//           if (justCompleted.videoURL == videoModel.videoURL) {
//             videoModel.downloadTaskID = id;
//             videoModel.downloadTaskStatus = DownloadTaskStatus.complete;
//             videoModel.downloadProgress = 100;
//             videosViewModel.updateVideoRecordInVideoList(videoModel);
//             setState(() {});
//           }
//         }
//       }

//       if (videosViewModel.videosList != null &&
//           videosViewModel.videosList!.isNotEmpty) {
//         try {
//           if (!videosViewModel.videosList!.contains(videoModel)) {
//             print('object:' + 'videoModel not found in videosList');
//             setState(() {
//               videoModel.downloadTaskStatus = status;
//               videoModel.downloadProgress = progress;
//             });
//           } else {
//             final inProgressVideo = videosViewModel.videosList!
//                 .firstWhere((task) => task.downloadTaskID == id);
//             if (inProgressVideo.videoURL == videoModel.videoURL) {
//               setState(() {
//                 videoModel.downloadTaskStatus = status;
//                 videoModel.downloadProgress = progress;
//               });
//             }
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

//   onActionClick(Video video) {
//     if (video.downloadTaskStatus == DownloadTaskStatus.undefined ||
//         video.downloadTaskStatus == null) {
//       video.downloadTaskStatus = DownloadTaskStatus.undefined;
//       _requestDownload(video);
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.running) {
//       _pauseDownload(video);
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.paused) {
//       _resumeDownload(video);
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.complete) {
//       _delete(video);
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.failed) {
//       _retryDownload(video);
//     }
//   }

//   void _requestDownload(Video video) async {
//     _permissionReady = await checkPermission();

//     if (_permissionReady) {
//       await _prepareSaveDir();

//       video.downloadTaskID = await FlutterDownloader.enqueue(
//         url: AWSPath.urlFromVideo(video),
//         headers: {"auth": "test_for_sql_encoding"},
//         savedDir: _localPath,
//         fileName: '${videoModel.videoTitle}.mp4',
//         showNotification: true,
//         openFileFromNotification: true,
//         saveInPublicStorage: true,
//       );
//     } else {
//       _retryRequestPermission();
//     }
//   }

//   void _delete(Video video) async {
//     await FlutterDownloader.remove(
//         taskId: video.downloadTaskID!, shouldDeleteContent: true);
//     // await _prepare();
//     video.downloadTaskStatus = DownloadTaskStatus.undefined;
//     videosViewModel.updateVideoRecordInVideoList(video);
//   }

//   // void _cancelDownload(Video video) async {
//   //   await FlutterDownloader.cancel(taskId: video.downloadTaskID!);
//   // }

//   void _pauseDownload(Video video) async {
//     await FlutterDownloader.pause(taskId: video.downloadTaskID!);
//   }

//   void _resumeDownload(Video video) async {
//     String? newTaskId =
//         await FlutterDownloader.resume(taskId: video.downloadTaskID!);
//     video.downloadTaskID = newTaskId;
//     videosViewModel.updateVideoRecordInVideoList(video);
//   }

//   void _retryDownload(Video video) async {
//     String? newTaskId =
//         await FlutterDownloader.retry(taskId: video.downloadTaskID!);
//     video.downloadTaskID = newTaskId;
//     videosViewModel.updateVideoRecordInVideoList(video);
//   }

//   void pausePlayer() {
//     pipFlutterPlayerController!.pause();
//   }
// }

// class VideoBottomView extends StatelessWidget {
//   final Video video;
//   final VoidCallback onShareLink;
//   final VoidCallback onActionClick;
//   final VoidCallback onPusePlayer;
//   const VideoBottomView({
//     required this.video,
//     required this.onShareLink,
//     required this.onActionClick,
//     required this.onPusePlayer,
//     Key? key,
//   }) : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return Column(
//       children: [
//         GestureDetector(
//           onTap: () {
//             onPusePlayer();
//             moveToChannelPage(context, video: video);
//           },
//           child: Padding(
//             padding: const EdgeInsets.all(15.0),
//             child: Row(
//               children: [
//                 FadeInNetworkImageView(
//                     url: AWSPath.channelAvatarURL(video.channelID), radius: 50.0),
//                 SizedBox(width: 15.0),
//                 Text(
//                   video.channelName,
//                   style: TextStyle(fontWeight: FontWeight.bold),
//                 ),
//                 Spacer(),
//                 SubscribeWidget(channelID: video.channelID),
//               ],
//             ),
//           ),
//         ),
//         //space between
//         Divider(height: 15.0, color: Colors.black38),
//         //video duration
//         Padding(
//           padding: const EdgeInsets.symmetric(horizontal: 15.0),
//           child: Row(
//             children: [
//               Icon(Icons.access_time, color: Colors.black54),
//               SizedBox(width: 8.0),
//               Text(
//                 Jiffy(video.uploadTime).fromNow(),
//                 style: TextStyle(color: Colors.black54),
//               ),
//             ],
//           ),
//         ),
//         // title, download, share option row
//         Padding(
//           padding: const EdgeInsets.symmetric(horizontal: 15.0),
//           child: Row(
//             mainAxisAlignment: MainAxisAlignment.spaceBetween,
//             children: <Widget>[
//               Flexible(child: Text(video.videoTitle)),
//               Column(
//                 children: [
//                   Row(
//                     children: [
//                       _buildActionForTask(video)!,
//                       SizedBox(width: 12.0),
//                       IconButton(
//                         onPressed: onShareLink,
//                         color: Colors.blueGrey,
//                         icon: Icon(Icons.share, color: Colors.black54),
//                       ),
//                     ],
//                   )
//                 ],
//               )
//             ],
//           ),
//         ),
//         (video.downloadTaskStatus == DownloadTaskStatus.running ||
//                 video.downloadTaskStatus == DownloadTaskStatus.paused)
//             ? LinearProgressIndicator(value: video.downloadProgress! / 100)
//             : Container()
//       ],
//     );
//   }

//   Widget? _buildActionForTask(Video video) {
//     debugPrint('video.downloadTaskStatus: ${video.downloadTaskStatus}');
//     if (video.downloadTaskStatus == null ||
//         video.downloadTaskStatus == DownloadTaskStatus.undefined) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: const Icon(Icons.file_download, color: Colors.black54),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.running) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: Icon(Icons.pause, color: Colors.red),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.paused) {
//       return RawMaterialButton(
//         onPressed: onActionClick,
//         child: Icon(Icons.play_arrow, color: Colors.green),
//         shape: CircleBorder(),
//         constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.complete) {
//       return RawMaterialButton(
//         // onPressed: () => onActionClick(video),
//         onPressed: null,
//         child: const Icon(Icons.download_done, color: Colors.green),
//         shape: const CircleBorder(),
//         constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//       );
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.canceled) {
//       return const Text('Canceled', style: TextStyle(color: Colors.red));
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.failed) {
//       return Row(
//         mainAxisSize: MainAxisSize.min,
//         mainAxisAlignment: MainAxisAlignment.end,
//         children: [
//           const Text('Failed', style: TextStyle(color: Colors.red)),
//           RawMaterialButton(
//             onPressed: onActionClick,
            // child: const Icon(Icons.refresh, color: Colors.green),
//             shape: const CircleBorder(),
//             constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
//           ),
//         ],
//       );
//     } else if (video.downloadTaskStatus == DownloadTaskStatus.enqueued) {
//       return const Text('Pending', style: TextStyle(color: Colors.orange));
//     } else {
//       return null;
//     }
//   }
// }
