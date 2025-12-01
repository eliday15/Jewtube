import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/core/repositories/api_video_repository.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/screens/home/local_widgets/subscribewidget.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/report_video_dialog.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
import 'package:jiffy/jiffy.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/enum/ad_type.dart';
import '../../../core/model/comment.dart';
import '../../../core/services/dynamic_link_service.dart';
import '../../../core/viewmodels/carousel_slider_view_model.dart';
import '../../../generated/l10n.dart';
import '../../../utils/aws_path.dart';
import '../../../utils/methods.dart';
import '../../home/local_widgets/home_swiper_ads_view.dart';
import '../../library/local_widgets/mydownload_item.dart';
import '../player/download_task.dart';
import '../player/player_controller.dart';

class VideoBottomView extends StatefulWidget {
  final Video video;
  final Channel channel;
  final VoidCallback onShareLink;
  final VoidCallback onVideoDownload;
  final VoidCallback onPausePlayer;
  final VoidCallback? onChannelTap;
  final VoidCallback? onAudioDownload;
  final bool isAdPlaying;
  final AdModel? ad;
  final Comment? comment;

  const VideoBottomView({
    required this.video,
    required this.channel,
    required this.onShareLink,
    required this.onVideoDownload,
    required this.onPausePlayer,
    this.onChannelTap,
    this.onAudioDownload,
    this.isAdPlaying = false,
    this.ad,
    this.comment,
    Key? key,
  }) : super(key: key);

  @override
  _VideoBottomViewState createState() => _VideoBottomViewState();
}

class _VideoBottomViewState extends State<VideoBottomView> {
  bool _hasOpenedModal = false;
  Map<String, dynamic>? _lastCommentData = {};
  late int _subscriberCount;

  // Like state
  bool _isLiked = false;
  int _likeCount = 0;
  bool _isLikeLoading = false;
  late ApiVideoRepository _videoRepository;

