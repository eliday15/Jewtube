import 'package:flutter/material.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:jewtubefirestore/core/model/comment.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:provider/provider.dart';
import '../../../core/model/user.dart';
import '../../../generated/l10n.dart';
import '../../../utils/methods.dart';

class CommentsModal extends StatefulWidget {
  final ThemeProviderViewModel themeProvider;
  final String videoId;
  final Comment? comment;

  CommentsModal({required this.themeProvider, required this.videoId, this.comment});

  @override
  _CommentsModalState createState() => _CommentsModalState();
}

class _CommentsModalState extends State<CommentsModal> with SingleTickerProviderStateMixin {
  final TextEditingController _commentController = TextEditingController();
  late Future<List<Comment>> _commentsFuture;
  List<Comment> _comments = [];
  List<String> _userNames = [];
  List<String> _userPhotos = [];
  Set<int> _expandedComments = Set();
  late AnimationController _animationController;
  late Animation<Color?> _colorAnimation;

  @override
  void initState() {
    super.initState();
    _commentsFuture = _fetchComments();
    _animationController = AnimationController(
      vsync: this,
      duration: Duration(seconds: 1),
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
    if (widget.comment != null) {
      _animationController.forward();
    }
  }

  @override
  void dispose() {
    _animationController.dispose();
    _commentController.dispose();
    super.dispose();
  }

  Future<List<Comment>> _fetchComments() async {
    // TODO: Implement via API
    // List<Comment> comments = await _commentRepository.getVideoComments(widget.videoId);
    debugPrint('Comment fetching not yet implemented for video: ${widget.videoId}');
    List<Comment> comments = [];

    if (widget.comment != null) {
      comments.removeWhere((c) => c.id == widget.comment!.id); // Remove if it exists in the list
      comments.insert(0, widget.comment!); // Insert at the first position
    }

    final userNames = comments.map((comment) {
      // TODO: Fetch user names via API
      return 'Anonymous';
    }).toList();

    final userPhotos = comments.map((comment) {
      // TODO: Fetch user photos via API
      return 'https://picsum.photos/50';
    }).toList();

    setState(() {
      _comments = comments;
      _userNames = userNames;
      _userPhotos = userPhotos;
    });

    return comments;
  }

  void _addComment() {
    final user = Provider.of<AppUser>(context, listen: false);
    final comment = getNewComment(context, widget.videoId, user.userId!, _commentController.text);

    // TODO: Implement via API
    // _commentRepository.addComment(comment).then((_) {
    //   setState(() {
    //     _comments.add(comment);
    //     _userNames.add(user.name);
    //     _userPhotos.add(user.profileurl ?? 'https://picsum.photos/50');
    //   });
    //   _commentController.clear();
    // });
    debugPrint('Comment posting not yet implemented');
    _commentController.clear();

    Methods.showToast(message: 'Comment posting temporarily disabled', toastLenght: Toast.LENGTH_SHORT);
  }

  void _toggleLikeComment(Comment comment) {
    final user = Provider.of<AppUser>(context, listen: false);
    final userId = user.userId!;

    // TODO: Implement via API
    // if (comment.likedBy.contains(userId)) {
    //   _commentRepository.unlikeComment(comment.id!, userId);
    //   comment.likedBy.remove(userId);
    // } else {
    //   if (comment.dislikedBy.contains(userId)) {
    //     _commentRepository.undislikeComment(comment.id!, userId);
    //     comment.dislikedBy.remove(userId);
    //   }
    //   _commentRepository.likeComment(comment.id!, userId);
    //   comment.likedBy.add(userId);
    // }
    debugPrint('Comment like/unlike not yet implemented for comment: ${comment.id}');

    // setState(() {
    //   _comments[_comments.indexOf(comment)] = comment;
    // });
  }

  void _toggleDislikeComment(Comment comment) {
    final user = Provider.of<AppUser>(context, listen: false);
    final userId = user.userId!;

    // TODO: Implement via API
    // if (comment.dislikedBy.contains(userId)) {
    //   _commentRepository.undislikeComment(comment.id!, userId);
    //   comment.dislikedBy.remove(userId);
    // } else {
    //   if (comment.likedBy.contains(userId)) {
    //     _commentRepository.unlikeComment(comment.id!, userId);
    //     comment.likedBy.remove(userId);
    //   }
    //   _commentRepository.dislikeComment(comment.id!, userId);
    //   comment.dislikedBy.add(userId);
    // }
    debugPrint('Comment dislike/undislike not yet implemented for comment: ${comment.id}');

    // setState(() {
    //   _comments[_comments.indexOf(comment)] = comment;
    // });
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
            color: Colors.black.withOpacity(0.5),
            child: DraggableScrollableSheet(
              initialChildSize: isKeyboardOpen ? 0.8 : 0.5,
              minChildSize: 0.3,
              maxChildSize: 0.9,
              builder: (BuildContext context, ScrollController scrollController) {
                return Container(
                  padding: EdgeInsets.all(16.0),
                  decoration: BoxDecoration(
                    color: widget.themeProvider.isDarkMode ? Colors.black : Colors.white,
                    borderRadius: BorderRadius.vertical(top: Radius.circular(20.0)),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        height: 5,
                        width: 40,
                        color: Colors.grey[300],
                      ),
                      SizedBox(height: 16.0),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            S.of(context).comments,
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                              color: widget.themeProvider.isDarkMode ? Colors.white : Colors.black,
                            ),
                          ),
                          IconButton(
                            icon: Icon(Icons.close, color: widget.themeProvider.isDarkMode ? Colors.white : Colors.black),
                            onPressed: () => Navigator.of(context).pop(),
                          ),
                        ],
                      ),
                      SizedBox(height: 16.0),
                      Expanded(
                        child: FutureBuilder<List<Comment>>(
                          future: _commentsFuture,
                          builder: (context, snapshot) {
                            if (snapshot.connectionState == ConnectionState.waiting) {
                              return Center(child: spinkitcircle);
                            } else if (snapshot.hasError) {
                              print('Error loading comments: ${snapshot.error}');
                              return Center(child: Text('Error loading comments'));
                            } else if (!snapshot.hasData || snapshot.data!.isEmpty) {
                              return Center(child: Text('No comments yet'));
                            } else {
                              return ListView.builder(
                                controller: scrollController,
                                itemCount: _comments.length,
                                itemBuilder: (context, index) {
                                  final comment = _comments[index];
                                  final userName = _userNames[index];
                                  final userPhoto = _userPhotos[index];
                                  final timeAgo = timeAgoSinceDate(comment.commentTime, context);
                                  final isExpanded = _expandedComments.contains(index);

                                  final isFromApprove = widget.comment != null && index == 0;

                                  return Column(
                                    children: [
                                      AnimatedBuilder(
                                        animation: _animationController,
                                        builder: (context, child) {
                                          return Container(
                                            color: isFromApprove
                                                ? _colorAnimation.value
                                                : Colors.transparent,
                                            child: child,
                                          );
                                        },
                                        child: ListTile(
                                          leading: CircleAvatar(
                                            backgroundColor: Colors.white,
                                            backgroundImage: NetworkImage(userPhoto),
                                          ),
                                          title: Row(
                                            children: [
                                              Expanded(
                                                child: Text(
                                                  userName,
                                                  style: TextStyle(
                                                    color: widget.themeProvider.isDarkMode ? Colors.white : Colors.black,
                                                  ),
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                ),
                                              ),
                                              SizedBox(width: 8.0),
                                              Text(
                                                timeAgo,
                                                style: TextStyle(
                                                  color: Colors.grey,
                                                  fontSize: 12,
                                                ),
                                              ),
                                              if (comment.edited) // Add "(edited)" to edited comments
                                                Text(
                                                  S.of(context).edited,
                                                  style: TextStyle(
                                                    color: Colors.grey,
                                                    fontSize: 12,
                                                  ),
                                                ),
                                            ],
                                          ),
                                          subtitle: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              isExpanded
                                                  ? Text(
                                                comment.comment,
                                                style: TextStyle(
                                                  color: widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                                                ),
                                              )
                                                  : Text(
                                                comment.comment,
                                                style: TextStyle(
                                                  color: widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                                                ),
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                              if (!isExpanded && comment.comment.length > 100)
                                                GestureDetector(
                                                  onTap: () {
                                                    setState(() {
                                                      _expandedComments.add(index);
                                                    });
                                                  },
                                                  child: Text(
                                                    S.of(context).read_more,
                                                    style: TextStyle(
                                                      color: Colors.blue,
                                                      fontSize: 12,
                                                    ),
                                                  ),
                                                ),
                                              if (isExpanded)
                                                GestureDetector(
                                                  onTap: () {
                                                    setState(() {
                                                      _expandedComments.remove(index);
                                                    });
                                                  },
                                                  child: Text(
                                                    S.of(context).show_less,
                                                    style: TextStyle(
                                                      color: Colors.blue,
                                                      fontSize: 12,
                                                    ),
                                                  ),
                                                ),
                                              SizedBox(height: 8.0),
                                              Row(
                                                children: [
                                                  IconButton(
                                                    icon: Icon(
                                                      Icons.thumb_up,
                                                      color: comment.likedBy.contains(user.userId!)
                                                          ? Colors.blue
                                                          : (widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87),
                                                    ),
                                                    onPressed: () => _toggleLikeComment(comment),
                                                  ),
                                                  Text(
                                                    '${comment.likedBy.length}', // Display the number of likes
                                                    style: TextStyle(
                                                      color: widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                                                    ),
                                                  ),
                                                  SizedBox(width: 16.0),
                                                  IconButton(
                                                    icon: Icon(
                                                      Icons.thumb_down,
                                                      color: comment.dislikedBy.contains(user.userId!)
                                                          ? Colors.blue
                                                          : (widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87),
                                                    ),
                                                    onPressed: () => _toggleDislikeComment(comment),
                                                  ),
                                                  Text(
                                                    '${comment.dislikedBy.length}', // Display the number of dislikes
                                                    style: TextStyle(
                                                      color: widget.themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                      Divider(),
                                    ],
                                  );
                                },
                              );
                            }
                          },
                        ),
                      ),
                      Padding(
                        padding: EdgeInsets.only(
                          bottom: bottomInset,
                        ),
                        child: Row(
                          children: [
                            CircleAvatar(
                              backgroundImage: NetworkImage(user.profileurl ?? 'https://picsum.photos/50'),
                              backgroundColor: Colors.white,
                            ),
                            SizedBox(width: 8.0),
                            Expanded(
                              child: TextField(
                                controller: _commentController,
                                decoration: InputDecoration(
                                  hintText: S.of(context).write_a_comment,
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(30.0),
                                  ),
                                  contentPadding: EdgeInsets.symmetric(horizontal: 16.0),
                                ),
                              ),
                            ),
                            SizedBox(width: 8.0),
                            ValueListenableBuilder<TextEditingValue>(
                              valueListenable: _commentController,
                              builder: (context, value, child) {
                                return ElevatedButton(
                                  onPressed: value.text.isNotEmpty ? _addComment : null,
                                  child: Icon(Icons.send, color: Colors.white),
                                  style: ElevatedButton.styleFrom(
                                    padding: EdgeInsets.all(16.0),
                                    backgroundColor: value.text.isNotEmpty ? Colors.blue : Colors.grey,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(30.0),
                                    ),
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
