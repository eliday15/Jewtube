import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/videoItemWidget.dart';
import 'package:provider/provider.dart';

class SubscriptionScreen extends StatefulWidget {
  const SubscriptionScreen({Key? key}) : super(key: key);

  @override
  State<SubscriptionScreen> createState() => _SubscriptionScreenState();
}

class _SubscriptionScreenState extends State<SubscriptionScreen> {
  late SubscriptionViewModel subscriptionViewModel;
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    Future.delayed(Duration.zero, () => _loadData());
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      if (subscriptionViewModel.state == ViewState.Idle) {
        // Load more based on current view
        if (subscriptionViewModel.selectedChannelId == null) {
          // "All" mode - load more feed videos
          if (subscriptionViewModel.hasMoreFeedVideos) {
            subscriptionViewModel.loadSubscriptionFeed();
          }
        } else {
          // Channel mode - load more channel videos
          if (subscriptionViewModel.hasMoreChannelVideos) {
            subscriptionViewModel.loadChannelVideos(
              subscriptionViewModel.selectedChannelId!,
            );
          }
        }
      }
    }
  }

  Future<void> _loadData() async {
    if (AppData.isSignedIn) {
      // Load both channels and feed in parallel
      await Future.wait([
        subscriptionViewModel.loadSubscribedChannelsList(
          context,
          clearCachedData: true,
        ),
        subscriptionViewModel.loadSubscriptionFeed(clearCachedData: true),
      ]);
    }
  }

  /// Get the channel object for a video
  Channel? _getChannelForVideo(List<Channel> channels, Video video) {
    try {
      return channels.firstWhere((c) => c.id == video.channelID);
    } catch (_) {
      return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<SubscriptionViewModel>(
      builder: (_, model, __) {
        subscriptionViewModel = model;

        // Show loading on first load
        if (model.subscribedChannelsList.isEmpty &&
            model.state == ViewState.Busy) {
          return const Center(child: CircularProgressIndicator());
        }

        return RefreshIndicator(
          onRefresh: () async {
            model.clearSelectedChannel(); // Reset filter on refresh
            await Future.wait([
              model.loadSubscribedChannelsList(context, clearCachedData: true),
              model.loadSubscriptionFeed(clearCachedData: true),
            ]);
          },
          child: model.subscribedChannelsList.isEmpty
              ? _buildEmptyState()
              : _buildContent(model),
        );
      },
    );
  }

  Widget _buildEmptyState() {
    return LayoutBuilder(
      builder: (context, constraints) {
        return SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: constraints.maxHeight),
            child: const Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.subscriptions_outlined, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'No Subscribed Channels',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w500),
                  ),
                  SizedBox(height: 8),
                  Text(
                    'Subscribe to channels to see their videos here',
                    style: TextStyle(fontSize: 14, color: Colors.grey),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildContent(SubscriptionViewModel model) {
    final channels = model.subscribedChannelsList;
    final selectedChannelId = model.selectedChannelId;

    // Get videos based on filter
    // When "All" is selected, use the subscription feed from API
    // When a channel is selected, use the dedicated channel videos
    final List<Video> videos = selectedChannelId == null
        ? model.subscriptionFeedVideos
        : model.selectedChannelVideos;

    // Determine if there are more videos to load
    final hasMore = selectedChannelId == null
        ? model.hasMoreFeedVideos
        : model.hasMoreChannelVideos;

    return CustomScrollView(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      slivers: [
        // Channel chips (sticky header)
        SliverToBoxAdapter(
          child: _buildChannelChips(channels, model),
        ),

        // Loading indicator when fetching channel videos
        if (selectedChannelId != null && videos.isEmpty && model.state == ViewState.Busy)
          const SliverFillRemaining(
            child: Center(child: CircularProgressIndicator()),
          )
        // Empty state
        else if (videos.isEmpty)
          SliverFillRemaining(
            child: Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.video_library_outlined, size: 48, color: Colors.grey),
                  const SizedBox(height: 12),
                  Text(
                    'No videos yet',
                    style: TextStyle(color: Colors.grey[600]),
                  ),
                ],
              ),
            ),
          )
        else
          SliverList(
            delegate: SliverChildBuilderDelegate(
              (context, index) {
                if (index >= videos.length) {
                  // Loading indicator at the bottom
                  return hasMore
                      ? const Padding(
                          padding: EdgeInsets.all(16),
                          child: Center(child: CircularProgressIndicator()),
                        )
                      : const SizedBox.shrink();
                }

                final video = videos[index];
                final channel = _getChannelForVideo(channels, video);

                return _buildVideoItem(video, channel);
              },
              childCount: videos.length + (hasMore ? 1 : 0),
            ),
          ),
      ],
    );
  }

  Widget _buildChannelChips(List<Channel> channels, SubscriptionViewModel model) {
    return Container(
      height: 56,
      margin: const EdgeInsets.only(top: 8),
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 12),
        itemCount: channels.length + 1, // +1 for "All" chip
        itemBuilder: (context, index) {
          if (index == 0) {
            // "All" chip
            return _buildChip(
              label: 'All',
              isSelected: model.selectedChannelId == null,
              onTap: () {
                model.clearSelectedChannel();
              },
            );
          }

          final channel = channels[index - 1];
          final isSelected = model.selectedChannelId == channel.id;

          return _buildChannelChip(channel, isSelected, model);
        },
      ),
    );
  }

  Widget _buildChip({
    required String label,
    required bool isSelected,
    required VoidCallback onTap,
    Widget? avatar,
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: FilterChip(
        label: Text(
          label,
          style: TextStyle(
            color: isSelected ? Colors.white : null,
            fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
          ),
        ),
        avatar: avatar,
        selected: isSelected,
        onSelected: (_) => onTap(),
        selectedColor: Colors.black87,
        backgroundColor: Colors.grey[200],
        checkmarkColor: Colors.white,
        showCheckmark: false,
        padding: const EdgeInsets.symmetric(horizontal: 4),
      ),
    );
  }

  Widget _buildChannelChip(Channel channel, bool isSelected, SubscriptionViewModel model) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: GestureDetector(
        onTap: () {
          if (isSelected) {
            // Deselect - go back to "All" feed
            model.clearSelectedChannel();
          } else {
            // Select this channel - load its videos
            model.loadChannelVideos(channel.id, clearCachedData: true);
          }
        },
        child: Container(
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            border: isSelected
                ? Border.all(color: Colors.black87, width: 2)
                : null,
          ),
          child: CircleAvatar(
            radius: 20,
            backgroundImage: CachedNetworkImageProvider(
              AWSPath.channelAvatarURL(channel.id, avatarUrl: channel.profileurl),
            ),
            backgroundColor: Colors.grey[300],
          ),
        ),
      ),
    );
  }

  Widget _buildVideoItem(Video video, Channel? channel) {
    // Create a channel object from video's embedded data if not found in list
    final videoChannel = channel ?? Channel(
      id: video.channelID,
      channelName: video.channelName,
      profileurl: video.channelImage ?? '',
    );

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: VideoItemView(
        video: video,
        onPlay: () {
          Provider.of<VideoPlayViewModel>(context, listen: false)
              .playVideoFromAnyScreen(context, video: video, channel: videoChannel);
        },
        onChannelAvatarClick: (_) => moveToChannelPage(context, channel: videoChannel),
        onDeletePressed: (_) {},
        isSubscriptionBtnVisible: false,
      ),
    );
  }
}
