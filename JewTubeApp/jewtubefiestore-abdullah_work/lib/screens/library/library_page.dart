import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/screens/bottomnavbar/local_widgets/drawerwidget.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/player_controller.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/download_task.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:jewtubefirestore/widgets/dropdownbutton.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';
import '../../generated/l10n.dart';

class LibraryPage extends StatefulWidget {
  LibraryPage({Key? key}) : super(key: key);

  @override
  State<LibraryPage> createState() => _LibraryPageState();
}

class _LibraryPageState extends State<LibraryPage> {
  final scaffoldKey = GlobalKey<ScaffoldState>();

  @override
  Widget build(BuildContext context) {
    final videoPlayModel = Provider.of<VideoPlayViewModel>(context, listen: false);

    return Scaffold(
      key: scaffoldKey,
      drawer: Consumer<NavBarViewModel>(
        builder: (_, model, __) {
          if (AppData.isAdmin) {
            return MyDrawer();
          } else
            return SizedBox.shrink();
        },
      ),
      appBar: homeAppBar(context, scaffoldKey),
      body: Padding(
        padding: const EdgeInsets.all(20.0),
        child: Consumer<AppUser>(builder: (_, model, __) {
          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Visibility(
                visible: model.recentWatchVideos.length > 0,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Recent',
                          style: TextStyle(
                              fontWeight: FontWeight.bold, fontSize: 20.0),
                        ),
                        GestureDetector(
                          onTap: () => navigateToRecentWatchHistoryScreen(),
                          child: Text(
                            'View All',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 14.0,
                              color: MyColors.primaryColor,
                            ),
                          ),
                        ),
                      ],
                    ),

                    SizedBox(height: 20.0),

                    //horizontal recent watch videos list
                    SizedBox(
                      height: 200.0,
                      child: ListView.builder(
                        itemCount: model.recentWatchVideos.length,
                        scrollDirection: Axis.horizontal,
                        itemBuilder: (context, index) {
                          final video = model.recentWatchVideos[index];
                          final channel = videoPlayModel.getChannelFromCache(video.channelID);

                          if (channel != null) {
                            return RecentWatchListTile(
                              video: video,
                              channel: channel,
                              removeFromWatchHistory: (video) => model.removeVideoFromWatchList(video),
                            );
                          }

                          return FutureBuilder(
                            future: videoPlayModel.getChannelWithCache(video.channelID), // Asynchronously fetch the channel
                            builder: (context, AsyncSnapshot<Channel> snapshot) {
                              if (snapshot.connectionState == ConnectionState.waiting) {
                                // Show a loading spinner while waiting for the channel data
                                return const Center(child: spinkitcircle);
                              }
                              if (snapshot.hasError) {
                                // Handle the error case
                                return Center(child: Text('Error loading channel data'));
                              }
                              if (!snapshot.hasData) {
                                // Handle case when there's no data
                                return Center(child: Text('Channel data not found'));
                              }

                              // Channel data is available, now we can return the RecentWatchListTile
                              final channel = snapshot.data!;
                              return RecentWatchListTile(
                                video: video,
                                channel: channel,
                                removeFromWatchHistory: (video) => model.removeVideoFromWatchList(video),
                              );
                            },
                          );
                        },
                      ),
                    ),

                    //divider
                    Divider(thickness: 1.0, height: 20.0),
                  ],
                ),
              ),

              FutureBuilder(
                future: Provider.of<PlayerController>(context, listen: false).loadDownloadTasks(),
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const ListTile(
                      leading: const Icon(Icons.file_download_rounded),
                      title: Text('Downloads'),
                      subtitle: Text('Loading...'),
                      trailing: CircularProgressIndicator(),
                    );
                  }
                  if (snapshot.hasError) {
                    return ListTile(
                      leading: const Icon(Icons.file_download_rounded),
                      title: Text(S.of(context).downloads),
                      subtitle: Text('Error loading downloads'),
                      trailing: const Icon(Icons.error),
                      onTap: () => Navigator.pushNamed(context, MyDownloadScreenRoute),
                    );
                  }

                  return Consumer<PlayerController>(
                    builder: (context, playerController, child) {
                      final downloads = playerController.downloadTasks;
                      final completedDownloads = downloads.where((task) => 
                        task.status == DownloadTaskStatus.complete).length;

                      return ListTile(
                        leading: const Icon(Icons.file_download_rounded),
                        title: Text(S.of(context).downloads),
                        subtitle: Text('${completedDownloads} archivos'),
                        trailing: const Icon(Icons.file_download_done_rounded),
                        onTap: () => Navigator.pushNamed(context, MyDownloadScreenRoute),
                      );
                    },
                  );
                },
              )
            ],
          );
        }),
      ),
    );
  }

  navigateToRecentWatchHistoryScreen() {
    Navigator.pushNamed(context, RecenWatchHistoryRoute);
  }
}

class RecentWatchListTile extends StatelessWidget {
  final Video video;
  final Channel channel;
  final Function(Video) removeFromWatchHistory;
  const RecentWatchListTile(
      {required this.video, required this.channel, required this.removeFromWatchHistory, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    final videoPlayModel =
    Provider.of<VideoPlayViewModel>(context, listen: false);
    int statusCode = 0;

    // Set random views to video
    final homeViewModel = Provider.of<HomeViewModel>(context, listen: false);
    if (video.views == null || video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(video.id!);
      video.views = views;
    }

    return Padding(
      padding: EdgeInsets.only(right: 10.0),
      child: GestureDetector(
        onTap: () => statusCode != 403
            ? videoPlayModel.playVideoFromAnyScreen(context, video: video, channel: channel)
            : null,
        child: SizedBox(
          width: 185.0,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(8.0),
                child: AspectRatio(
                  aspectRatio: 16 / 9,
                  child: CachedNetworkImage(
                    imageUrl: AWSPath.thumbnailFromVideoData(video),
                    fit: BoxFit.cover,
                    width: 170.0,
                    height: 120.0,
                    placeholder: (context, url) =>
                        Container(color: MyColors.lightGreyColor),
                    errorWidget: (context, url, error) {
                      if (error is Exception) {
                        if (error.toString().contains('403')) {
                          statusCode = 403;
                          // Show generic image error icon instead of "video deleted" text
                          return Container(
                            color: MyColors.lightGreyColor,
                            child: Center(child: Icon(Icons.image_not_supported, color: Colors.grey[600], size: 40)),
                          );
                        }
                      }
                      // For other errors, show broken image icon
                      return Container(
                        color: MyColors.lightGreyColor,
                        child: Center(child: Icon(Icons.broken_image, color: Colors.grey[600], size: 40)),
                      );
                    },
                  ),
                ),
              ),
              SizedBox(height: 5.0),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Flexible(
                    child: Text(
                      video.videoTitle,
                      style: TextStyle(
                          fontWeight: FontWeight.bold, fontSize: 13.0),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  DropDownButton(
                    onChanged: (value) => removeFromWatchHistory(video),
                  ),
                ],
              ),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Flexible(
                    flex: 2,
                    child: Text(
                      video.channelName,
                      style: TextStyle(color: MyColors.greyColor),
                      overflow: TextOverflow.ellipsis,
                      maxLines: 1,
                    ),
                  ),
                  Spacer(),
                  Flexible(
                    flex: 1,
                    child: Text(
                      "Views: ${video.views}",
                      style: TextStyle(color: MyColors.greyColor),
                      maxLines: 2,
                    ),
                  ),
                ],
              )
            ],
          ),
        ),
      ),
    );
  }
}