# Firebase Elimination - Quick Fix Reference Guide

**Quick Navigation:** Jump to your file → Copy pattern → Apply fix

---

## File 1: `lib/screens/auth/signup.dart` (Lines 101, 109)

### Current Code
```dart
if (user == null) {
  Methods.showSnackbar(context, message: firebaseauth.userAuth.error);
} else {
  database.uid = user.uid;  // ❌ UNDEFINED
  final currentUser = AppUser(...);
  await database.createUser(user: currentUser);  // ❌ UNDEFINED
  locator<NavigationService>().navigateAndReplaceTo(AuthRoute);
}
```

### Fixed Code
```dart
if (user == null) {
  Methods.showSnackbar(context, message: firebaseauth.userAuth.error);
} else {
  // TODO: Create user via UserRepository.createUser()
  try {
    final currentUser = AppUser(
      firstname: _firstnameController.text.trim(),
      lastname: _lastnameController.text.trim(),
      email: _emailController.text.trim(),
      isAdmin: false,
      userId: user.uid,
    );

    // Option 1: Direct API call
    // await ApiUserRepository().createUser(currentUser);

    // Option 2: Via locator (if registered)
    // final userRepo = locator<UserRepository>();
    // await userRepo.createUser(currentUser);

    locator<NavigationService>().navigateAndReplaceTo(AuthRoute);
  } catch (e) {
    debugPrint('Failed to create user: $e');
    Methods.showSnackbar(context, message: 'Account creation failed. Please try again.');
  }
}
```

**Time:** 5 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 2: `lib/screens/category/category_page.dart` (Line 92)

### Current Code
```dart
final video = model.categoryVideosList![index];
// TODO: Replace with API - final database = FirestoreService();
return FutureBuilder<Channel>(
  future: database.getChannel(video.channelID),  // ❌ UNDEFINED
  builder: (context, snapshot) { ... }
);
```

### Fixed Code
```dart
final video = model.categoryVideosList![index];
return FutureBuilder<Channel>(
  future: _getChannelData(video.channelID),  // ✅ New helper method
  builder: (context, snapshot) {
    if (snapshot.connectionState == ConnectionState.waiting) {
      return SizedBox(height: 200, child: LoadingWidget());
    }
    if (snapshot.hasError || !snapshot.hasData) {
      return SizedBox(height: 200, child: ErrorWidget());
    }
    return YourChannelDisplayWidget(channel: snapshot.data!, video: video);
  }
);

// Add this helper method
Future<Channel> _getChannelData(String channelId) async {
  // TODO: Replace with ChannelRepository
  try {
    final channelRepository = locator<ChannelRepository>();
    final channel = await channelRepository.getChannel(channelId);
    return channel ?? Channel.empty();
  } catch (e) {
    debugPrint('Error fetching channel: $e');
    return Channel.empty();
  }
}
```

**Time:** 5 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 3: `lib/screens/channel_owner/review_comments_list_admin_screen.dart` (Lines 480, 482)

### Current Code
```dart
onTap: () async {
  final videoPlayVM = Provider.of<VideoPlayViewModel>(context, listen: false);
  final video = await database.getVideo(comment.videoId);  // ❌ UNDEFINED
  if (video != null) {
    final channel = await database.getChannel(video.channelID);  // ❌ UNDEFINED
    videoPlayVM.playVideoFromAnyScreen(context, video: video, channel: channel);
  }
  Navigator.pop(context);
},
```

### Fixed Code
```dart
onTap: () async {
  final videoPlayVM = Provider.of<VideoPlayViewModel>(context, listen: false);

  try {
    // TODO: Replace with VideoRepository and ChannelRepository
    final videoRepo = locator<VideoRepository>();
    final video = await videoRepo.getVideo(comment.videoId);

    if (video != null) {
      final channelRepo = locator<ChannelRepository>();
      final channel = await channelRepo.getChannel(video.channelID);

      if (channel != null) {
        videoPlayVM.playVideoFromAnyScreen(
          context,
          video: video,
          channel: channel,
        );
      }
    }
  } catch (e) {
    debugPrint('Error loading video: $e');
    Methods.showSnackbar(context, message: 'Failed to load video');
  }

  Navigator.pop(context);
},
```