  @override
  void initState() {
    super.initState();

    // Initialize video repository from locator
    _videoRepository = locator<ApiVideoRepository>();

    _initializeVideoState();

    if (widget.comment != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!_hasOpenedModal) {
          setState(() {
            _hasOpenedModal = true;
          });
          showCommentsModal(
            context,
            Provider.of<ThemeProviderViewModel>(context, listen: false),
            widget.video.id!,
            comment: widget.comment,
          );
        }
      });
    }
  }

  @override
  void didUpdateWidget(VideoBottomView oldWidget) {
    super.didUpdateWidget(oldWidget);

    // Reset state when video changes
    if (oldWidget.video.id != widget.video.id) {
      _initializeVideoState();
      _fetchLikeStatus();
    }

    // Update subscriber count when channel changes
    if (oldWidget.channel.id != widget.channel.id) {
      _subscriberCount = widget.channel.subscriberlist.length > (widget.channel.fakeSubscribers ?? 0)
          ? widget.channel.subscriberlist.length
          : (widget.channel.fakeSubscribers ?? 0);
    }
  }

  void _initializeVideoState() {
    // Initialize subscriber count from channel data
    _subscriberCount = widget.channel.subscriberlist.length > (widget.channel.fakeSubscribers ?? 0)
        ? widget.channel.subscriberlist.length
        : (widget.channel.fakeSubscribers ?? 0);

    // Reset like state for new video
    _isLiked = false;
    _likeCount = widget.video.likeCount;
    _isLikeLoading = false;

    // Fetch current user's like status for this video
    _fetchLikeStatus();
  }

  Future<void> _fetchLikeStatus() async {
    if (widget.video.id == null) return;

    try {
      final likeStatus = await _videoRepository.getLikeStatus(widget.video.id!);
      if (mounted) {
        setState(() {
          _isLiked = likeStatus['is_liked'] ?? false;
          _likeCount = likeStatus['like_count'] ?? widget.video.likeCount;
        });
      }
    } catch (e) {
      // Silently fail - use default values
      debugPrint('Error fetching like status: $e');
    }
  }

  Future<void> _toggleLike() async {
    if (_isLikeLoading || widget.video.id == null) return;

    setState(() {
      _isLikeLoading = true;
    });

    try {
      final newIsLiked = await _videoRepository.toggleLike(widget.video.id!);

      setState(() {
        _isLiked = newIsLiked;
        _likeCount = newIsLiked ? _likeCount + 1 : _likeCount - 1;
        if (_likeCount < 0) _likeCount = 0;
      });
    } catch (e) {
      Methods.showToast(message: 'Failed to update like');
    } finally {
      setState(() {
        _isLikeLoading = false;
      });
    }
  }

  Future<String> _fetchUserName(String userId) async {
    // TODO: Implement via API
    // final user = await _userRepository.getUser(userId);
    // return user?.name ?? 'Anonymous';
    return 'Anonymous';
  }

  Future<String> _fetchProfileUrl(String userId) async {
    // TODO: Implement via API
    // final user = await _userRepository.getUser(userId);
    // return user?.profileurl ?? 'https://picsum.photos/50';
    return 'https://picsum.photos/50';
  }

  Future<Map<String, dynamic>> _fetchLastComment(String videoId) async {
    // TODO: Implement via API
    // final comments = await _commentRepository.getVideoComments(videoId);
    // final lastComment = comments.isNotEmpty ? comments.last : null;
    return {'comment': null, 'userName': '', 'profileUrl': '', 'totalComments': 0};
  }

  @override
  Widget build(BuildContext context) {
    final playerController = context.read<PlayerController>();
    ThemeProviderViewModel themeProvider = Provider.of<ThemeProviderViewModel>(context, listen: false);
    final buttonColor = themeProvider.isDarkMode ? Colors.transparent : Colors.transparent;
    final textColor = themeProvider.isDarkMode ? Colors.white : Colors.black;
    final borderColor = themeProvider.isDarkMode ? Colors.white : Colors.black;

    (widget.channel.subscriberlist.length > (widget.channel.fakeSubscribers ?? 0)
        ? widget.channel.subscriberlist.length
        : widget.channel.fakeSubscribers).toString();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 15.0),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Flexible(
                  child: Text(
                    widget.video.videoTitle,
                    style: TextStyle(
                      fontSize: 16.0,
                      fontWeight: FontWeight.bold,
                    ),
                )
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 15.0),
          child: Row(
            children: [
              if (!widget.isAdPlaying)
                Visibility(
                  visible: (widget.video.views != null && widget.video.views! >= 50),
                  child: Text(
                    '${widget.video.views} views',
                    style: TextStyle(fontSize: 12, color: themeProvider.isDarkMode ? Colors.white70 : Colors.grey),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              SizedBox(width: 8.0),
              Text(
                widget.video.uploadTime != null 
                    ? Jiffy.parse(widget.video.uploadTime.toString()).fromNow()
                    : 'Recently',
                style: TextStyle(
                    color: themeProvider.isDarkMode ? Colors.white70 : Colors.grey,
                    fontSize: 12.0
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: 10.0),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Row(
            children: [
              // Channel avatar and name - both tappable
              if (!widget.isAdPlaying)
                GestureDetector(
                  onTap: widget.onChannelTap,
                  child: Row(
                    children: [
                      Container(
                        width: 45,
                        height: 45,
                        child: FadeInNetworkImageView(
                          url: AWSPath.channelAvatarURL(
                            widget.video.channelID,
                            avatarUrl: widget.channel.profileurl.isNotEmpty
                                ? widget.channel.profileurl
                                : widget.video.channelImage,
                          ),
                          radius: 50.0,
                          onTap: widget.onChannelTap,
                        ),
                      ),
                      SizedBox(width: 15.0),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            widget.video.channelName,
                            style: TextStyle(fontSize: 14.0),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                          Text(
                            _subscriberCount.toString(),
                            style: TextStyle(
                                fontSize: 12.0,
                                color: themeProvider.isDarkMode ? Colors.white70 : Colors.grey
                            ),
                          )
                        ],
                      ),
                    ],
                  ),
                ),
              // Ad title (when ad is playing)
              if (widget.isAdPlaying)
                Expanded(
                  child: Text(
                    widget.ad!.title,
                    style: TextStyle(fontSize: 14.0),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                  if (widget.isAdPlaying)
                    Column(
                      children: [
                        ElevatedButton(
                          onPressed: () async {
                            if (widget.ad == null) return;

                            final carouselProvider = Provider.of<CarouselSliderViewModel>(context, listen: false);
                            carouselProvider.incrementAdClick(widget.ad!.id!);

                            if (widget.ad!.linkUrl.isNotEmpty) {
                              if (widget.ad!.adType == AdType.whatsapp) {
                                openWhatsApp(phone: widget.ad!.linkUrl);
                              } else if (widget.ad!.adType == AdType.instagram) {
                                launchInstagram(widget.ad!.linkUrl);
                              } else if (widget.ad!.adType == AdType.jewtube) {
                                // Handle JewTube deep link using app_links
                                final dynamicLinkService = DynamicLinkService();
                                final uri = Uri.parse(widget.ad!.linkUrl);
                                dynamicLinkService.handleDeepLink(context, uri);
                              } else {
                                final uri = Uri.parse(widget.ad!.linkUrl);
                                if (await canLaunchUrl(uri)) {
                                  await launchUrl(uri);
                                }
                              }
                            }
                          },
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            mainAxisAlignment: MainAxisAlignment.end,
                            children: [
                              Flexible(
                                child: Text(
                                  'More information',
                                  style: TextStyle(fontSize: 10, color: Colors.white),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              SizedBox(width: 5.0),
                              Icon(Icons.open_in_new, color: Colors.white),
                            ],
                          ),
                          style: ButtonStyle(
                            backgroundColor: MaterialStateProperty.all(Colors.blue),
                          ),
                        )
                      ],
                    ),
                  Spacer(),
              if (!widget.isAdPlaying)
                Column(
                  children: [
                    SubscribeWidget(
                      channelID: widget.video.channelID,
                      onSubscriberCountChanged: (newCount) {
                        setState(() {
                          _subscriberCount = newCount;
                        });
                      },
                    ),
                  ],
                ),
            ],
          ),
        ),
        SizedBox(height: 10.0),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              SizedBox(width: 12.0),
              _buildDownloadButtons(
                  context,
                  themeProvider,
                  video: playerController.video!,
                  onVideoDownload: widget.onVideoDownload,
                  onAudioDownload: widget.onAudioDownload,
                ),
                SizedBox(width: 12.0),
                // Like button
                OutlinedButton(
                  onPressed: _isLikeLoading ? null : _toggleLike,
                  child: Row(
                    children: [
                      if (_isLikeLoading)
                        SizedBox(
                          width: 12,
                          height: 12,
                          child: CircularProgressIndicator(strokeWidth: 2, color: textColor),
                        )
                      else
                        Icon(
                          _isLiked ? Icons.favorite : Icons.favorite_border,
                          size: 12,
                          color: _isLiked ? Colors.red : textColor,
                        ),
                      SizedBox(width: 5.0),
                      Text(
                        _likeCount > 0 ? '$_likeCount' : 'Like',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: _isLiked ? Colors.red : textColor,
                        ),
                      ),
                    ],
                  ),
                  style: OutlinedButton.styleFrom(
                    backgroundColor: buttonColor,
                    padding: EdgeInsets.fromLTRB(15, 10, 15, 10),
                    side: BorderSide(color: _isLiked ? Colors.red : borderColor.withOpacity(0.5)),
                  ),
                ),
                SizedBox(width: 12.0),
                OutlinedButton(
                  onPressed: widget.onShareLink,
                  child: Row(
                    children: [
                      Icon(Icons.share, size:12, color: textColor,),
                      SizedBox(width: 5.0),
                      Text('Share', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor),),
                    ],
                  ),
                  style: OutlinedButton.styleFrom(
                    backgroundColor: buttonColor,
                    padding: EdgeInsets.fromLTRB(15, 10, 15, 10),
                  ),
                ),
                SizedBox(width: 12.0),
                OutlinedButton(
                  onPressed: () => showDialog(
                    context: context,
                    builder: (_) => ReportVideoDialogBox(widget.video),
                  ),
                  child: Row(
                    children: [
                      Icon(Icons.flag_outlined, size: 12, color: textColor,),
                      SizedBox(width: 5.0),
                      Text('Report Video', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor),),
                    ],
                  ),
                  style: OutlinedButton.styleFrom(
                    backgroundColor: buttonColor,
                    padding: EdgeInsets.fromLTRB(15, 10, 15, 10),
                  ),
                ),
                SizedBox(width: 12.0),
              ],
            ),
        ),
        FutureBuilder<Map<String, dynamic>>(
          future: _fetchLastComment(widget.video.id!),
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              if(_lastCommentData == null) {
                return Container();
              }
              else if (_lastCommentData!.isEmpty) {
                return _buildNoCommentsSection(themeProvider);
              }
              return _buildCommentsSection(_lastCommentData!, themeProvider);
            } else if (snapshot.hasError) {
              return Text('Error loading last comment');
            } else if (!snapshot.hasData || snapshot.data!['comment'] == null) {
              return _buildNoCommentsSection(themeProvider);
            } else {
              _lastCommentData = snapshot.data;
              return _buildCommentsSection(snapshot.data!, themeProvider);
            }
          },
        ),
        _buildProgressBar(playerController),
      ],
    );
  }

  Widget _buildCommentsSection(Map<String, dynamic> data, ThemeProviderViewModel themeProvider) {
    final lastComment = data['comment'] as Comment;
    final userName = data['userName'] as String;
    final profileUrl = data['profileUrl'] as String;

    return Padding(
      padding: const EdgeInsets.all(15.0),
      child: GestureDetector(
        onTap: () => showCommentsModal(context, themeProvider, widget.video.id!),
        child: Container(
          decoration: BoxDecoration(
            color: themeProvider.isDarkMode ? Colors.grey.shade800 : Colors.grey.shade200,
            borderRadius: BorderRadius.circular(10.0),
          ),
          child: Padding(
            padding: const EdgeInsets.all(12.0),
            child: Column(
              children: [
                Row(
                  children: [
                    Text(
                      S.of(context).comments,
                      style: TextStyle(
                        color: themeProvider.isDarkMode ? Colors.white : Colors.black87,
                        fontSize: 16,
                      ),
                    ),
                    SizedBox(width: 10.0),
                    Text(
                      formatNumber(data['totalComments']),
                      style: TextStyle(
                        color: themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                        fontSize: 12,
                      ),
                    )
                  ],
                ),
                SizedBox(height: 8.0),
                Row(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(15.0),
                      child: Image.network(
                        profileUrl,
                        height: 30,
                        width: 30,
                      ),
                    ),
                    SizedBox(width: 10.0),
                    Text(
                      userName,
                      style: TextStyle(
                        color: themeProvider.isDarkMode ? Colors.white : Colors.black87,
                        fontWeight: FontWeight.bold,
                        fontSize: 12,
                      ),
                    ),
                    SizedBox(width: 10.0),
                    Text(
                      lastComment.comment,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: themeProvider.isDarkMode ? Colors.white : Colors.black87,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildNoCommentsSection(ThemeProviderViewModel themeProvider) {
    final commentCount = widget.video.commentCount ?? 0;
    final hasComments = commentCount > 0;

    return Padding(
      padding: const EdgeInsets.all(15.0),
      child: GestureDetector(
        onTap: () => showCommentsModal(context, themeProvider, widget.video.id!),
        child: Container(
          decoration: BoxDecoration(
            color: themeProvider.isDarkMode ? Colors.grey.shade800 : Colors.grey.shade200,
            borderRadius: BorderRadius.circular(10.0),
          ),
          child: Padding(
            padding: const EdgeInsets.all(12.0),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      Icons.comment_outlined,
                      size: 16,
                      color: themeProvider.isDarkMode ? Colors.white70 : Colors.black54,
                    ),
                    SizedBox(width: 8),
                    Text(
                      hasComments
                          ? '$commentCount ${commentCount == 1 ? 'comment' : 'comments'}'
                          : S.of(context).no_comments_yet,
                      style: TextStyle(
                        color: themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

Widget _buildDownloadButtons(BuildContext context, ThemeProviderViewModel themeProvider,
    {required Video video, required void Function()? onVideoDownload, void Function()? onAudioDownload}) {
  final buttonColor = themeProvider.isDarkMode ? Colors.transparent : Colors.transparent;
  final textColor = themeProvider.isDarkMode ? Colors.white : Colors.black;
  final borderColor = themeProvider.isDarkMode ? Colors.white : Colors.black;

  final playerController = context.watch<PlayerController>();

  final videoId = video.id! + "_video";
  final isVideoDownloaded = playerController.isDownloaded(videoId);
  final videoDownloadTask = playerController.getDownload(videoId);

  final audioId = video.id! + "_audio";
  final isAudioDownloaded = playerController.isDownloaded(audioId);
  final audioDownloadTask = playerController.getDownload(audioId);

  final activeDownloadTask = playerController.activeDownloadTask;
  final activeDownloadTaskStatus = activeDownloadTask?.status;
  final activeDownloadTaskType = activeDownloadTask?.type;

  final somethingNotDownloaded = !isVideoDownloaded || !isAudioDownloaded;
  final somethingRunning = activeDownloadTaskStatus == DownloadTaskStatus.enqueued || activeDownloadTaskStatus == DownloadTaskStatus.running || activeDownloadTaskStatus == DownloadTaskStatus.paused;
  final allDownloaded = isVideoDownloaded && isAudioDownloaded;
  if ((somethingNotDownloaded && !somethingRunning) || allDownloaded) {
    return PopupMenuButton<String>(
      onSelected: (value) {
        if (value == 'Video') {
          onVideoDownload?.call();
        } else if (value == 'Audio') {
          onAudioDownload?.call();
        }
      },
      itemBuilder: (context) => [
        PopupMenuItem(
          value: 'Video',
          child: Row(
            children: [
              if (isVideoDownloaded)
                Icon(Icons.delete, color: Colors.red, size: 15)
              else
                Icon(Icons.file_download, color: textColor, size: 15),
              SizedBox(width: 8),
              if (isVideoDownloaded)
                Text('Delete Video', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor))
              else
                Text('Download Video', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor)),
            ],
          ),
        ),
        PopupMenuItem(
          value: 'Audio',
          child: Row(
            children: [
              if (isAudioDownloaded)
                Icon(Icons.delete, color: Colors.red, size: 15)
              else
                Icon(Icons.file_download, color: textColor, size: 15),
              SizedBox(width: 8),
              if (isAudioDownloaded)
                Text('Delete Audio', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor))
              else
                Text('Download Audio', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: textColor)),
            ],
          ),
        ),
      ],
      icon: Icon(Icons.download, color: textColor),
      color: themeProvider.isDarkMode ? Colors.grey.shade800 : Colors.white,
    );
  }
  else if (activeDownloadTaskStatus == DownloadTaskStatus.enqueued) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.orange.shade400, Colors.orange.shade600],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.orange.withOpacity(0.3),
            blurRadius: 8,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: activeDownloadTaskType == DownloadType.video ? onVideoDownload : onAudioDownload,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.hourglass_empty, color: Colors.white, size: 20),
                SizedBox(width: 8),
                Text(
                  'Queued',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
  else if (activeDownloadTaskStatus == DownloadTaskStatus.running) {
    // Check if converting or downloading
    final isConverting = activeDownloadTask?.conversionPhase == ConversionPhase.converting;
    final progress = activeDownloadTask?.progress ?? 0;
    final gradientColors = isConverting
        ? [Colors.orange.shade400, Colors.orange.shade600]
        : [Colors.red.shade400, Colors.red.shade600];
    final icon = isConverting ? Icons.sync : Icons.pause;
    final label = isConverting ? 'Converting' : 'Pause';

    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: gradientColors,
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: (isConverting ? Colors.orange : Colors.red).withOpacity(0.3),
            blurRadius: 8,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: activeDownloadTaskType == DownloadType.video ? onVideoDownload : onAudioDownload,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(icon, color: Colors.white, size: 20),
                SizedBox(width: 8),
                Text(
                  '$label ${progress.toInt()}%',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  } else if (activeDownloadTaskStatus == DownloadTaskStatus.paused) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.green.shade400, Colors.green.shade600],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.green.withOpacity(0.3),
            blurRadius: 8,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: activeDownloadTaskType == DownloadType.video ? onVideoDownload : onAudioDownload,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.play_arrow, color: Colors.white, size: 20),
                SizedBox(width: 8),
                Text(
                  'Resume',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  } else if (activeDownloadTaskStatus == DownloadTaskStatus.canceled) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.grey.shade400, Colors.grey.shade600],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.grey.withOpacity(0.3),
            blurRadius: 8,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: activeDownloadTaskType == DownloadType.video ? onVideoDownload : onAudioDownload,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.refresh, color: Colors.white, size: 20),
                SizedBox(width: 8),
                Text(
                  'Retry',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  } else if (activeDownloadTaskStatus == DownloadTaskStatus.failed) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.red.shade400, Colors.red.shade600],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.red.withOpacity(0.3),
            blurRadius: 8,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: activeDownloadTaskType == DownloadType.video ? onVideoDownload : onAudioDownload,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.error_outline, color: Colors.white, size: 20),
                SizedBox(width: 8),
                Text(
                  'Failed - Retry',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  } else {
    return SizedBox.shrink();
  }
}

Widget _buildProgressBar(PlayerController playerController) {
  final video = playerController.video!;

  final videoId = video.id! + "_video";
  final videoTask = playerController.getDownload(videoId);

  final audioId = video.id! + "_audio";
  final audioTask = playerController.getDownload(audioId);

  final activeDownloadTask= playerController.activeDownloadTask;
  final activeDownloadTaskStatus = activeDownloadTask?.status;

  if (activeDownloadTaskStatus == DownloadTaskStatus.running || activeDownloadTaskStatus == DownloadTaskStatus.paused) {
    final value = activeDownloadTask?.progress ?? 0;
    final isConverting = activeDownloadTask?.conversionPhase == ConversionPhase.converting;
    final gradientColors = isConverting
        ? [Colors.orange.shade400, Colors.orange.shade600]
        : [Colors.red.shade400, Colors.red.shade600];
    final downloadType = activeDownloadTask?.type == DownloadType.video ? 'Video' : 'Audio';

    return Container(
      margin: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Progress text
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                isConverting ? 'Converting $downloadType...' : 'Downloading $downloadType...',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: Colors.grey.shade700,
                ),
              ),
              Text(
                '${value.toInt()}%',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: isConverting ? Colors.orange.shade700 : Colors.red.shade700,
                ),
              ),
            ],
          ),
          SizedBox(height: 8),
          // Custom progress bar with gradient
          Container(
            height: 8,
            decoration: BoxDecoration(
              color: Colors.grey.shade200,
              borderRadius: BorderRadius.circular(4),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: Stack(
                children: [
                  // Progress fill with gradient
                  FractionallySizedBox(
                    widthFactor: value / 100,
                    child: Container(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: gradientColors,
                          begin: Alignment.centerLeft,
                          end: Alignment.centerRight,
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: (isConverting ? Colors.orange : Colors.red).withOpacity(0.4),
                            blurRadius: 4,
                            offset: Offset(0, 2),
                          ),
                        ],
                      ),
                    ),
                  ),
                  // Shimmer effect for active progress
                  if (activeDownloadTaskStatus == DownloadTaskStatus.running)
                    FractionallySizedBox(
                      widthFactor: value / 100,
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [
                              Colors.white.withOpacity(0.0),
                              Colors.white.withOpacity(0.3),
                              Colors.white.withOpacity(0.0),
                            ],
                            stops: [0.0, 0.5, 1.0],
                            begin: Alignment.centerLeft,
                            end: Alignment.centerRight,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  return Container();
}