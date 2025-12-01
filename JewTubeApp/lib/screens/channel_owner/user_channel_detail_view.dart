// import 'package:cached_network_image/cached_network_image.dart';
// import 'package:flutter/material.dart';
// import 'package:jewtubefirestore/core/model/user.dart';
// import 'package:jewtubefirestore/core/model/video.dart';
// import 'package:jewtubefirestore/core/viewmodels/channel_owner_view_model.dart';
// import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
// import 'package:jewtubefirestore/core/viewmodels/videoplaymodel.dart';
// import 'package:jewtubefirestore/screens/adminscreens/addvideo/edit_video.dart';
// import 'package:jewtubefirestore/utils/appdata.dart';
// import 'package:jewtubefirestore/utils/custom_colors.dart';
// import 'package:jewtubefirestore/utils/dumydata.dart';
// import 'package:jewtubefirestore/utils/aws_path.dart';
// import 'package:jewtubefirestore/utils/methods.dart';
// import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
// import 'package:jiffy/jiffy.dart';
// import 'package:provider/provider.dart';

// final redPrimaryColor = Color(0xffD74735);
// final greyColor = Color(0xff727272);

// class UserChannelDetailView extends StatefulWidget {
//   final bool fromUploadVideoScreen;
//   final AppUser user;
//   const UserChannelDetailView(
//       {Key? key, required this.fromUploadVideoScreen, required this.user})
//       : super(key: key);

//   @override
//   State<UserChannelDetailView> createState() => _UserChannelDetailViewState();
// }

// class _UserChannelDetailViewState extends State<UserChannelDetailView> {
//   // late ChannelOwnerViewModel channelOwnerProvider;

//   @override
//   void initState() {
//     // Provider.of<ChannelOwnerViewModel>(context, listen: false).loadMyChannel(
//     //   context,
//     // );
//     if (widget.user.reference.id != null) {
//       Provider.of<ChannelOwnerViewModel>(context, listen: false)
//           .loadUserChannel(context, widget.user);
//     }

//     super.initState();
//   }