**Time:** 10 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 4: `lib/screens/setting/settingscreen.dart` (Line 161)

### Current Code
```dart
onConfirmClick: () {
  // TODO: Replace with API - final database = FirestoreService();
  final appUser = Provider.of<AppUser>(context, listen: false);
  database.deleteMyAccount(appUser.userId!);  // ❌ UNDEFINED
  locator<NavigationService>().navigateAndReplaceTo(
    LoginRoute,
    arguments: true,
  );
},
```

### Fixed Code
```dart
onConfirmClick: () async {
  // TODO: Replace with UserRepository.deleteAccount()
  final appUser = Provider.of<AppUser>(context, listen: false);

  try {
    // Option 1: Via locator
    final userRepo = locator<UserRepository>();
    await userRepo.deleteAccount(appUser.userId!);

    // Option 2: Direct API
    // await ApiUserRepository().deleteUser(appUser.userId!);

    locator<NavigationService>().navigateAndReplaceTo(
      LoginRoute,
      arguments: true,
    );
  } catch (e) {
    debugPrint('Delete account failed: $e');
    Methods.showSnackbar(
      context,
      message: 'Failed to delete account. Please try again.',
    );
  }
},
```

**Time:** 5 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 5: `lib/screens/video_player_2/local_widgets/comments_modal.dart` (Lines 65, 73, 78, 96, 114+)

### Current Code - Multiple Errors
```dart
Future<List<Comment>> _fetchComments() async {
  // TODO: Replace with API - final database = FirestoreService();
  List<Comment> comments = await database.getVideoComments(widget.videoId);  // ❌

  final userNames = await Future.wait(comments.map((comment) async {
    final user = await database.getUser(comment.userId);  // ❌
    return user?.name ?? 'Anonymous';
  }));

  final userPhotos = await Future.wait(comments.map((comment) async {
    final user = await database.getUser(comment.userId);  // ❌
    return user?.profileurl ?? 'https://picsum.photos/50';
  }));

  setState(() { ... });
  return comments;
}

void _addComment() {
  final comment = getNewComment(...);
  database.addComment(comment).then((_) { ... });  // ❌
}

void _toggleLikeComment(Comment comment) {
  final userId = user.userId!;
  if (comment.likedBy.contains(userId)) {
    database.unlikeComment(comment.id!, userId);  // ❌
  } else {
    if (comment.dislikedBy.contains(userId)) {
      database.undislikeComment(comment.id!, userId);  // ❌
    }
    database.likeComment(comment.id!, userId);  // ❌
  }
  setState(() { ... });
}

void _toggleDislikeComment(Comment comment) {
  final userId = user.userId!;
  if (comment.dislikedBy.contains(userId)) {
    database.undislikeComment(comment.id!, userId);  // ❌
  } else {
    if (comment.likedBy.contains(userId)) {
      database.unlikeComment(comment.id!, userId);  // ❌
    }
    database.dislikeComment(comment.id!, userId);  // ❌
  }
  setState(() { ... });
}
```

