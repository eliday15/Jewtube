import 'dart:math';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/dumydata.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/widgets/recommended_video_thumbnail.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

final redPrimaryColor = Color(0xffD74735);
final greyColor = Color(0xff727272);

class MyChannelScreen extends StatefulWidget {
  final AppUser user;
  final bool requestChannelData;
  const MyChannelScreen(
      {Key? key, required this.user, this.requestChannelData = true})
      : super(key: key);

  @override
  State<MyChannelScreen> createState() => _MyChannelScreenState();
}

class _MyChannelScreenState extends State<MyChannelScreen> {
  final IChannelRepository _channelRepository = locator<IChannelRepository>();

  List<Video> _videos = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 10;

  final ScrollController _scrollController = ScrollController();

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent * 0.9) {
      if (!_isLoading && _hasMore) {
        _loadMoreVideos();
      }
    }
  }

  Future<void> _loadVideos(String channelId) async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final response = await _channelRepository.getChannelVideos(
        channelId,
        page: 1,
        perPage: _perPage,
      );

      setState(() {
        _videos = response.items;
        _hasMore = response.hasMore;
        _isLoading = false;
      });
    } catch (e) {
      print('Failed to load channel videos: $e');
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadMoreVideos() async {
    if (_isLoading || !_hasMore) return;

    final channelOwnerProvider =
        Provider.of<ChannelOwnerViewModel>(context, listen: false);
    final channelId = channelOwnerProvider.ownerChannel?.id;
    if (channelId == null) return;

    setState(() => _isLoading = true);

    try {
      final response = await _channelRepository.getChannelVideos(
        channelId,
        page: _currentPage + 1,
        perPage: _perPage,
      );

      setState(() {
        _videos.addAll(response.items);
        _currentPage++;
        _hasMore = response.hasMore;
        _isLoading = false;
      });
    } catch (e) {
      print('Failed to load more videos: $e');
      setState(() => _isLoading = false);
    }
  }

  // widgets
  editIconPositioned(Channel channel, {VoidCallback? onTap}) {
    if (widget.user.userId == channel.ownerID)
      return Positioned(
        top: 12,
        right: 12,
        child: InkWell(
          onTap: onTap,
          child: Container(
            height: 24,
            width: 24,
            margin: const EdgeInsets.all(4.0),
            decoration:
            BoxDecoration(color: Colors.white, shape: BoxShape.circle),
            child: Padding(
              padding: const EdgeInsets.all(0.0),
              child: Icon(Icons.edit, color: Colors.red, size: 16),
            ),
          ),
        ),
      );

    return SizedBox.shrink();
  }

  String getChannelUrl(ChannelOwnerViewModel channelOwnerProvider) {
    return channelOwnerProvider.ownerChannel?.profileurl != null
        ? AWSPath.channelAvatarURL(
            channelOwnerProvider.ownerChannel?.id ?? '',
            avatarUrl: channelOwnerProvider.ownerChannel?.profileurl,
          )
        : DumyData.exampleProfileUrl;
  }

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);

    if (widget.requestChannelData) {
      Provider.of<ChannelOwnerViewModel>(context, listen: false)
          .loadUserChannel(widget.user).then((_) {
        // Load videos after channel is loaded
        final channelOwnerProvider =
            Provider.of<ChannelOwnerViewModel>(context, listen: false);
        if (channelOwnerProvider.ownerChannel?.id != null) {
          _loadVideos(channelOwnerProvider.ownerChannel!.id);
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    // final bool isVerified = true;
    final channelOwnerProvider =
    Provider.of<ChannelOwnerViewModel>(context, listen: true);
    final themeProvider =
    Provider.of<ThemeProviderViewModel>(context, listen: false);

    final channel = channelOwnerProvider.ownerChannel!;

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              // color: Theme.of(context).buttonColor,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          S.of(context).my_channel,
          textAlign: TextAlign.center,
          style: TextStyle(
              fontFamily: 'Poppins',
              fontWeight: FontWeight.w500,
              fontSize: 22,
              color: themeProvider.isDarkMode ? Colors.white : Colors.black),
        ),
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: 0.0,
      ),
      resizeToAvoidBottomInset: false,
      floatingActionButton: Visibility(
        visible: widget.user.userId == channel.ownerID &&
            channel.status == ReviewStatus.approved,
        child: FloatingActionButton(
          backgroundColor: Theme.of(context).primaryColor,
          elevation: 1,
          onPressed: () async {
            Provider.of<ChannelOwnerViewModel>(context, listen: false)
                .newUploadToChannel(context, channel: channel);
          },
          child: Icon(Icons.add, color: Theme.of(context).colorScheme.secondary
            // color: Theme.of(context).buttonColor,
          ),
        ),
      ),
      body: Container(
        height: double.infinity,
        child: Stack(
          children: [
            //cover photo View
            ClipRRect(
              child: channelOwnerProvider.isUploading
                  ? Container(
                height: 138,
                color: Colors.white, // Change to white color
              )
                  : Image.network(
                getChannelUrl(channelOwnerProvider),
                key: ValueKey(new Random().nextInt(100)),
                fit: BoxFit.cover,
                width: double.infinity,
                height: 138,
                errorBuilder: (_, __, ___) => Container(
                  color: MyColors.lightGreyColor,
                  child: Icon(Icons.error),
                ),
              ),
            ),

            editIconPositioned(channel, onTap: () async {
              channelOwnerProvider.uploadChannelProfileImage(context,
                  channel: channel);
            }),
            Positioned.fill(
              top: 96,
              child: Column(
                children: [
                  // channel header
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 20),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        GestureDetector(
                          onTap: () async {
                            if (!channelOwnerProvider.isUploading &&
                                channelOwnerProvider.ownerChannel?.ownerID !=
                                    null) {
                              await channelOwnerProvider
                                  .uploadChannelProfileImage(context,
                                  channel: channel);
                              setState(() {});
                            }
                          },
                          child: CircleAvatar(
                            maxRadius: 50,
                            child: channelOwnerProvider.isUploading
                                ? Container(
                              height: 138,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white, // Change to white color
                              ),
                            )
                                : CircleAvatar(
                              child: ClipOval(
                                child: Image.network(
                                  getChannelUrl(channelOwnerProvider),
                                  width: 100,
                                  height: 100,
                                  fit: BoxFit.cover,
                                ),
                              ),
                              backgroundColor: Colors.white,
                              radius: 50,
                            ),
                          ),
                        ),
                        SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisAlignment: MainAxisAlignment.end,
                            children: [
                              SizedBox(height: 50.0),
                              Row(
                                mainAxisAlignment:
                                MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Text(
                                      channel.channelName,
                                      maxLines: 2,
                                      style: TextStyle(
                                        fontFamily: 'Poppins',
                                        fontWeight: FontWeight.w500,
                                        fontSize: 20,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              SizedBox(height: 8),
                              Text(
                                '${channel.subscriberlist.length} subscribers, ${channel.numberofcounts} videos',
                                style: TextStyle(
                                  fontWeight: FontWeight.w500,
                                  fontSize: 12,
                                  color: redPrimaryColor,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          decoration: BoxDecoration(
                            color: MyColors.statusColor(channel.status)
                                .withOpacity(0.2),
                            borderRadius: BorderRadius.circular(8.0),
                          ),
                          padding: const EdgeInsets.symmetric(
                              vertical: 4, horizontal: 8),
                          child: Text(
                            reviewStatusToSpaceString(channel.status),
                            style: TextStyle(
                              color: MyColors.statusColor(channel.status),
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  SizedBox(height: 16),
                  channel.rejectionReasonList != null &&
                      channel.rejectionReasonList!.length > 0
                      ? Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 20.0),
                    child: Align(
                      alignment: Alignment.centerLeft,
                      child: Container(
                        padding: EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: MyColors.statusColor(channel.status)
                              .withOpacity(0.2),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: channel.rejectionReasonList!
                              .map((e) => Row(
                            children: [
                              Expanded(
                                child: Padding(
                                  padding:
                                  const EdgeInsets.symmetric(
                                      vertical: 2),
                                  child: Text(
                                    e,
                                    style:
                                    TextStyle(fontSize: 13),
                                  ),
                                ),
                              )
                            ],
                          ))
                              .toList(),
                        ),
                      ),
                    ),
                  )
                      : SizedBox.shrink(),
                  SizedBox(height: 16),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24),
                    child: Row(
                      children: [
                        Text(
                          "My Videos",
                          style: TextStyle(
                            fontFamily: 'Poppins',
                            fontWeight: FontWeight.w500,
                            fontSize: 18,
                          ),
                        )
                      ],
                    ),
                  ),
                  SizedBox(height: 24),
                  Expanded(
                    child: _isLoading && _videos.isEmpty
                        ? const Center(child: spinkitcircle)
                        : _videos.isEmpty
                            ? Column(
                                children: [
                                  const SizedBox(height: 24),
                                  Image.asset('assets/empty.png'),
                                  const SizedBox(height: 18),
                                  Text(
                                    "No videos found in channel.",
                                    style: TextStyle(
                                      fontFamily: 'Poppins',
                                      fontWeight: FontWeight.w400,
                                      fontSize: 18,
                                    ),
                                  ),
                                ],
                              )
                            : RefreshIndicator(
                                onRefresh: () async {
                                  final channelId =
                                      channelOwnerProvider.ownerChannel?.id;
                                  if (channelId != null) {
                                    await _loadVideos(channelId);
                                  }
                                },
                                child: ListView.builder(
                                  controller: _scrollController,
                                  itemCount: _videos.length + (_hasMore ? 1 : 0),
                                  itemBuilder: (context, index) {
                                    if (index == _videos.length) {
                                      return _hasMore && !_isLoading
                                          ? const Center(
                                              child: Padding(
                                                padding: EdgeInsets.all(16),
                                                child: spinkitcircle,
                                              ),
                                            )
                                          : const SizedBox.shrink();
                                    }

                                    final video = _videos[index];
                                    return Padding(
                                      padding: const EdgeInsets.only(bottom: 16),
                                      child: VideoItemWidget3(
                                        video: video,
                                        channel: channel,
                                      ),
                                    );
                                  },
                                ),
                              ),
                  )
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class JewTubeOutlinedButton extends StatelessWidget {
  final String name;
  final VoidCallback onTap;

  const JewTubeOutlinedButton(
      {Key? key, required this.name, required this.onTap})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      style: OutlinedButton.styleFrom(
        visualDensity: VisualDensity(vertical: -3),
        padding: EdgeInsets.symmetric(vertical: 0, horizontal: 6),
        side: BorderSide(color: redPrimaryColor),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
      ),
      onPressed: onTap,
      child: Text(
        name,
        style: TextStyle(
          fontFamily: 'Poppins',
          color: redPrimaryColor,
          fontSize: 12,
        ),
      ),
    );
  }
}