//   @override
//   Widget build(BuildContext context) {
//     final channelOwnerProvider =
//         Provider.of<ChannelOwnerViewModel>(context, listen: false);
//     return Scaffold(
//       appBar: AppBar(
//         leading: IconButton(
//           // ignore: deprecated_member_use
//           icon: Icon(Icons.adaptive.arrow_back,
//               color: Theme.of(context).buttonColor),
//           onPressed: () {
//             Navigator.pop(context);
//           },
//         ),
//         title: Text(
//           "Channel Detail",
//           textAlign: TextAlign.center,
//           style: TextStyle(
//               fontFamily: 'Poppins',
//               fontWeight: FontWeight.w500,
//               fontSize: 22,
//               color: Colors.black),
//         ),
//         backgroundColor: Theme.of(context).scaffoldBackgroundColor,
//         elevation: 0.0,
//       ),
//       resizeToAvoidBottomInset: false,
//       // floatingActionButton: Visibility(
//       //   visible: Provider.of<AppUser>(context, listen: false).reference.id ==
//       //       Provider.of<ChannelOwnerViewModel>(context, listen: false).ownerChannel?.owner,
//       //   child: FloatingActionButton(
//       //     backgroundColor: Theme.of(context).primaryColor,
//       //     onPressed: () async {
//       //       final filepickerservice = Provider.of<FilePickerViewModel>(context, listen: false);
//       //       filepickerservice.clearFilePickItem();
//       //       bool result = await filepickerservice.pickVideoFileToUploadItToUserChannel(context, fileType: FileType.any);
//       //       if (result != false) {
//       //         Provider.of<ChannelOwnerViewModel>(context, listen: false).newUploadToChannel(context);
//       //       } else {
//       //         print('Something went wrong');
//       //       }
//       //     },
//       //     child: Icon(
//       //       Icons.add,
//       //       color: Theme.of(context).buttonColor,
//       //     ),
//       //   ),
//       // ),
//       body: Container(
//         height: double.infinity,
//         child: Stack(
//           children: [
//             //cover photo
//             Consumer<ChannelOwnerViewModel>(
//                 builder: (_, channelOwnerViewModel, __) {
//               return ClipRRect(
//                 // borderRadius: BorderRadius.circular(8.0),
//                 child: channelOwnerProvider.isUploading
//                     ? Container(
//                         height: 138,
//                         color: MyColors.lightGreyColor,
//                         child: Center(
//                             child: Column(
//                           mainAxisAlignment: MainAxisAlignment.center,
//                           children: [
//                             Icon(
//                               Icons.image,
//                               color: Colors.red,
//                             ),
//                             SizedBox(
//                               height: 6.0,
//                             ),
//                             Text(
//                               'Loading...',
//                               style:
//                                   TextStyle(fontSize: 12.0, color: Colors.red),
//                             ),
//                           ],
//                         )))
//                     : CachedNetworkImage(
//                         fit: BoxFit.cover,
//                         width: double.infinity,
//                         height: 138,
//                         imageUrl: channelOwnerProvider
//                                     .selectedChannel?.profileurl !=
//                                 null
//                             ? AWSPath.channelAvatarURL(
//                                 channelOwnerProvider.selectedChannel?.id ?? '')
//                             // AWSPath.thumbnailFromVideoThumbnailId(widget.video, widget.video.thumbNail!.split('/').last.split('.').first)
//                             // channelAvatarURLForselectedChannel(channelOwnerProvider.selectedChannel?.id ?? '',
//                             //   channelOwnerProvider.selectedChannel?.profileurl?.split('/').last.split('.').first)
//                             : DumyData.exampleProfileUrl,
//                         //channelOwnerProvider.selectedChannel?.profileurl ?? '',
//                         placeholder: (context, url) => Container(
//                             height: 138,
//                             color: MyColors.lightGreyColor,
//                             child: Center(
//                                 child: Column(
//                               mainAxisAlignment: MainAxisAlignment.center,
//                               children: [
//                                 Icon(
//                                   Icons.image,
//                                   color: Colors.red,
//                                 ),
//                                 SizedBox(
//                                   height: 6.0,
//                                 ),
//                                 Text(
//                                   'Loading...',
//                                   style: TextStyle(
//                                       fontSize: 12.0, color: Colors.red),
//                                 ),
//                               ],
//                             ))),
//                         errorWidget: (context, url, error) => Container(
//                             color: MyColors.lightGreyColor,
//                             child: Icon(Icons.error)),
//                       ),
//               );
//             }),
//             // if (Provider.of<AppUser>(context, listen: false).reference.id ==
//             //     Provider.of<ChannelOwnerViewModel>(context, listen: false).ownerChannel?.owner)
//             //   Positioned(
//             //       top: 12,
//             //       right: 12,
//             //       child: InkWell(
//             //         onTap: () async {
//             //           channelOwnerProvider.uploadChannelProfileImage(context);
//             //         },
//             //         child: Container(
//             //           height: 24,
//             //           width: 24,
//             //           margin: const EdgeInsets.all(4.0),
//             //           decoration: BoxDecoration(color: Colors.white, shape: BoxShape.circle),
//             //           child: Padding(
//             //             padding: const EdgeInsets.all(0.0),
//             //             child: Icon(
//             //               Icons.edit,
//             //               color: Colors.red,
//             //               size: 16,
//             //             ),
//             //           ),
//             //         ),
//             //       )),
//             Positioned.fill(
//               top: 96,
//               child: Column(
//                 children: [
//                   // channel header
//                   Padding(
//                     padding: const EdgeInsets.symmetric(horizontal: 20),
//                     child: Consumer<ChannelOwnerViewModel>(
//                         builder: (_, channelOwnerViewModel, __) {
//                       return Row(
//                         crossAxisAlignment: CrossAxisAlignment.end,
//                         children: [
//                           //DP with Verified badge
//                           Stack(
//                             children: [
//                               GestureDetector(
//                                 onTap: () {
//                                   // if (Provider.of<AppUser>(context, listen: false).reference.id ==
//                                   //         Provider.of<ChannelOwnerViewModel>(context, listen: false).ownerChannel?.owner &&
//                                   //     !channelOwnerProvider.isUploading) {
//                                   //   channelOwnerProvider.uploadChannelProfileImage(context);
//                                   // }
//                                 },
//                                 child: CircleAvatar(
//                                   maxRadius: 50,
//                                   // backgroundImage: AssetImage('assets/profile.png'),
//                                   child: channelOwnerProvider.isUploading
//                                       ? Container(
//                                           height: 138,
//                                           decoration: BoxDecoration(
//                                             shape: BoxShape.circle,
//                                             color: MyColors.lightGreyColor,
//                                           ),
//                                           child: Center(
//                                               child: Column(
//                                             mainAxisAlignment:
//                                                 MainAxisAlignment.center,
//                                             children: [
//                                               Icon(Icons.image,
//                                                   color: Colors.red),
//                                               SizedBox(
//                                                 height: 6.0,
//                                               ),
//                                               Text(
//                                                 'Loading...',
//                                                 style: TextStyle(
//                                                     fontSize: 12.0,
//                                                     color: Colors.red),
//                                               ),
//                                             ],
//                                           )))
//                                       : CachedNetworkImage(
//                                           fit: BoxFit.cover,
//                                           // width: double.infinity,
//                                           // height: 138,
//                                           imageUrl: channelOwnerProvider
//                                                       .selectedChannel
//                                                       ?.profileurl !=
//                                                   null
//                                               ?
//                                               //AWSPath.channelAvatarURLForOwnerChannel(channelOwnerProvider.ownerChannel?.id ?? '',
//                                               //  channelOwnerProvider.ownerChannel?.profileurl?.split('/').last.split('.').first)

