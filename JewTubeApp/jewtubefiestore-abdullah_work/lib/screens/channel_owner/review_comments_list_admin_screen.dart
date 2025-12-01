import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/repositories/api_comment_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/CustomAlertDialog.dart';
import 'package:jewtubefirestore/widgets/status_container_widget.dart';
import 'package:provider/provider.dart';

import '../../core/model/comment.dart';
import '../../generated/l10n.dart';
import 'local_widgets/comment_list_tile.dart';

class ReviewCommentsListAdminScreen extends StatefulWidget {
  @override
  State<ReviewCommentsListAdminScreen> createState() =>
      _ReviewCommentsListAdminScreenState();
}

class _ReviewCommentsListAdminScreenState
    extends State<ReviewCommentsListAdminScreen> {
  final ApiCommentRepository _commentRepository = locator<ApiCommentRepository>();

  List<CommentWithData> _comments = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 20;

  ReviewStatus _selectedStatus = ReviewStatus.underreview;

  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _loadComments();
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
        _loadMoreComments();
      }
    }
  }

  /// Convert ReviewStatus enum to API status string
  String _statusToApiString(ReviewStatus status) {
    switch (status) {
      case ReviewStatus.underreview:
        return 'underreview';
      case ReviewStatus.approved:
        return 'approved';
      case ReviewStatus.rejected:
        return 'rejected';
    }
  }

  Future<void> _loadComments() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final result = await _commentRepository.getPendingComments(
        status: _statusToApiString(_selectedStatus),
        page: 1,
        perPage: _perPage,
      );

      final comments = result['comments'] as List<Comment>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      // Extract user and video data from comments
      final commentsWithData = comments.map((comment) {
        return CommentWithData(
          comment: comment,
          // Data is now included in the Comment object from API
          userName: 'User ${comment.userId}', // We'll get this from the nested data
          profileUrl: 'https://picsum.photos/50',
          videoTitle: 'Video ${comment.videoId}',
          videoThumbnail: 'https://picsum.photos/50',
          channelId: '',
        );
      }).toList();

      setState(() {
        _comments = commentsWithData;
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load comments: $e');
      }
    }
  }

  Future<void> _loadMoreComments() async {
    if (_isLoading || !_hasMore) return;

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await _commentRepository.getPendingComments(
        status: _statusToApiString(_selectedStatus),
        page: _currentPage + 1,
        perPage: _perPage,
      );

      final comments = result['comments'] as List<Comment>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      // Extract user and video data from comments
      final commentsWithData = comments.map((comment) {
        return CommentWithData(
          comment: comment,
          userName: 'User ${comment.userId}',
          profileUrl: 'https://picsum.photos/50',
          videoTitle: 'Video ${comment.videoId}',
          videoThumbnail: 'https://picsum.photos/50',
          channelId: '',
        );
      }).toList();

      setState(() {
        _comments.addAll(commentsWithData);
        _currentPage = pagination['current_page'];
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load more comments: $e');
      }
    }
  }

  void _applyFilter(ReviewStatus status) {
    setState(() {
      _selectedStatus = status;
    });
    _loadComments();
  }

  Future<void> _approveComment(Comment comment) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _commentRepository.approveComment(comment.id!);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove comment from list
        setState(() {
          _comments.removeWhere((c) => c.comment.id == comment.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Comment approved successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to approve comment: $e');
      }
    }
  }

  Future<void> _rejectComment(Comment comment, String? reason) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _commentRepository.rejectComment(
        comment.id!,
        reason: reason,
      );

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove comment from list
        setState(() {
          _comments.removeWhere((c) => c.comment.id == comment.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Comment rejected successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to reject comment: $e');
      }
    }
  }

  Future<void> _deleteComment(Comment comment) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _commentRepository.deleteCommentAdmin(comment.id!);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove comment from list
        setState(() {
          _comments.removeWhere((c) => c.comment.id == comment.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Comment deleted successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to delete comment: $e');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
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
          S.of(context).comments,
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
      ),
      body: Column(
        children: [
          // Status filter tabs
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
            child: Row(
              children: [
                StatusContainer(
                  text: 'Pending',
                  textColor: _selectedStatus == ReviewStatus.underreview
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.underreview
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.underreview),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'Approved',
                  textColor: _selectedStatus == ReviewStatus.approved
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.approved
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.approved),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'Rejected',
                  textColor: _selectedStatus == ReviewStatus.rejected
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.rejected
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.rejected),
                ),
              ],
            ),
          ),

          // Comments list
          Expanded(
            child: RefreshIndicator(
              onRefresh: _loadComments,
              child: _comments.isEmpty && !_isLoading
                  ? Center(
                      child: Text(
                        'No comments found',
                        style: TextStyle(
                          fontSize: 16,
                          color: Theme.of(context).textTheme.bodyLarge?.color,
                        ),
                      ),
                    )
                  : ListView.builder(
                      controller: _scrollController,
                      padding: EdgeInsets.only(bottom: 64),
                      itemCount: _comments.length + (_hasMore ? 1 : 0),
                      itemBuilder: (context, index) {
                        // Show loading indicator at bottom
                        if (index == _comments.length) {
                          return const Center(
                            child: Padding(
                              padding: EdgeInsets.all(16.0),
                              child: CircularProgressIndicator(),
                            ),
                          );
                        }

                        final commentData = _comments[index];
                        return CommentListTile(
                          comment: commentData.comment,
                          userName: commentData.userName,
                          profileUrl: commentData.profileUrl,
                          videoTitle: commentData.videoTitle,
                          videoThumbnail: commentData.videoThumbnail,
                          channelId: commentData.channelId,
                          onTap: () => _showActionSheet(commentData.comment),
                        );
                      },
                    ),
            ),
          ),
        ],
      ),
    );
  }

  void _showActionSheet(Comment comment) {
    showModalBottomSheet(
      context: context,
      elevation: 0,
      backgroundColor: Colors.transparent,
      builder: (context) => AdminCommentsActionView(
        comment: comment,
        onApprove: () {
          Navigator.pop(context);
          _approveComment(comment);
        },
        onReject: (reason) {
          Navigator.pop(context);
          _rejectComment(comment, reason);
        },
        onDelete: () {
          Navigator.pop(context);
          _deleteComment(comment);
        },
      ),
    );
  }
}

