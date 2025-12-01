import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/widgets/dropdownbutton.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';
import '../../core/viewmodels/homeviewmodel.dart';

class RecentWatchHistoryScreen extends StatefulWidget {
  RecentWatchHistoryScreen();

  @override
  State<RecentWatchHistoryScreen> createState() =>
      _RecentWatchHistoryScreenState();
}

class _RecentWatchHistoryScreenState extends State<RecentWatchHistoryScreen> {
  final IVideoRepository _videoRepository = locator<IVideoRepository>();

  List<Video> _watchHistory = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 20;

  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _loadWatchHistory();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent * 0.9) {
      if (!_isLoading && _hasMore) {
        _loadMoreHistory();
      }
    }
  }

  Future<void> _loadWatchHistory() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final response = await _videoRepository.getWatchHistory(
        page: 1,
        perPage: _perPage,
      );

      setState(() {
        _watchHistory = response.items;
        _hasMore = response.hasMore;
        _isLoading = false;
      });
    } catch (e) {
      print('Failed to load watch history: $e');
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadMoreHistory() async {
    if (_isLoading || !_hasMore) return;

    setState(() => _isLoading = true);

    try {
      final response = await _videoRepository.getWatchHistory(
        page: _currentPage + 1,
        perPage: _perPage,
      );

      setState(() {
        _watchHistory.addAll(response.items);
        _currentPage++;
        _hasMore = response.hasMore;
        _isLoading = false;
      });
    } catch (e) {
      print('Failed to load more history: $e');
      setState(() => _isLoading = false);
    }
  }

  Future<void> _removeFromHistory(Video video) async {
    try {
      final success = await _videoRepository.removeFromWatchHistory(video.id!);
      if (success) {
        setState(() {
          _watchHistory.removeWhere((v) => v.id == video.id);
        });
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Failed to remove from history')),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Failed to remove from history')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final videoPlayModel = Provider.of<VideoPlayViewModel>(context, listen: false);

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: kAppBarElevation,
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              // color: Theme.of(context).buttonColor,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Recent Watch History',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
      ),
      body: Container(
        padding: const EdgeInsets.symmetric(vertical: 10.0, horizontal: 20.0),
        child: _isLoading && _watchHistory.isEmpty
            ? const Center(child: spinkitcircle)
            : _watchHistory.isEmpty
                ? Center(
                    child: Text(
                      'No watch history',
                      style: TextStyle(color: Colors.grey),
                    ),
                  )
                : RefreshIndicator(
                    onRefresh: _loadWatchHistory,
                    child: ListView.builder(
                      controller: _scrollController,
                      itemCount: _watchHistory.length + (_hasMore ? 1 : 0),
                      itemBuilder: (context, index) {
                        if (index == _watchHistory.length) {
                          // Loading more indicator
                          return _hasMore && !_isLoading
                              ? const Center(
                                  child: Padding(
                                    padding: EdgeInsets.all(16),
                                    child: spinkitcircle,
                                  ),
                                )
                              : const SizedBox.shrink();
                        }

                        final singleVideo = _watchHistory[index];
                        final channel = videoPlayModel.getChannelFromCache(singleVideo.channelID);

                        if (channel != null) {
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 16.0),
                            child: RecentWatchListTile(
                              video: singleVideo,
                              channel: channel,
                              removeFromWatchHistory: _removeFromHistory,
                            ),
                          );
                        }

                        // Use FutureBuilder to fetch channel asynchronously
                        return FutureBuilder(
                          future: videoPlayModel.getChannelWithCache(singleVideo.channelID),
                          builder: (context, AsyncSnapshot<Channel> snapshot) {
                            if (snapshot.connectionState == ConnectionState.waiting) {
                              return const Center(child: spinkitcircle);
                            }
                            if (snapshot.hasError) {
                              return const Center(child: Text('Error fetching channel'));
                            }
                            if (!snapshot.hasData || snapshot.data == null) {
                              return const Center(child: Text('Channel data not found'));
                            }

                            final channel = snapshot.data!;
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 16.0),
                              child: RecentWatchListTile(
                                video: singleVideo,
                                channel: channel,
                                removeFromWatchHistory: _removeFromHistory,
                              ),
                            );
                          },
                        );
                      },
                    ),
                  ),
      ),
    );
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

    var width = MediaQuery.of(context).size.width;
    return GestureDetector(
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
                  width: width,
                  height: 150.0,
                  placeholder: (context, url) => Container(
                    color: MyColors.lightGreyColor,
                  ),
                  errorWidget: (context, url, error) {
                    // Show generic image error icon for all errors (including 403)
                    if (error is Exception) {
                      if (error.toString().contains('403')) {
                        statusCode = 403;
                        return Container(
                          color: MyColors.lightGreyColor,
                          child: Center(child: Icon(Icons.image_not_supported, color: Colors.grey[600], size: 50)),
                        );
                      }
                    }
                    // For other errors, show broken image icon
                    return Container(
                      color: MyColors.lightGreyColor,
                      child: Center(child: Icon(Icons.broken_image, color: Colors.grey[600], size: 50)),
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
                    style:
                        TextStyle(fontWeight: FontWeight.bold, fontSize: 13.0),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                DropDownButton(
                    onChanged: (value) => removeFromWatchHistory(video)),
              ],
            ),
            Row(
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 20.0),
                  child: Text(
                    video.channelName,
                    style: TextStyle(color: MyColors.greyColor),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Spacer(),
                Padding(
                  padding: const EdgeInsets.only(right: 20.0),
                  child: Text(
                    "Views: ${video.views}",
                    style: TextStyle(color: MyColors.greyColor),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            )
          ],
        ),
      ),
    );
  }
}