//                                               AWSPath.channelAvatarURL(
//                                                   channelOwnerProvider
//                                                           .selectedChannel
//                                                           ?.id ??
//                                                       '')
//                                               : DumyData.exampleProfileUrl,
//                                           // channelOwnerProvider.selectedChannel?.profileurl ?? '',
//                                           imageBuilder:
//                                               (context, imageProvider) {
//                                             print(AWSPath.channelAvatarURL(
//                                                 channelOwnerProvider
//                                                         .selectedChannel?.id ??
//                                                     ''));
//                                             print(baseUrl);

//                                             return CircleAvatar(
//                                               child: ClipOval(
//                                                 child: Image.network(
//                                                     channelOwnerProvider
//                                                                 .selectedChannel
//                                                                 ?.profileurl !=
//                                                             null
//                                                         ?
//                                                         //AWSPath.channelAvatarURLForOwnerChannel(channelOwnerProvider.ownerChannel?.id ?? '',
//                                                         //channelOwnerProvider.ownerChannel?.profileurl?.split('/').last.split('.').first)

//                                                         AWSPath.channelAvatarURL(
//                                                             channelOwnerProvider
//                                                                     .selectedChannel
//                                                                     ?.id ??
//                                                                 '')
//                                                         : DumyData
//                                                             .exampleProfileUrl,
//                                                     width: 100,
//                                                     height: 100,
//                                                     fit: BoxFit.cover),
//                                               ),
//                                               radius: 50,
//                                             );
//                                           },
//                                           placeholder: (context, url) =>
//                                               Container(
//                                                   height: 138,
//                                                   decoration: BoxDecoration(
//                                                     shape: BoxShape.circle,
//                                                     // color: MyColors.lightGreyColor,
//                                                   ),
//                                                   child: Center(
//                                                       child: Column(
//                                                     mainAxisAlignment:
//                                                         MainAxisAlignment
//                                                             .center,
//                                                     children: [
//                                                       Icon(
//                                                         Icons.image,
//                                                         color: Colors.red,
//                                                       ),
//                                                       SizedBox(
//                                                         height: 6.0,
//                                                       ),
//                                                       Text(
//                                                         'Loading...',
//                                                         style: TextStyle(
//                                                           fontSize: 12.0,
//                                                           color: Colors.red,
//                                                         ),
//                                                       ),
//                                                     ],
//                                                   ))),
//                                           errorWidget: (context, url, error) =>
//                                               Container(
//                                                   height: 138,
//                                                   decoration: BoxDecoration(
//                                                     shape: BoxShape.circle,
//                                                     // color: MyColors.lightGreyColor,
//                                                   ),
//                                                   child: Center(
//                                                       child: Icon(
//                                                     Icons.error,
//                                                     color: Colors.red,
//                                                   ))),
//                                           // Container(color: MyColors.lightGreyColor, child: Icon(Icons.error)),
//                                         ),
//                                 ),
//                               ),
//                               // if (Provider.of<AppUser>(context, listen: false).reference.id ==
//                               //     Provider.of<ChannelOwnerViewModel>(context, listen: false).ownerChannel?.owner)
//                               //   Positioned.directional(
//                               //     textDirection: Directionality.of(context),
//                               //     end: 0,
//                               //     bottom: 10,
//                               //     child: Container(
//                               //       decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white),
//                               //       child: Icon(
//                               //         Icons.add_circle,
//                               //       ),
//                               //     ),
//                               //   )
//                             ],
//                           ),

