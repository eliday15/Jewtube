// import 'package:flutter/material.dart';
// import 'package:jewtubefirestore/core/model/video.dart';
// import 'package:jewtubefirestore/screens/channel/channeldetailview.dart';
// import 'package:jewtubefirestore/screens/videoplayer/videoPlay.dart';
// import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
// import 'package:jewtubefirestore/utils/methods.dart';
// import 'package:jewtubefirestore/utils/router/router.dart';
// import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
// import 'package:jewtubefirestore/widgets/videoItemWidget.dart';
// import 'package:jewtubefirestore/widgets/videoItemWidget2.dart';
// import 'package:provider/provider.dart';

// // class VideoListViewWidget extends StatefulWidget {
// //   final VoidCallback onSubscription;
// //   final List<VideoModel> videos;

// //   VideoListViewWidget(this.videos, this.onSubscription,
// //       {this.onRefresh, this.width = 0, this.height = 0});

// //   RefreshCallback onRefresh;
// //   Function onSub;
// //   double width;
// //   double height;

// //   @override
// //   _VideoListViewWidgetState createState() => _VideoListViewWidgetState();
// // }

// // class _VideoListViewWidgetState extends State<VideoListViewWidget> {
// //   @override
// //   Widget build(BuildContext context) {
// //     double width =
// //         widget.width == 0 ? MediaQuery.of(context).size.width : widget.width;
// //     double height =
// //         widget.height == 0 ? MediaQuery.of(context).size.height : widget.height;
// //     return widget.videos.length > 0
// //         ? Container(
// //             height: height * 0.9,
// //             width: width,
// //             child: RefreshIndicator(
// //               onRefresh: widget.onRefresh,
// //               child: ListView.builder(
// //                   itemCount: widget.videos.length,
// //                   itemBuilder: (context, index) {
// //                     return VideoItemWidget(video: ,)
// //                   }),
// //             ),
// //           )
// //         : Container(
// //             child: Center(child: Text(S.of(context).No Video Found)),
// //             height: height,
// //             width: width,
// //           );
// //   }
// // }

// class VideoList extends StatelessWidget {
//   // final VoidCallback onSubscription;
//   final List<Video> videos;
//   final bool isSubscriptionBtnVisible;
//   final int videoStyleIndex;
//   const VideoList({
//     required this.videos,
//     // @required this.onSubscription,
//     this.isSubscriptionBtnVisible: true,
//     this.videoStyleIndex: 1,
//     Key? key,
//   }) : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return ListView.builder(
//       itemCount: videos.length,
//       shrinkWrap: true,
//       physics: NeverScrollableScrollPhysics(),
//       itemBuilder: (context, index) {
//         return videos.length > 0
//             ? videoStyleIndex == 1
//                 ? VideoItemView(
//                     video: videos[index],
//                     isSubscriptionBtnVisible: isSubscriptionBtnVisible,
//                     onPlay: () => navigateTo(context,
//                         page: VideoPlayerScreen(video: videos[index])),
//                     onChannelAvatarClick: (video) {
//                       Navigator.push(
//                         context,
//                         MaterialPageRoute(
//                           builder: (context) => ChannelPage(
//                             channelId: video.channelID,
//                             channelName: video.channelName,
//                             channelAvatar: video.channelImage,
//                           ),
//                         ),
//                       );
//                     },
//                     onDeletePressed: (video) => deleteVideo(context, video),
//                   )
//                 : VideoItemWidget2(
//                     video: videos[index],
//                     onPlay: () => navigateTo(context,
//                         page: VideoPlayerScreen(video: videos[index])),
//                     onDeletePressed: (video) => deleteVideo(context, video),
//                   )
//             : Text(S.of(context).no_video_found);
//       },
//     );
//   }

//   deleteVideo(context, video) {
//     Methods.showAlertDialog(
//       context: context,
//       dialog: CustomAlertDialog(
//         content: 'Are you sure you want to delete this video',
//         onConfirmClick: () {
//           Navigator.pop(context);
//           //delete
//           final videoservice =
//               Provider.of<HomeViewModel>(context, listen: false);
//           videoservice.deleteVideo(context, video: video);
//         },
//       ),
//     );
//   }
// }