### Fixed Code - All Methods
```dart
Future<List<Comment>> _fetchComments() async {
  // TODO: Replace with CommentRepository and UserRepository
  try {
    final commentRepo = locator<CommentRepository>();
    final userRepo = locator<UserRepository>();

    List<Comment> comments = await commentRepo.getVideoComments(widget.videoId);

    final userNames = await Future.wait(
      comments.map((comment) => userRepo.getUser(comment.userId)
          .then((user) => user?.name ?? 'Anonymous'))
    );

    final userPhotos = await Future.wait(
      comments.map((comment) => userRepo.getUser(comment.userId)
          .then((user) => user?.profileurl ?? 'https://picsum.photos/50'))
    );

    setState(() {
      _comments = comments;
      _userNames = userNames;
      _userPhotos = userPhotos;
    });

    return comments;
  } catch (e) {
    debugPrint('Error fetching comments: $e');
    Methods.showSnackbar(context, message: 'Failed to load comments');
    return [];
  }
}

void _addComment() {
  final user = Provider.of<AppUser>(context, listen: false);
  final comment = getNewComment(context, widget.videoId, user.userId!, _commentController.text);

  // TODO: Replace with CommentRepository.addComment()
  try {
    final commentRepo = locator<CommentRepository>();
    commentRepo.addComment(comment).then((_) {
      setState(() {
        _comments.add(comment);
        _userNames.add(user.name);
        _userPhotos.add(user.profileurl ?? 'https://picsum.photos/50');
      });
      _commentController.clear();
    });

    Methods.showToast(
      message: 'Your comment was submitted for review',
      toastLenght: Toast.LENGTH_SHORT,
    );
  } catch (e) {
    debugPrint('Error adding comment: $e');
    Methods.showToast(message: 'Failed to add comment');
  }
}

void _toggleLikeComment(Comment comment) {
  final user = Provider.of<AppUser>(context, listen: false);
  // TODO: Replace with CommentRepository
  final userId = user.userId!;
  final commentRepo = locator<CommentRepository>();

  try {
    if (comment.likedBy.contains(userId)) {
      commentRepo.unlikeComment(comment.id!, userId);
      comment.likedBy.remove(userId);
    } else {
      if (comment.dislikedBy.contains(userId)) {
        commentRepo.undislikeComment(comment.id!, userId);
        comment.dislikedBy.remove(userId);
      }
      commentRepo.likeComment(comment.id!, userId);
      comment.likedBy.add(userId);
    }

    setState(() {
      _comments[_comments.indexOf(comment)] = comment;
    });
  } catch (e) {
    debugPrint('Error toggling like: $e');
  }
}

void _toggleDislikeComment(Comment comment) {
  final user = Provider.of<AppUser>(context, listen: false);
  // TODO: Replace with CommentRepository
  final userId = user.userId!;
  final commentRepo = locator<CommentRepository>();

  try {
    if (comment.dislikedBy.contains(userId)) {
      commentRepo.undislikeComment(comment.id!, userId);
      comment.dislikedBy.remove(userId);
    } else {
      if (comment.likedBy.contains(userId)) {
        commentRepo.unlikeComment(comment.id!, userId);
        comment.likedBy.remove(userId);
      }
      commentRepo.dislikeComment(comment.id!, userId);
      comment.dislikedBy.add(userId);
    }

    setState(() {
      _comments[_comments.indexOf(comment)] = comment;
    });
  } catch (e) {
    debugPrint('Error toggling dislike: $e');
  }
}
```

**Time:** 20 min | **Difficulty:** MEDIUM | **Risk:** LOW

---

## File 6: `lib/screens/video_player_2/local_widgets/video_bottom_view.dart` (Lines 89, 95, 101)

### Current Code
```dart
Future<String> _fetchUserName(String userId) async {
  // TODO: Replace with API - final database = FirestoreService();
  final user = await database.getUser(userId);  // ❌
  return user?.name ?? 'Anonymous';
}

Future<String> _fetchProfileUrl(String userId) async {
  // TODO: Replace with API - final database = FirestoreService();
  final user = await database.getUser(userId);  // ❌
  return user?.profileurl ?? 'https://picsum.photos/50';
}

Future<Map<String, dynamic>> _fetchLastComment(String videoId) async {
  // TODO: Replace with API - final database = FirestoreService();
  final comments = await database.getVideoComments(videoId);  // ❌
  ...
}
```