//                           //space
//                           SizedBox(width: 10),

//                           // name and view channel button
//                           Expanded(
//                             child: Padding(
//                               padding: const EdgeInsets.only(bottom: 8),
//                               child: Column(
//                                 crossAxisAlignment: CrossAxisAlignment.start,
//                                 mainAxisAlignment: MainAxisAlignment.end,
//                                 children: [
//                                   Row(
//                                     mainAxisAlignment:
//                                         MainAxisAlignment.spaceBetween,
//                                     children: [
//                                       //name of channel
//                                       Expanded(
//                                           child: Text(
//                                               channelOwnerProvider
//                                                       .selectedChannel
//                                                       ?.channelName ??
//                                                   "Jason Roland",
//                                               maxLines: 2,
//                                               style: TextStyle(
//                                                   fontFamily: 'Poppins',
//                                                   fontWeight: FontWeight.w500,
//                                                   fontSize: 20))),
//                                     ],
//                                   ),
//                                   SizedBox(height: 8),

//                                   // total subscriber:
//                                   Text(
//                                       (channelOwnerProvider.selectedChannel ==
//                                                   null ||
//                                               channelOwnerProvider
//                                                       .selectedChannel
//                                                       ?.subscriberlist ==
//                                                   null)
//                                           ? '< 100 subscribers, 0 Videos'
//                                           : (channelOwnerProvider
//                                                       .selectedChannel!
//                                                       .subscriberlist!
//                                                       .length <
//                                                   100)
//                                               ? '< 100 subscribers, ${channelOwnerProvider.selectedChannel?.numberofcounts ?? 0} Videos'
//                                               : '${channelOwnerProvider.selectedChannel?.subscriberlist?.length}, ${channelOwnerProvider.selectedChannel?.numberofcounts ?? 0} Videos',
//                                       // channelOwnerProvider.selectedChannel?.subscriberlist.length  "90M subscriber - 1 Video",
//                                       style: TextStyle(
//                                           fontWeight: FontWeight.w500,
//                                           fontSize: 12,
//                                           color: redPrimaryColor)),
//                                 ],
//                               ),
//                             ),
//                           ),
//                         ],
//                       );
//                     }),
//                   ),
//                   SizedBox(height: 24),

//                   //Setting Heading
//                   Padding(
//                     padding: const EdgeInsets.symmetric(horizontal: 24),
//                     child: Row(
//                       children: [
//                         Text("My Videos",
//                             style: TextStyle(
//                                 fontFamily: 'Poppins',
//                                 fontWeight: FontWeight.w500,
//                                 fontSize: 18))
//                       ],
//                     ),
//                   ),
//                   SizedBox(height: 24),

