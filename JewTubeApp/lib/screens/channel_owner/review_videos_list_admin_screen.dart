import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/api_video_repository.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/recommended_video_thumbnail.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';
import '../../core/viewmodels/videoplayer/videoplaymodel.dart';

class ReviewVideosAdminScreen extends StatefulWidget {
  @override
  State<ReviewVideosAdminScreen> createState() =>
      _ReviewVideosAdminScreenState();
}

class _ReviewVideosAdminScreenState extends State<ReviewVideosAdminScreen> {
  final ApiVideoRepository _videoRepository = locator<ApiVideoRepository>();

  List<Video> _videos = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 20;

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
        _scrollController.position.maxScrollExtent - 200) {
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
      final result = await _videoRepository.getPendingVideos(
        status: 'pending',
        page: 1,
        perPage: _perPage,
      );

      final videos = result['videos'] as List<Video>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      setState(() {
        _videos = videos;
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load videos: $e');
      }
    }
  }

  Future<void> _loadMoreVideos() async {
    if (_isLoading || !_hasMore) return;

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await _videoRepository.getPendingVideos(
        status: 'pending',
        page: _currentPage + 1,
        perPage: _perPage,
      );

      final videos = result['videos'] as List<Video>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      setState(() {
        _videos.addAll(videos);
        _currentPage = pagination['current_page'];
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load more videos: $e');
      }
    }
  }

  Future<void> _approveVideo(Video video) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _videoRepository.approveVideo(video.id!);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove video from list
        setState(() {
          _videos.removeWhere((v) => v.id == video.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Video approved successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to approve video: $e');
      }
    }
  }

  Future<void> _rejectVideo(Video video) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _videoRepository.rejectVideo(video.id!);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove video from list
        setState(() {
          _videos.removeWhere((v) => v.id == video.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Video rejected successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to reject video: $e');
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
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Videos',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
      ),
      body: RefreshIndicator(
        onRefresh: _loadVideos,
        child: _videos.isEmpty && !_isLoading
            ? Center(
                child: Text(
                  'No pending videos',
                  style: TextStyle(
                    fontSize: 16,
                    color: Theme.of(context).textTheme.bodyLarge?.color,
                  ),
                ),
              )
            : ListView.builder(
                controller: _scrollController,
                padding: const EdgeInsets.only(top: 16.0),
                itemCount: _videos.length + (_hasMore ? 1 : 0),
                itemBuilder: (context, index) {
                  // Show loading indicator at bottom
                  if (index == _videos.length) {
                    return const Center(
                      child: Padding(
                        padding: EdgeInsets.all(16.0),
                        child: CircularProgressIndicator(),
                      ),
                    );
                  }

                  final video = _videos[index];

                  // Fetch channel from cache/API using channelID
                  return FutureBuilder(
                    future: videoPlayModel.getChannelWithCache(video.channelID),
                    builder: (context, AsyncSnapshot<Channel> snapshot) {
                      if (snapshot.connectionState == ConnectionState.waiting) {
                        return Container(
                          height: 90,
                          margin: EdgeInsets.only(left: 24, bottom: 16),
                          child: Center(child: CircularProgressIndicator()),
                        );
                      }
                      if (snapshot.hasError || !snapshot.hasData || snapshot.data == null) {
                        return Container(
                          height: 90,
                          margin: EdgeInsets.only(left: 24, bottom: 16),
                          child: Center(child: Text('Error loading channel')),
                        );
                      }

                      final channel = snapshot.data!;
                      return VideoItemWidget3Admin(
                        video: video,
                        channel: channel,
                        onApprove: () => _approveVideo(video),
                        onReject: () => _rejectVideo(video),
                      );
                    },
                  );
                },
              ),
      ),
    );
  }
}

/// Custom widget for admin video review with approve/reject actions
class VideoItemWidget3Admin extends StatelessWidget {
  final Video video;
  final Channel channel;
  final VoidCallback onApprove;
  final VoidCallback onReject;

  const VideoItemWidget3Admin({
    required this.video,
    required this.channel,
    required this.onApprove,
    required this.onReject,
  });

  @override
  Widget build(BuildContext context) {
    final videoModelService = Provider.of<VideoPlayViewModel>(context, listen: false);

    return GestureDetector(
      onTap: () {
        videoModelService.playVideoFromAnyScreen(
          context,
          video: video,
          channel: channel,
        );
      },
      child: Container(
        margin: EdgeInsets.only(left: 24, bottom: 16),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.start,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Use the existing VideoItemWidget3 but with custom actions
            Expanded(
              child: VideoItemWidget3(
                video: video,
                channel: channel,
                showIconMore: false, // Hide default more button
                approving: true,
              ),
            ),
            // Custom approve/reject buttons
            Column(
              children: [
                IconButton(
                  onPressed: () {
                    showModalBottomSheet(
                      context: context,
                      builder: (c) => ReviewVideoActionSheet(
                        onApprove: () {
                          Navigator.pop(c);
                          onApprove();
                        },
                        onReject: () {
                          Navigator.pop(c);
                          onReject();
                        },
                      ),
                    );
                  },
                  icon: Icon(Icons.more_vert),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// Bottom sheet for approve/reject actions
class ReviewVideoActionSheet extends StatelessWidget {
  final VoidCallback onApprove;
  final VoidCallback onReject;

  const ReviewVideoActionSheet({
    required this.onApprove,
    required this.onReject,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Theme.of(context).scaffoldBackgroundColor,
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Text(
              'Review Video',
              style: TextStyle(
                fontWeight: FontWeight.w600,
                fontSize: 20.0,
              ),
            ),
          ),
          Divider(),
          ListTile(
            leading: Icon(Icons.check_circle, color: Colors.green),
            title: Text('Approve'),
            onTap: onApprove,
          ),
          Divider(),
          ListTile(
            leading: Icon(Icons.cancel, color: Colors.red),
            title: Text('Reject'),
            onTap: onReject,
          ),
          SizedBox(height: 16),
        ],
      ),
    );
  }
}