### Fixed Code
```dart
Future<String> _fetchUserName(String userId) async {
  // TODO: Replace with UserRepository.getUser()
  try {
    final userRepo = locator<UserRepository>();
    final user = await userRepo.getUser(userId);
    return user?.name ?? 'Anonymous';
  } catch (e) {
    debugPrint('Error fetching user name: $e');
    return 'Anonymous';
  }
}

Future<String> _fetchProfileUrl(String userId) async {
  // TODO: Replace with UserRepository.getUser()
  try {
    final userRepo = locator<UserRepository>();
    final user = await userRepo.getUser(userId);
    return user?.profileurl ?? 'https://picsum.photos/50';
  } catch (e) {
    debugPrint('Error fetching profile URL: $e');
    return 'https://picsum.photos/50';
  }
}

Future<Map<String, dynamic>> _fetchLastComment(String videoId) async {
  // TODO: Replace with CommentRepository.getVideoComments()
  try {
    final commentRepo = locator<CommentRepository>();
    final comments = await commentRepo.getVideoComments(videoId);
    final lastComment = comments.isNotEmpty ? comments.last : null;

    if (lastComment == null) {
      return {
        'comment': null,
        'userName': '',
        'profileUrl': '',
        'totalComments': 0,
      };
    }

    final userName = await _fetchUserName(lastComment.userId);
    final profileUrl = await _fetchProfileUrl(lastComment.userId);

    return {
      'comment': lastComment,
      'userName': userName,
      'profileUrl': profileUrl,
      'totalComments': comments.length,
    };
  } catch (e) {
    debugPrint('Error fetching last comment: $e');
    return {
      'comment': null,
      'userName': '',
      'profileUrl': '',
      'totalComments': 0,
    };
  }
}
```

**Time:** 10 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 7: `lib/screens/video_player_2/player/video_play_screen.dart` (Line 505)

### Current Code
```dart
void increaseViewCount(BuildContext context) {
  // TODO: Replace with API - final database = FirestoreService();
  database.addVideoToRecentWatchList(context, widget.video);  // ❌

  Future.delayed(Duration(seconds: 3), () {
    if (mounted) {
      homeViewModel.increaseViewCountInFirestore(context, video: widget.video);
    }
  });
}
```

### Fixed Code
```dart
void increaseViewCount(BuildContext context) {
  // TODO: Replace with WatchHistoryRepository.addToWatchHistory()
  try {
    final appUser = Provider.of<AppUser>(context, listen: false);
    final watchHistoryRepo = locator<WatchHistoryRepository>();

    watchHistoryRepo.addToWatchHistory(
      userId: appUser.userId!,
      videoId: widget.video.id!,
      watchedAt: DateTime.now(),
    );
  } catch (e) {
    debugPrint('Error adding to watch history: $e');
  }

  Future.delayed(Duration(seconds: 3), () {
    if (mounted) {
      homeViewModel.increaseViewCountInFirestore(
        context,
        video: widget.video,
      );
    }
  });
}
```

**Time:** 5 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 8: `lib/widgets/recommended_video_thumbnail.dart` (Lines 353, 393)

### Current Code
```dart
// Approve video
// TODO: Replace with API - final database = FirestoreService();
final result = await database.markVideoPublic(video);  // ❌
if (result) {
  message = 'Video Successfully marked as public';
} else {
  message = 'Video failed marked as public';
}

// Delete unpublished video
// TODO: Replace with API - final db = FirestoreService();
await db.deleteVideo(video);  // ❌
```