//                   //Videos List
//                   // Expanded(
//                   //   child: ListView.builder(
//                   //       shrinkWrap: true,
//                   //       itemCount: 3,
//                   //       itemBuilder: (context, index) {
//                   //         return Padding(
//                   //           padding: const EdgeInsets.only(
//                   //             bottom: 16,
//                   //           ),
//                   //           //I convert Card to Container to remove elevation and match to design
//                   //           child: VideoItemWidget3(
//                   //             fromUploadVideoScreen: (index == 0 && widget.fromUploadVideoScreen == true) ? true : false,
//                   //             video: Video,
//                   //           ),
//                   //         );
//                   //       }),
//                   // ),
//                   (channelOwnerProvider.selectedChannel != null &&
//                           channelOwnerProvider.selectedChannel?.id != null)
//                       ? Expanded(
//                           // height: MediaQuery.of(context).size.height * 0.88,
//                           child: PaginateFirestore(
//                               itemBuilder: (context, documentSnapshots, index) {
//                                 Video video = Video.fromSnapshot(
//                                     documentSnapshots[index]);
//                                 return GestureDetector(
//                                     onTap: () {
//                                       // Navigator.push(context, MaterialPageRoute(builder: (_) => UserChannelView()));
//                                       // moveToChannelPage(context, channel: singleChannel);
//                                     },
//                                     child: Padding(
//                                       padding: const EdgeInsets.only(
//                                         bottom: 16,
//                                       ),
//                                       //I convert Card to Container to remove elevation and match to design
//                                       child: VideoItemWidget3(
//                                         fromUploadVideoScreen:
//                                             false, //(index == 0 && widget.fromUploadVideoScreen == true) ? true : false,
//                                         video: video,
//                                         onPlay: () =>
//                                             Provider.of<VideoPlayViewModel>(
//                                                     context,
//                                                     listen: false)
//                                                 .toVideoPlayPage(
//                                                     context, video),
//                                         // Methods.navigateToPage(
//                                         //     context, VideoPlayerScreen(video: video)),
//                                         onDeletePressed: (video) =>
//                                             onDeleteVideo(video),
//                                         onEditPressed: (video) =>
//                                             Methods.navigateToPage(context,
//                                                 EditVideoScreen(video)),
//                                       ),
//                                     ));
//                               },
//                               // orderBy is compulsory to enable pagination
//                               query: FirebasePath.videosC
//                                   .where('channelID',
//                                       isEqualTo: channelOwnerProvider
//                                           .selectedChannel?.id)
//                                   .orderBy('uploadTime', descending: true),
//                               //Change types accordingly
//                               itemBuilderType: PaginateBuilderType.listView,
//                               // to fetch real-time data
//                               isLive: true,
//                               // itemsPerPage from firestore
//                               itemsPerPage: 10,
//                               // initial loader
//                               initialLoader: const Center(
//                                 child: spinkitcircle,
//                               ),
//                               // bottom loader
//                               bottomLoader: const Center(
//                                 child: spinkitcircle,
//                               ),
//                               onEmpty: Column(
//                                 children: [
//                                   const SizedBox(
//                                     height: 24,
//                                   ),
//                                   Image.asset(
//                                     'assets/empty.png',
//                                     // height: 150,
//                                     // width: 150,
//                                   ),
//                                   const SizedBox(
//                                     height: 18,
//                                   ),
//                                   Text("No videos found in channel.",
//                                       style: TextStyle(
//                                           fontFamily: 'Poppins',
//                                           fontWeight: FontWeight.w400,
//                                           fontSize: 18)),
//                                 ],
//                               )
//                               // onError: ()=> ,
//                               ),
//                         )
//                       : Expanded(
//                           child: Center(
//                               child: Column(
//                             children: [
//                               const SizedBox(
//                                 height: 24,
//                               ),
//                               Image.asset(
//                                 'assets/empty.png',
//                                 // height: 150,
//                                 // width: 150,
//                               ),
//                               const SizedBox(
//                                 height: 18,
//                               ),
//                               Text("No videos found in channel.",
//                                   style: TextStyle(
//                                       fontFamily: 'Poppins',
//                                       fontWeight: FontWeight.w400,
//                                       fontSize: 18)),
//                             ],
//                           )),
//                         ),
//                 ],
//               ),
//             ),
//           ],
//         ),
//       ),
//     );
//   }

