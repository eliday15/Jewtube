import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jiffy/jiffy.dart';
import 'package:provider/provider.dart';
import 'video_duration_view.dart';

class SubscriptionItemView extends StatelessWidget {
  final Channel channel;

  const SubscriptionItemView({required this.channel, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    List<Video> recentVideosList = channel.recentVideosList;
    Video firstVideo = recentVideosList[0];
    return Column(
      children: [
        //channel info view
        ListTile(
          onTap: () => moveToChannelPage(context, video: firstVideo),
          contentPadding: EdgeInsets.all(0.0),
          leading: CircleAvatar(
            radius: 27,
            backgroundImage: (firstVideo.channelImage == null ||
                    firstVideo.channelImage == "")
                ? AssetImage("assets/no_img.png")
                : CachedNetworkImageProvider(
                        AWSPath.channelAvatarURL(
                          firstVideo.channelID,
                          avatarUrl: firstVideo.channelImage,
                        ))
                    as ImageProvider,
          ),
          title: Text(channel.channelName),
          subtitle: Text(Jiffy.parse(channel.recentUploadTime.toString()).fromNow()),
          trailing: Text(
            'Visit Channel',
            style: TextStyle(
              color: MyColors.primaryColor,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
        //video view
        SizedBox(height: 10.0),
        SubscriptionChannelVideosItemView(
          channel: channel,
          onPlay: (video) =>
              Provider.of<VideoPlayViewModel>(context, listen: false)
                  .playVideoFromAnyScreen(context, video: video, channel: channel),
          onChannelView: (video) => moveToChannelPage(context, video: video),
        ),
        SizedBox(height: 20.0),
      ],
    );
  }
}

class SubscriptionChannelVideosItemView extends StatelessWidget {
  final Channel channel;
  final Function(Video) onPlay;
  final Function(Video) onChannelView;
  const SubscriptionChannelVideosItemView({
    required this.channel,
    required this.onPlay,
    required this.onChannelView,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    List<Video> recentVideosList = channel.recentVideosList;
    final firstVideo = recentVideosList[0];
    //horizontal list length
    int horizontalListLength =
        recentVideosList.length >= 3 ? 3 : recentVideosList.length;

    return Column(
      children: [
        Stack(
          children: [
            //thumbnail
            VideoView(
              video: firstVideo,
              width: MediaQuery.of(context).size.width - 32,
              onTap: () => onPlay(firstVideo),
            ),

            //title and durationview
            Positioned(
              bottom: 12.0,
              left: 12.0,
              right: 12.0,
              child: Text(
                firstVideo.videoTitle,
                style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
          ],
        ),
        //
        SizedBox(height: 10.0),
        // video horizontal view
        SizedBox(
          height: 90.0,
          child: ListView.builder(
            itemCount: horizontalListLength + 1,
            scrollDirection: Axis.horizontal,
            itemBuilder: (_, index) {
              return index < horizontalListLength
                  ? Padding(
                      padding: const EdgeInsets.only(right: 15.0),
                      child: VideoView(
                        video: recentVideosList[index],
                        width: 120.0,
                        height: 90.0,
                        onTap: () => onPlay(recentVideosList[index]),
                        // onTap: () {
                        //   debugPrint(
                        //       "recentVideosList[index]: ${recentVideosList[index].id}");
                        // },
                      ),
                    )
                  : videoCountView(Provider.of<ThemeProviderViewModel>(context, listen: false), firstVideo, horizontalListLength);
            },
          ),
        ),
      ],
    );
  }

  Widget videoCountView(ThemeProviderViewModel themeProvider, Video firstVideo, int horizontalListLength) {
    return GestureDetector(
      onTap: () => onChannelView(firstVideo),
      child: Container(
        margin: const EdgeInsets.all(3.0),
        padding: const EdgeInsets.symmetric(horizontal: 15.0),
        decoration: BoxDecoration(
          color: themeProvider.isDarkMode ? Colors.black : Colors.white,
          borderRadius: BorderRadius.circular(15.0),
          border: Border.all(color: themeProvider.isDarkMode ? Colors.white : Colors.black),
        ),
        child: Center(
          child: Text(
            '+ ${channel.numberofcounts - horizontalListLength}',
            style: TextStyle(
              color: themeProvider.isDarkMode ? Colors.white : Colors.black,
              fontWeight: FontWeight.bold,
              fontSize: 18.0,
            ),
          ),
        ),
      ),
    );
  }
}

class VideoView extends StatelessWidget {
  final Video video;
  final double width;
  final double? height;
  final VoidCallback? onTap;
  const VideoView({
    required this.onTap,
    required this.video,
    this.width = double.infinity,
    this.height,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        GestureDetector(
          onTap: onTap,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(8.0),
            child: AspectRatio(
              aspectRatio: 16 / 9,
              child: CachedNetworkImage(
                fit: BoxFit.cover,
                width: width,
                height: height,
                imageUrl: AWSPath.thumbnailFromVideoData(video),
                placeholder: (context, url) => Container(
                  color: MyColors.lightGreyColor,
                ),
                errorWidget: (context, url, error) => Container(
                  color: MyColors.lightGreyColor,
                  height: 250,
                  child: Center(child: Icon(Icons.error)),
                ),
              ),
            ),
          ),
        ),
        // Video Duration
        Positioned(
          right: 12.0,
          bottom: 12.0,
          child: VideoDurationView(
            duration: video.videoduration!,
            fontSize: 9.0,
          ),
        ),

        // Video Watch Duration RedLine
        Positioned(
          bottom: 0,
          left: 0,
          // right: 0,
          child: SizedBox(
            child: Container(
              color: MyColors.watchTimeColor,
              height: 6,
              width: getVideoWatchLineWidth(video, videoViewWidth: width),
            ),
          ),
        ),
      ],
    );
  }
}