/// Helper class to hold comment with associated data
class CommentWithData {
  final Comment comment;
  final String userName;
  final String profileUrl;
  final String videoTitle;
  final String videoThumbnail;
  final String channelId;

  CommentWithData({
    required this.comment,
    required this.userName,
    required this.profileUrl,
    required this.videoTitle,
    required this.videoThumbnail,
    required this.channelId,
  });
}

class AdminCommentsActionView extends StatelessWidget {
  final Comment comment;
  final VoidCallback onApprove;
  final Function(String?) onReject;
  final VoidCallback onDelete;

  const AdminCommentsActionView({
    required this.comment,
    required this.onApprove,
    required this.onReject,
    required this.onDelete,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    // TODO: Replace with API - final database = FirestoreService();

    return Container(
      height: 320,
      decoration: BoxDecoration(
        color: Theme.of(context).scaffoldBackgroundColor,
        borderRadius: BorderRadius.only(
          topLeft: const Radius.circular(10.0),
          topRight: const Radius.circular(10.0),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Text(
              'Change Status',
              style: TextStyle(fontWeight: FontWeight.w600, fontSize: 20.0),
            ),
          ),
          Divider(),
          Center(
            child: Column(
              children: [
                GestureDetector(
                  onTap: () async {
                    // TODO: Load video and channel via API
                    // final video = await _videoRepository.getVideo(comment.videoId);
                    // final channel = await _channelRepository.getChannel(video.channelID);
                    debugPrint('Video playback from comment not yet implemented');
                    Methods.showSnackbar(context, message: 'Video playback temporarily disabled');

                    Navigator.pop(context);
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Open Comment',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: onApprove,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Approved',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: () {
                    // Show simple text dialog for rejection reason
                    showDialog(
                      context: context,
                      builder: (context) {
                        String? reason;
                        return AlertDialog(
                          title: Text('Reject Comment'),
                          content: TextField(
                            decoration: InputDecoration(
                              hintText: 'Optional: Enter rejection reason',
                            ),
                            maxLines: 3,
                            onChanged: (value) => reason = value,
                          ),
                          actions: [
                            TextButton(
                              onPressed: () => Navigator.pop(context),
                              child: Text('Cancel'),
                            ),
                            TextButton(
                              onPressed: () {
                                Navigator.pop(context);
                                onReject(reason);
                              },
                              child: Text('Reject'),
                            ),
                          ],
                        );
                      },
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Reject',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: () {
                    showDialog(
                      context: context,
                      builder: (context) => CustomAlertDialog(
                        content: 'Are you sure? All replies will be deleted!',
                        onConfirmClick: () {
                          Navigator.pop(context);
                          onDelete();
                        },
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Delete',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
