import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/screens/explore/local_widgets/single_category_videoList_tile.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';
import '../../generated/l10n.dart';

class SingleCategoryVideosScreen extends StatefulWidget {
  final String? categoryName;
  final String? videosType;
  final bool isCategorySelected;

  SingleCategoryVideosScreen({
    required this.isCategorySelected,
    this.categoryName,
    this.videosType,
  });

  @override
  State<SingleCategoryVideosScreen> createState() =>
      _SingleCategoryVideosScreenState();
}

class _SingleCategoryVideosScreenState
    extends State<SingleCategoryVideosScreen> {
  final IVideoRepository _videoRepository = locator<IVideoRepository>();

  List<Video> _videos = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 50;

  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _loadVideos();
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
        _loadMoreVideos();
      }
    }
  }

  Future<void> _loadVideos() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final response = await _fetchVideosBasedOnType(1);

      setState(() {
        _videos = response.items;
        _hasMore = response.hasMore;
        _isLoading = false;
      });
    } catch (e) {
      print('Failed to load videos: $e');
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadMoreVideos() async {
    if (_isLoading || !_hasMore) return;

    setState(() => _isLoading = true);

    try {
      final response = await _fetchVideosBasedOnType(_currentPage + 1);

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

  Future<PaginatedApiResponse<Video>> _fetchVideosBasedOnType(int page) async {
    if (widget.isCategorySelected && widget.categoryName != null) {
      // Category-specific videos
      return await _videoRepository.getVideosByCategory(
        widget.categoryName!,
        page: page,
        perPage: _perPage,
      );
    } else {
      // Popular or Recent videos (use trending for popular)
      if (widget.videosType == 'popular') {
        return await _videoRepository.getTrendingVideos(
          page: page,
          perPage: _perPage,
        );
      } else {
        // Recent videos
        return await _videoRepository.getHomeVideos(
          page: page,
          perPage: _perPage,
          random: false, // Don't randomize for recent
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
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          widget.isCategorySelected
              ? widget.categoryName!
              : (widget.videosType == 'popular')
              ? 'Popular'
              : 'Recent',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
        elevation: kAppBarElevation,
      ),
      body: Container(
        padding: const EdgeInsets.symmetric(vertical: 10.0, horizontal: 20.0),
        child: _isLoading && _videos.isEmpty
            ? const Center(child: spinkitcircle)
            : _videos.isEmpty
                ? Center(child: Text(S.of(context).no_video_found))
                : RefreshIndicator(
                    onRefresh: _loadVideos,
                    child: ListView.builder(
                      controller: _scrollController,
                      itemCount: _videos.length + (_hasMore ? 1 : 0),
                      itemBuilder: (context, index) {
                        if (index == _videos.length) {
                          // Loading more indicator
                          return _hasMore && !_isLoading
                              ? const Center(
                                  child: Padding(
                                    padding: EdgeInsets.all(16),
                                    child: spinkitcircle,
                                  ),
                                )
                              : const SizedBox(height: 100);
                        }

                        final singleVideo = _videos[index];

                        // Skip corrupted/invalid videos
                        if (!singleVideo.isValid) {
                          return const SizedBox.shrink();
                        }

                        final channel = videoPlayModel.getChannelFromCache(singleVideo.channelID);

                        if (channel != null) {
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 16.0),
                            child: SingleCategoryVideoListTile(
                              video: singleVideo,
                              channel: channel,
                            ),
                          );
                        }

                        // Using FutureBuilder for the asynchronous fetching of channel data
                        return FutureBuilder(
                          future: videoPlayModel.getChannelWithCache(singleVideo.channelID),
                          builder: (context, AsyncSnapshot<Channel> snapshot) {
                            if (snapshot.connectionState == ConnectionState.waiting) {
                              return const SizedBox.shrink();
                            }
                            if (snapshot.hasError) {
                              print('Error loading channel: ${snapshot.error}');
                              return const SizedBox.shrink();
                            }
                            if (!snapshot.hasData) {
                              return const SizedBox.shrink();
                            }

                            final channel = snapshot.data!;
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 16.0),
                              child: SingleCategoryVideoListTile(
                                video: singleVideo,
                                channel: channel,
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