//   onDeleteVideo(Video video) {
//     Methods.showAlertDialog(
//       context: context,
//       dialog: CustomAlertDialog(
//         content: 'Are you sure you want to delete this video',
//         onConfirmClick: () {
//           Navigator.pop(context);
//           Provider.of<ChannelViewModel>(context, listen: false)
//               .deleteVideo(context, video: video);
//         },
//       ),
//     );
//   }
// }

// class JewTubeOutlinedButton extends StatelessWidget {
//   final String name;
//   final VoidCallback onTap;

//   const JewTubeOutlinedButton(
//       {Key? key, required this.name, required this.onTap})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return OutlinedButton(
//       style: OutlinedButton.styleFrom(
//         visualDensity: VisualDensity(vertical: -3),
//         padding: EdgeInsets.symmetric(vertical: 0, horizontal: 6),
//         side: BorderSide(color: redPrimaryColor),
//         shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
//       ),
//       onPressed: onTap,
//       child: Text(
//         name,
//         style: TextStyle(
//             fontFamily: 'Poppins', color: redPrimaryColor, fontSize: 12),
//       ),
//     );
//   }
// }

// class ToggleListTile extends StatelessWidget {
//   bool isActive;
//   final String title;

//   ToggleListTile({Key? key, this.isActive = false, required this.title})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return StatefulBuilder(builder: (context, setState) {
//       return SwitchListTile(
//         contentPadding: EdgeInsets.zero,
//         title: Text(
//           title,
//           style: TextStyle(
//             fontFamily: 'Poppins',
//           ),
//         ),
//         value: isActive,
//         activeColor: redPrimaryColor,
//         onChanged: (bool value) => setState(() {
//           isActive = value;
//         }),
//       );
//     });
//   }
// }

// class VideoItemWidget3 extends StatefulWidget {
//   final Video video;
//   final VoidCallback onPlay;
//   final Function(Video) onDeletePressed;
//   final Function(Video) onEditPressed;
//   final bool isSubscriptionBtnVisible;
//   final bool fromUploadVideoScreen;

//   const VideoItemWidget3({
//     required this.fromUploadVideoScreen,
//     required this.video,
//     required this.onPlay,
//     required this.onDeletePressed,
//     required this.onEditPressed,
//     this.isSubscriptionBtnVisible: true,
//   });

//   @override
//   _VideoItemWidget3State createState() => _VideoItemWidget3State();
// }

// class _VideoItemWidget3State extends State<VideoItemWidget3> {
//   late double width;

