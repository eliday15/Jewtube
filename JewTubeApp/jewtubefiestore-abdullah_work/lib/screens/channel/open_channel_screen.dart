import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/recommended_video_thumbnail.dart';
import 'package:provider/provider.dart';
import '../../core/viewmodels/homeviewmodel.dart';
import '../../core/viewmodels/videoplayer/videoplaymodel.dart';
import 'local_widget/channelimagewidget.dart';

class OpenChannelScreen extends StatefulWidget {
  final Channel channel;
  final bool isFromHome;

  const OpenChannelScreen(
      {required this.channel, this.isFromHome = true, Key? key})
      : super(key: key);

  @override
  _OpenChannelScreenState createState() => _OpenChannelScreenState();
}

class _OpenChannelScreenState extends State<OpenChannelScreen> {
  late String? channelAvatar = widget.channel.profileurl;
  late String channelName = widget.channel.channelName;
  late String channelId = widget.channel.id;
  late int channelSubscribers = (widget.channel.fakeSubscribers ?? 0) + widget.channel.subscriberlist.length;

  late ChannelViewModel channelViewModel;
  final scrollController = ScrollController();

  late HomeViewModel homeViewModel =
  Provider.of<HomeViewModel>(context, listen: false);

  @override
  void initState() {
    scrollController.addListener(() {
      if (scrollController.position.maxScrollExtent ==
          scrollController.offset) {
        if (channelViewModel.state == ViewState.Idle) {
          debugPrint('loadmore channel videos');
          channelViewModel.loadChannelVideosById();
        }
      }
    });
    super.initState();

    // Set random subscribers
    if (channelSubscribers < 200) {
      final subscribers = homeViewModel.addRandomSubscribersToChannel(channelId);

      setState(() {
        channelSubscribers = subscribers;
      });
    }
  }

  List<Video> videoList = [];

  @override
  Widget build(BuildContext context) {
    channelViewModel = Provider.of<ChannelViewModel>(context, listen: false);
    final videoPlayModel = Provider.of<VideoPlayViewModel>(context, listen: false);

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
            icon: Icon(Icons.adaptive.arrow_back,
                color: Theme.of(context).colorScheme.secondary),
            onPressed: () {
              print("back pressed");
              if (widget.isFromHome) {
                Navigator.of(context).pop();
              }
              else {
                Navigator.of(context, rootNavigator: true).pop();
              }
            }),
        title: Text(
          channelName,
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        surfaceTintColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: kAppBarElevation,
      ),
      body: SingleChildScrollView(
        controller: scrollController,
        child: Column(
          children: [
            SizedBox(height: 15.0),
            ChannelProfileWidget(
              channelName: channelName,
              channelId: channelId,
              channelSubscribers: channelSubscribers,
            ),
            SizedBox(height: 16.0),
            Consumer<ChannelViewModel>(builder: (context, model, child) {
              return ListView.builder(
                shrinkWrap: true,
                physics: NeverScrollableScrollPhysics(),
                itemCount: model.channelVideoList.length,
                itemBuilder: (context, index) {
                  if (model.channelVideoList[index].channelName == channelName) {
                    Video video = model.channelVideoList[index];
                    final channel = videoPlayModel.getChannelFromCache(video.channelID);

                    if (channel != null) {
                      return VideoItemWidget3(
                        video: video,
                        channel: channel,
                        showIconMore: AppData.isAdmin,
                        isFromHome: widget.isFromHome,
                      );
                    }

                    // Use FutureBuilder to handle the asynchronous fetch for channel
                    return FutureBuilder<Channel>(
                      future: videoPlayModel.getChannelWithCache(video.channelID), // Fetch the channel asynchronously
                      builder: (context, snapshot) {
                        if (snapshot.connectionState == ConnectionState.waiting) {
                          // Show a loading spinner while waiting for the channel data
                          return Container();
                        }
                        if (snapshot.hasError) {
                          // Handle error case
                          return Center(child: Text('Error fetching channel'));
                        }
                        if (!snapshot.hasData) {
                          // Handle case where channel data is not available
                          return Center(child: Text('Channel not found'));
                        }

                        // Once the channel data is available, render the widget
                        final channel = snapshot.data!;
                        return VideoItemWidget3(
                          video: video,
                          channel: channel,
                          showIconMore: AppData.isAdmin,
                          isFromHome: widget.isFromHome,
                        );
                      },
                    );
                  } else {
                    return Container();
                  }
                },
              );
            }),
            Consumer<ChannelViewModel>(
              builder: (context, model, child) => model.state == ViewState.Busy
                  ? spinkitcircle
                  : Container(width: 0.0, height: 0.0),
            ),
            SizedBox(height: 90.0),
          ],
        ),
      ),
    );
  }

  onDeleteVideo(Video video, ChannelViewModel model) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video',
        onConfirmClick: () {
          Navigator.pop(context);
          model.deleteVideo(context, video: video);
        },
      ),
    );
  }

  @override
  void dispose() {
    scrollController.dispose();
    super.dispose();
  }
}
