import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/comment.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:provider/provider.dart';
import '../../../core/model/user.dart';
import '../../../generated/l10n.dart';
import '../../../utils/methods.dart';

/// New comment modal using VideoPlayViewModel with REST API
/// Replaces the old Firebase-based comments_modal.dart
class CommentsModalV2 extends StatefulWidget {
  final ThemeProviderViewModel themeProvider;
  final String videoId;
  final Comment? highlightedComment;

  const CommentsModalV2({
    Key? key,
    required this.themeProvider,
    required this.videoId,
    this.highlightedComment,
  }) : super(key: key);

  @override
  State<CommentsModalV2> createState() => _CommentsModalV2State();
}

class _CommentsModalV2State extends State<CommentsModalV2>
    with SingleTickerProviderStateMixin {
  final TextEditingController _commentController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  Set<int> _expandedComments = {};
  late AnimationController _animationController;
  late Animation<Color?> _colorAnimation;
  bool _isLoadingMore = false;

  @override
  void initState() {
    super.initState();

    // Setup highlight animation
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 1),
    );
    _colorAnimation = ColorTween(
      begin: Colors.yellow[100],
      end: Colors.transparent,
    ).animate(_animationController)
      ..addStatusListener((status) {
        if (status == AnimationStatus.completed) {
          _animationController.reverse();
        } else if (status == AnimationStatus.dismissed) {
          _animationController.forward();
        }
      });

    if (widget.highlightedComment != null) {
      _animationController.forward();
    }

    // Load comments when modal opens
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final viewModel = context.read<VideoPlayViewModel>();
      viewModel.loadComments(refresh: true);
    });

    // Setup infinite scroll
    _scrollController.addListener(_onScroll);
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      _loadMoreComments();
    }
  }

  Future<void> _loadMoreComments() async {
    if (_isLoadingMore) return;

    final viewModel = context.read<VideoPlayViewModel>();
    if (!viewModel.hasMoreComments || viewModel.isLoadingComments) return;

    setState(() {
      _isLoadingMore = true;
    });

    await viewModel.loadComments();

    if (mounted) {
      setState(() {
        _isLoadingMore = false;
      });
    }
  }

  Future<void> _onRefresh() async {
    final viewModel = context.read<VideoPlayViewModel>();
    await viewModel.loadComments(refresh: true);
  }

  Future<void> _addComment() async {
    final text = _commentController.text.trim();
    if (text.isEmpty) return;

    final viewModel = context.read<VideoPlayViewModel>();
    final success = await viewModel.postComment(text);

    if (success) {
      _commentController.clear();
      // Scroll to top to see the new comment (only if scroll controller is attached)
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          0,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    }
  }

  Future<void> _toggleLike(String commentId) async {
    final viewModel = context.read<VideoPlayViewModel>();
    await viewModel.toggleCommentLike(commentId);
  }

  void _showEditDialog(Comment comment) {
    final editController = TextEditingController(text: comment.comment);
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Edit Comment'),
        content: TextField(
          controller: editController,
          decoration: InputDecoration(
            hintText: S.of(context).write_a_comment,
            border: const OutlineInputBorder(),
          ),
          maxLines: 3,
          autofocus: true,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () async {
              final newText = editController.text.trim();
              if (newText.isNotEmpty && newText != comment.comment) {
                final viewModel = context.read<VideoPlayViewModel>();
                await viewModel.updateComment(comment.id!, newText);
              }
              Navigator.pop(context);
            },
            child: const Text('Save'),
          ),
        ],
      ),
    );
  }

  void _showDeleteDialog(Comment comment) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete Comment'),
        content: const Text('Are you sure you want to delete this comment?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () async {
              final viewModel = context.read<VideoPlayViewModel>();
              await viewModel.deleteComment(comment.id!);
              Navigator.pop(context);
            },
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
  }

  void _showReplyDialog(Comment comment, String userName) {
    final replyController = TextEditingController();
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('Reply to $userName'),
        content: TextField(
          controller: replyController,
          decoration: InputDecoration(
            hintText: S.of(context).write_a_comment,
            border: const OutlineInputBorder(),
          ),
          maxLines: 3,
          autofocus: true,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () async {
              final text = replyController.text.trim();
              if (text.isNotEmpty) {
                final viewModel = context.read<VideoPlayViewModel>();
                await viewModel.replyToComment(comment.id!, text);
              }
              Navigator.pop(context);
            },
            child: const Text('Reply'),
          ),
        ],
      ),
    );
  }

  @override
  void dispose() {
    _animationController.dispose();
    _commentController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final user = Provider.of<AppUser>(context, listen: false);

    return LayoutBuilder(
      builder: (BuildContext context, BoxConstraints constraints) {
        final bottomInset = MediaQuery.of(context).viewInsets.bottom;
        final isKeyboardOpen = bottomInset > 0;

        return GestureDetector(
          onTap: () => Navigator.of(context).pop(),
          child: Container(
            color: Colors.black.withValues(alpha: 0.5),
            child: DraggableScrollableSheet(
              initialChildSize: isKeyboardOpen ? 0.8 : 0.5,
              minChildSize: 0.3,
              maxChildSize: 0.9,
              builder: (BuildContext context, ScrollController sheetScrollController) {
                return Container(
                  padding: const EdgeInsets.all(16.0),
                  decoration: BoxDecoration(
                    color: widget.themeProvider.isDarkMode
                        ? Colors.black
                        : Colors.white,
                    borderRadius: const BorderRadius.vertical(
                      top: Radius.circular(20.0),
                    ),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Drag handle
                      Container(
                        height: 5,
                        width: 40,
                        decoration: BoxDecoration(
                          color: Colors.grey[300],
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      const SizedBox(height: 16.0),

                      // Header
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Consumer<VideoPlayViewModel>(
                            builder: (context, viewModel, _) {
                              return Text(
                                '${S.of(context).comments} (${viewModel.comments.length})',
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.bold,
                                  color: widget.themeProvider.isDarkMode
                                      ? Colors.white
                                      : Colors.black,
                                ),
                              );
                            },
                          ),
                          IconButton(
                            icon: Icon(
                              Icons.close,
                              color: widget.themeProvider.isDarkMode
                                  ? Colors.white
                                  : Colors.black,
                            ),
                            onPressed: () => Navigator.of(context).pop(),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16.0),

                      // Comments list
                      Expanded(
                        child: Consumer<VideoPlayViewModel>(
                          builder: (context, viewModel, _) {
                            if (viewModel.isLoadingComments &&
                                viewModel.comments.isEmpty) {
                              return Center(child: spinkitcircle);
                            }

                            if (viewModel.comments.isEmpty) {
                              return Center(
                                child: Text(
                                  'No comments yet',
                                  style: TextStyle(
                                    color: widget.themeProvider.isDarkMode
                                        ? Colors.white70
                                        : Colors.black54,
                                  ),
                                ),
                              );
                            }

                            return RefreshIndicator(
                              onRefresh: _onRefresh,
                              child: ListView.builder(
                                controller: _scrollController,
                                itemCount: viewModel.comments.length +
                                    (viewModel.hasMoreComments ? 1 : 0),
                                itemBuilder: (context, index) {
                                  // Loading indicator at bottom
                                  if (index == viewModel.comments.length) {
                                    return const Padding(
                                      padding: EdgeInsets.all(16.0),
                                      child: Center(
                                        child: CircularProgressIndicator(),
                                      ),
                                    );
                                  }

                                  final comment = viewModel.comments[index];
                                  final isExpanded =
                                      _expandedComments.contains(index);
                                  final isHighlighted =
                                      widget.highlightedComment?.id ==
                                          comment.id;
                                  final isOwner = comment.userId == user.userId;

                                  return _CommentCard(
                                    comment: comment,
                                    isExpanded: isExpanded,
                                    isHighlighted: isHighlighted,
                                    isOwner: isOwner,
                                    isDarkMode: widget.themeProvider.isDarkMode,
                                    currentUserId: user.userId!,
                                    colorAnimation: isHighlighted
                                        ? _colorAnimation
                                        : null,
                                    animationController: isHighlighted
                                        ? _animationController
                                        : null,
                                    onToggleExpand: () {
                                      setState(() {
                                        if (isExpanded) {
                                          _expandedComments.remove(index);
                                        } else {
                                          _expandedComments.add(index);
                                        }
                                      });
                                    },
                                    onLike: () => _toggleLike(comment.id!),
                                    onReply: () =>
                                        _showReplyDialog(comment, 'User'),
                                    onEdit: () => _showEditDialog(comment),
                                    onDelete: () => _showDeleteDialog(comment),
                                  );
                                },
                              ),
                            );
                          },
                        ),
                      ),

                      // Comment input
                      Padding(
                        padding: EdgeInsets.only(bottom: bottomInset),
                        child: Row(
                          children: [
                            CircleAvatar(
                              backgroundImage: NetworkImage(
                                user.profileurl ??
                                    'https://picsum.photos/50',
                              ),
                              backgroundColor: Colors.white,
                            ),
                            const SizedBox(width: 8.0),
                            Expanded(
                              child: TextField(
                                controller: _commentController,
                                decoration: InputDecoration(
                                  hintText: S.of(context).write_a_comment,
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(30.0),
                                  ),
                                  contentPadding: const EdgeInsets.symmetric(
                                    horizontal: 16.0,
                                    vertical: 12.0,
                                  ),
                                ),
                                maxLines: null,
                                textInputAction: TextInputAction.send,
                                onSubmitted: (_) => _addComment(),
                              ),
                            ),
                            const SizedBox(width: 8.0),
                            ValueListenableBuilder<TextEditingValue>(
                              valueListenable: _commentController,
                              builder: (context, value, child) {
                                return ElevatedButton(
                                  onPressed:
                                      value.text.trim().isNotEmpty ? _addComment : null,
                                  style: ElevatedButton.styleFrom(
                                    padding: const EdgeInsets.all(16.0),
                                    backgroundColor: value.text.trim().isNotEmpty
                                        ? Colors.blue
                                        : Colors.grey,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(30.0),
                                    ),
                                  ),
                                  child: const Icon(
                                    Icons.send,
                                    color: Colors.white,
                                  ),
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        );
      },
    );
  }
}

/// Individual comment card widget
class _CommentCard extends StatelessWidget {
  final Comment comment;
  final bool isExpanded;
  final bool isHighlighted;
  final bool isOwner;
  final bool isDarkMode;
  final String currentUserId;
  final Animation<Color?>? colorAnimation;
  final AnimationController? animationController;
  final VoidCallback onToggleExpand;
  final VoidCallback onLike;
  final VoidCallback onReply;
  final VoidCallback onEdit;
  final VoidCallback onDelete;

  const _CommentCard({
    Key? key,
    required this.comment,
    required this.isExpanded,
    required this.isHighlighted,
    required this.isOwner,
    required this.isDarkMode,
    required this.currentUserId,
    this.colorAnimation,
    this.animationController,
    required this.onToggleExpand,
    required this.onLike,
    required this.onReply,
    required this.onEdit,
    required this.onDelete,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final timeAgo = timeAgoSinceDate(comment.commentTime, context);
    final isLiked = comment.likedBy.contains(currentUserId);

    Widget cardContent = ListTile(
      leading: CircleAvatar(
        backgroundColor: Colors.grey[300],
        child: const Icon(Icons.person, color: Colors.white),
      ),
      title: Row(
        children: [
          const Expanded(
            child: Text(
              'User', // TODO: Load user name from API
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(width: 8.0),
          Text(
            timeAgo,
            style: const TextStyle(
              color: Colors.grey,
              fontSize: 12,
            ),
          ),
          if (comment.edited)
            Text(
              ' ${S.of(context).edited}',
              style: const TextStyle(
                color: Colors.grey,
                fontSize: 12,
              ),
            ),
        ],
      ),
      subtitle: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const SizedBox(height: 4),
          Text(
            comment.comment,
            style: TextStyle(
              color: isDarkMode ? Colors.white70 : Colors.black87,
            ),
            maxLines: isExpanded ? null : 2,
            overflow: isExpanded ? null : TextOverflow.ellipsis,
          ),
          if (!isExpanded && comment.comment.length > 100)
            GestureDetector(
              onTap: onToggleExpand,
              child: Text(
                S.of(context).read_more,
                style: const TextStyle(
                  color: Colors.blue,
                  fontSize: 12,
                ),
              ),
            ),
          if (isExpanded && comment.comment.length > 100)
            GestureDetector(
              onTap: onToggleExpand,
              child: Text(
                S.of(context).show_less,
                style: const TextStyle(
                  color: Colors.blue,
                  fontSize: 12,
                ),
              ),
            ),
          const SizedBox(height: 8.0),
          Row(
            children: [
              IconButton(
                icon: Icon(
                  isLiked ? Icons.thumb_up : Icons.thumb_up_outlined,
                  color: isLiked
                      ? Colors.blue
                      : (isDarkMode ? Colors.white70 : Colors.black87),
                  size: 20,
                ),
                onPressed: onLike,
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(),
              ),
              const SizedBox(width: 4),
              Text(
                '${comment.likedBy.length}',
                style: TextStyle(
                  color: isDarkMode ? Colors.white70 : Colors.black87,
                  fontSize: 12,
                ),
              ),
              const SizedBox(width: 16.0),
              TextButton.icon(
                onPressed: onReply,
                icon: const Icon(Icons.reply, size: 16),
                label: const Text('Reply'),
                style: TextButton.styleFrom(
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
              ),
              if (isOwner) ...[
                const SizedBox(width: 16.0),
                TextButton.icon(
                  onPressed: onEdit,
                  icon: const Icon(Icons.edit, size: 16),
                  label: const Text('Edit'),
                  style: TextButton.styleFrom(
                    padding: EdgeInsets.zero,
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                ),
                const SizedBox(width: 8.0),
                TextButton.icon(
                  onPressed: onDelete,
                  icon: const Icon(Icons.delete, size: 16, color: Colors.red),
                  label: const Text(
                    'Delete',
                    style: TextStyle(color: Colors.red),
                  ),
                  style: TextButton.styleFrom(
                    padding: EdgeInsets.zero,
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );

    // Wrap with highlight animation if needed
    if (isHighlighted && colorAnimation != null && animationController != null) {
      cardContent = AnimatedBuilder(
        animation: animationController!,
        builder: (context, child) {
          return Container(
            color: colorAnimation!.value,
            child: child,
          );
        },
        child: cardContent,
      );
    }

    return Column(
      children: [
        cardContent,
        const Divider(height: 1),
      ],
    );
  }
}

/// Helper function to show the comments modal
void showCommentsModalV2(
  BuildContext context,
  ThemeProviderViewModel themeProvider,
  String videoId, {
  Comment? comment,
}) {
  showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (context) => CommentsModalV2(
      themeProvider: themeProvider,
      videoId: videoId,
      highlightedComment: comment,
    ),
  );
}