//   @override
//   Widget build(BuildContext context) {
//     print('thumbnail: ');
//     print((widget.video.thumbNail != null)
//         ? AWSPath.thumbnailFromVideoThumbnailId(widget.video,
//             widget.video.thumbNail!.split('/').last.split('.').first)
//         : AWSPath.thumbnailFromVideo(widget.video));
//     width = MediaQuery.of(context).size.width;
//     return (widget.fromUploadVideoScreen == true)
//         ? GestureDetector(
//             onTap: widget.onPlay,
//             child: Container(
//                 margin: EdgeInsets.symmetric(
//                   horizontal: 26,
//                 ),
//                 height: 105,
//                 child: Row(
//                   mainAxisAlignment: MainAxisAlignment.start,
//                   crossAxisAlignment: CrossAxisAlignment.start,
//                   children: [
//                     Stack(
//                       children: [
//                         Container(
//                           height: 104,
//                           width: 180,
//                           decoration: BoxDecoration(
//                               borderRadius: BorderRadius.circular(12),
//                               image: DecorationImage(
//                                   image: AssetImage(
//                                     'assets/background_png.png',
//                                   ),
//                                   fit: BoxFit.cover)),
//                         ),
//                         Container(
//                           height: 104,
//                           width: 180,
//                           alignment: Alignment.center,
//                           child: Text(
//                             'Uploading...',
//                             style: TextStyle(
//                                 fontFamily: 'Poppins',
//                                 color: Colors.white,
//                                 fontSize: 12.0),
//                           ),
//                           decoration: BoxDecoration(
//                               borderRadius: BorderRadius.circular(12),
//                               color: Colors.red.withOpacity(0.6)),
//                         ),
//                         // ClipRRect(borderRadius: BorderRadius.circular(8.0), child: Image.asset('assets/profile.png')),
//                         //Video Duration
//                         Positioned(
//                             bottom: 6.0,
//                             right: 6.0,
//                             child: Container(
//                               decoration: BoxDecoration(
//                                   color: Colors.black,
//                                   borderRadius: BorderRadius.circular(5)),
//                               child: Padding(
//                                 padding: const EdgeInsets.only(
//                                     left: 8.0,
//                                     right: 8.0,
//                                     top: 5.0,
//                                     bottom: 5.0),
//                                 child: Text(
//                                   Methods.millisecondsToHMS(100000),
//                                   style: TextStyle(
//                                       fontFamily: 'Poppins',
//                                       color: Colors.white,
//                                       fontSize: 12.0),
//                                 ),
//                               ),
//                             )),
//                       ],
//                     ),
//                     SizedBox(
//                       width: 14,
//                     ),
//                     Flexible(
//                       child: Column(
//                         crossAxisAlignment: CrossAxisAlignment.start,
//                         children: [
//                           Text(
//                             'A True Friend - Rabbi Meyer Redid',
//                             maxLines: 2,
//                             overflow: TextOverflow.ellipsis,
//                             style: TextStyle(
//                                 fontFamily: 'Poppins',
//                                 fontSize: 16,
//                                 fontWeight: FontWeight.w400),
//                           ),
//                           SizedBox(
//                             height: 10,
//                           ),
//                           Text(
//                             '38 min ago - 5 views',
//                             maxLines: 1,
//                             overflow: TextOverflow.ellipsis,
//                             style: TextStyle(
//                                 fontFamily: 'Poppins',
//                                 color: MyColors.greyColor,
//                                 fontSize: 12,
//                                 fontWeight: FontWeight.w500),
//                           ),
//                         ],
//                       ),
//                     ),
//                     SizedBox(
//                       width: 6,
//                     ),
//                     Icon(
//                       Icons.more_vert,
//                       color: MyColors.greyColor,
//                       size: 18,
//                     ),
//                   ],
//                 )),
//           )
//         : GestureDetector(
//             onTap: widget.onPlay,
//             child: Container(
//                 margin: EdgeInsets.symmetric(
//                   horizontal: 26,
//                 ),
//                 height: 105,
//                 child: Row(
//                   mainAxisAlignment: MainAxisAlignment.start,
//                   crossAxisAlignment: CrossAxisAlignment.start,
//                   children: [
//                     Stack(
//                       children: [
//                         ClipRRect(
//                           borderRadius: BorderRadius.circular(8.0),
//                           child: CachedNetworkImage(
//                             fit: BoxFit.cover,
//                             width: 160,
//                             height: 90,
//                             // imageUrl: widget.video.thumbNail!,
//                             // imageUrl: AWSPath.thumbnailFromVideo(widget.video),
//                             imageUrl: (widget.video.thumbNail != null)
//                                 ? AWSPath.thumbnailFromVideoThumbnailId(
//                                     widget.video,
//                                     widget.video.thumbNail!
//                                         .split('/')
//                                         .last
//                                         .split('.')
//                                         .first)
//                                 : AWSPath.thumbnailFromVideo(widget.video),
//                             placeholder: (context, url) => Container(
//                                 // height: 200.0,
//                                 color: MyColors.lightGreyColor,
//                                 child:
//                                     // Center(child: spinkitcircle),
//                                     Center(
//                                         child: Column(
//                                   mainAxisAlignment: MainAxisAlignment.center,
//                                   children: [
//                                     Icon(Icons.image, color: Colors.red),
//                                     SizedBox(
//                                       height: 6.0,
//                                     ),
//                                     Text(
//                                       'Loading...',
//                                       style: TextStyle(
//                                           fontSize: 12.0, color: Colors.red),
//                                     ),
//                                   ],
//                                 ))),
//                             // progressIndicatorBuilder:
//                             //     (context, url, downloadProgress) => Center(
//                             //   child: CircularProgressIndicator(
//                             //     value: downloadProgress.progress,
//                             //   ),
//                             // ),
//                             errorWidget: (context, url, error) =>
//                                 Center(child: Icon(Icons.error)),
//                           ),
//                         ),
//                         //Video Duration
//                         Positioned(
//                           bottom: 0.0,
//                           right: 0.0,
//                           child: widget.video.videoduration != null
//                               ? Container(
//                                   color: Colors.black,
//                                   child: Padding(
//                                     padding: const EdgeInsets.only(
//                                         left: 8.0,
//                                         right: 8.0,
//                                         top: 5.0,
//                                         bottom: 5.0),
//                                     child: Text(
//                                       Methods.millisecondsToHMS(
//                                           widget.video.videoduration!),
//                                       style: TextStyle(
//                                           color: Colors.white, fontSize: 12.0),
//                                     ),
//                                   ),
//                                 )
//                               : Container(width: 0, height: 0),
//                         ),
//                       ],
//                     ),
//                     // Stack(
//                     //   children: [
//                     //     Container(
//                     //       height: 104,
//                     //       width: 180,
//                     //       decoration: BoxDecoration(
//                     //           borderRadius: BorderRadius.circular(12),
//                     //           image: DecorationImage(
//                     //               image: AssetImage(
//                     //                 'assets/background_png.png',
//                     //               ),
//                     //               fit: BoxFit.cover)),
//                     //     ),
//                     //     // ClipRRect(borderRadius: BorderRadius.circular(8.0), child: Image.asset('assets/profile.png')),
//                     //     //Video Duration
//                     //     Positioned(
//                     //         bottom: 6.0,
//                     //         right: 6.0,
//                     //         child: Container(
//                     //           decoration: BoxDecoration(color: Colors.black, borderRadius: BorderRadius.circular(5)),
//                     //           child: Padding(
//                     //             padding: const EdgeInsets.only(left: 8.0, right: 8.0, top: 5.0, bottom: 5.0),
//                     //             child: Text(
//                     //               Methods.millisecondsToHMS(100000),
//                     //               style: TextStyle(fontFamily: 'Poppins', color: Colors.white, fontSize: 12.0),
//                     //             ),
//                     //           ),
//                     //         )),
//                     //   ],
//                     // ),
//                     SizedBox(
//                       width: 14,
//                     ),
//                     Expanded(
//                       child: Column(
//                         crossAxisAlignment: CrossAxisAlignment.start,
//                         children: [
//                           Expanded(
//                             flex: 1,
//                             child: Text(
//                               widget.video.videoTitle,
//                               maxLines: 2,
//                               overflow: TextOverflow.ellipsis,
//                               style: TextStyle(
//                                   fontFamily: 'Poppins',
//                                   fontSize: 16,
//                                   fontWeight: FontWeight.w400),
//                             ),
//                           ),
//                           Expanded(
//                             flex: 1,
//                             child: Text(
//                               (widget.video.views == null ||
//                                       widget.video.views! < 100)
//                                   ? '${Jiffy(widget.video.uploadTime).fromNow()}\n< 100 views'
//                                   : '${Jiffy(widget.video.uploadTime).fromNow()} - ${widget.video.views} views', //''  widget.video.views,// '38 min ago - 5 views',
//                               maxLines: 2,
//                               overflow: TextOverflow.ellipsis,
//                               style: TextStyle(
//                                   fontFamily: 'Poppins',
//                                   color: MyColors.greyColor,
//                                   fontSize: 12,
//                                   fontWeight: FontWeight.w500),
//                             ),
//                           ),
//                         ],
//                       ),
//                     ),
//                     SizedBox(
//                       width: 6,
//                     ),
//                     Icon(
//                       Icons.more_vert,
//                       color: MyColors.greyColor,
//                       size: 18,
//                     ),
//                   ],
//                 )),
//           );
//   }
// }