### Fixed Code
```dart
// Approve video
late String message;
// TODO: Replace with VideoRepository.markAsPublic()
try {
  final videoRepo = locator<VideoRepository>();
  final result = await videoRepo.markVideoPublic(video.id!);

  if (result) {
    message = 'Video Successfully marked as public';

    // Add to Algolia for search
    final algolia = AppData.algolia;
    final index = algolia.instance.index('all_videos');
    await index.addObject(video.toJson());
  } else {
    message = 'Video failed marked as public';
  }
} catch (e) {
  message = 'Error marking video public: $e';
  debugPrint(message);
}

Navigator.pop(context);
Methods.showSnackbar(context, message: message);

// Delete video method
onDeleteVideo(context, Video video) {
  Methods.showAlertDialog(
    context: context,
    dialog: CustomAlertDialog(
      content: 'Are you sure you want to delete this video',
      onConfirmClick: () async {
        try {
          if (video.isPublic) {
            // Use existing provider pattern
            Provider.of<ChannelViewModel>(context, listen: false)
                .deleteVideo(context, video: video);
          } else {
            // TODO: Replace with VideoRepository.deleteVideo()
            final videoRepo = locator<VideoRepository>();
            await videoRepo.deleteVideo(video.id!);
          }

          Navigator.pop(context);
          Navigator.of(context, rootNavigator: true).pop();
        } catch (e) {
          debugPrint('Error deleting video: $e');
          Methods.showSnackbar(
            context,
            message: 'Failed to delete video',
          );
        }
      },
    ),
  );
}
```

**Time:** 10 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## File 9: `lib/testings/load_all_channels.dart` (Line 26)

### Current Code
```dart
loadChannelList() async {
  channelsList = await database.loadChannelList();  // ❌
  debugPrint("channelsList Length: ${channelsList.length}");
  setState(() {});
}
```

### Fixed Code
```dart
loadChannelList() async {
  // TODO: Replace with ChannelRepository.getChannels()
  try {
    final channelRepo = locator<ChannelRepository>();
    channelsList = await channelRepo.getChannels();
    debugPrint("channelsList Length: ${channelsList.length}");
    setState(() {});
  } catch (e) {
    debugPrint('Error loading channels: $e');
    channelsList = [];
    setState(() {});
  }
}
```

**Time:** 5 min | **Difficulty:** LOW | **Risk:** MINIMAL

---

## Quick Implementation Checklist

```
BEFORE YOU START:
□ Read FIREBASE_ELIMINATION_ANALYSIS.md for full context
□ Verify all required repositories exist in lib/core/repositories/
□ Ensure locator<T>() can access repositories

FILE-BY-FILE CHECKLIST:
□ File 1: signup.dart (5 min)
□ File 2: category_page.dart (5 min)
□ File 3: review_comments_list_admin_screen.dart (10 min)
□ File 4: settingscreen.dart (5 min)
□ File 5: comments_modal.dart (20 min) ← Most complex
□ File 6: video_bottom_view.dart (10 min)
□ File 7: video_play_screen.dart (5 min)
□ File 8: recommended_video_thumbnail.dart (10 min)
□ File 9: load_all_channels.dart (5 min)

AFTER YOU FINISH:
□ Run: flutter analyze 2>&1 | grep "error •"
□ Should show: (no output = 0 errors!)
□ Run: flutter build apk --debug
□ Should succeed without errors
□ Run: flutter test (if applicable)
□ Test signup flow manually
□ Test comment system manually
□ Create SESSION_6_COMPLETION.md
```

---

## Emergency Fallback (If Repository Not Found)

If a repository doesn't exist in locator, you can use this pattern:

```dart
// Fallback: Direct API call
import 'package:http/http.dart' as http;

Future<void> fallbackApiCall(String endpoint, Map<String, dynamic> data) async {
  try {
    final response = await http.post(
      Uri.parse('YOUR_API_BASE_URL$endpoint'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode(data),
    );

    if (response.statusCode != 200) {
      throw Exception('API Error: ${response.statusCode}');
    }
  } catch (e) {
    debugPrint('API call failed: $e');
  }
}
```

---

## Verification Commands

```bash
# Check for remaining errors (should be empty)
flutter analyze 2>&1 | grep "error •" | grep "lib/"

# Build and verify no errors
flutter build apk --debug

# Check for FirestoreService imports
grep -r "FirestoreService" lib/ --include="*.dart" | grep -v ".bak"

# List all TODO comments
grep -r "TODO.*Replace with API" lib/ --include="*.dart" | wc -l
```

---

**Total Implementation Time:** 60-75 minutes
**Verification Time:** 15 minutes
**Total:** ~90 minutes to completion

Good luck! You've got this! 🚀
