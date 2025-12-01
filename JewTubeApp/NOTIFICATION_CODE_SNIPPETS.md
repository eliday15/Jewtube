# Flutter Notification System - Code Snippets Reference

This document provides key code snippets from the Flutter app's notification system.

---

## NotificationService - Complete Implementation

### File: `lib/core/services/notification_service.dart`

#### 1. Static Handlers (Top Level)

```dart
// Static method for background notification handling
@pragma("vm:entry-point")
Future<void> onActionReceivedMethod(ReceivedAction receivedAction) async {
  debugPrint('Background Notification Action: ${receivedAction.toMap()}');
  
  var videoID = receivedAction.payload?['videoID'];
  if (videoID != null) {
    debugPrint("Background videoID: $videoID");
    // TODO: Store action or navigate to video
    // Can use shared preferences or navigate directly
  }
}

// Called when notification is created
@pragma("vm:entry-point")
Future<void> onNotificationCreatedMethod(ReceivedNotification receivedNotification) async {
  debugPrint('Notification created: ${receivedNotification.toMap()}');
}

// Called when notification is displayed
@pragma("vm:entry-point")
Future<void> onNotificationDisplayedMethod(ReceivedNotification receivedNotification) async {
  debugPrint('Notification displayed: ${receivedNotification.toMap()}');
}

// Called when notification is dismissed
@pragma("vm:entry-point")
Future<void> onDismissActionReceivedMethod(ReceivedAction receivedAction) async {
  debugPrint('Notification dismissed: ${receivedAction.toMap()}');
}
```

#### 2. NotificationService Class

```dart
class NotificationService {
  // FCM Messaging instance
  late FirebaseMessaging messaging;

  // Awesome Notifications instance
  AwesomeNotifications awesomeNotifications = AwesomeNotifications();

  /// Initialize FCM and setup listeners
  Future<void> initFcm() async {
    try {
      messaging = FirebaseMessaging.instance;
      
      // Get and save token
      await setupToken();
      
      // Setup notification settings
      await _setupFcmNotificationSettings();
      
      // Setup message handlers
      FirebaseMessaging.onMessage.listen(_fcmForegroundHandler);
      FirebaseMessaging.onBackgroundMessage(_fcmBackgroundHandler);
    } catch (error) {
      print(error);
    }
  }

  /// Save FCM token to Firestore
  Future<void> saveTokenToDatabase(String token) async {
    String? userId = FirebaseAuth.instance.currentUser?.uid;
    debugPrint("UserID: $userId");

    if (userId != null) {
      await FirebaseFirestore.instance.collection('users').doc(userId).update({
        'tokens': FieldValue.arrayUnion([token]),
      });
    }
  }

  /// Get and save FCM token
  Future<void> setupToken() async {
    // Get the token each time the application loads
    String? token = await FirebaseMessaging.instance.getToken();
    debugPrint("token: $token");
    
    // Save the initial token to the database
    await saveTokenToDatabase(token!);

    // Listen for token refresh
    FirebaseMessaging.instance.onTokenRefresh.listen(saveTokenToDatabase);
  }

  /// Setup FCM notification settings (sound, badge, etc)
  Future<void> _setupFcmNotificationSettings() async {
    // Show notification with sound and badge
    messaging.setForegroundNotificationPresentationOptions(
      alert: true,
      sound: true,
      badge: true
    );

    // Request notification permissions
    await messaging.requestPermission();
  }

  /// Handle FCM notification when app is closed/terminated
  Future<void> _fcmBackgroundHandler(RemoteMessage message) async {
    debugPrint("_fcmBackgroundHandler");
    print(message.toMap());
    
    _showNotification(
      id: 1,
      title: message.notification?.title ?? 'JewTube',
      body: message.notification?.body ?? 'Notification Alert',
      payload: message.data['payload'],
    );
  }

  /// Handle FCM notification when app is open
  Future<void> _fcmForegroundHandler(RemoteMessage message) async {
    debugPrint('_fcmForegroundHandler');
    print("message: " + message.toMap().toString());

    // Android only (iOS handles natively)
    if (Platform.isIOS == false) {
      _showNotification(
        id: 1,
        title: message.data["title"] ?? message.notification?.title ?? "JewTube",
        body: message.data["body"] ?? 
              message.notification?.body ?? 
              'Notification Alert',
        payload: message.data['payload'],
      );
    }
  }

  /// Display notification with sound
  _showNotification({
    required String title,
    required String body,
    required int id,
    String? channelKey,
    String? summary,
    Map<String, String>? payload,
    String? largeIcon,
  }) async {
    awesomeNotifications.isNotificationAllowed().then((isAllowed) {
      if (!isAllowed) {
        // Request permission
        awesomeNotifications.requestPermissionToSendNotifications(
          channelKey: NotificationChannels.generalChannelKey,
          permissions: [
            NotificationPermission.Alert,
            NotificationPermission.Sound,
            NotificationPermission.Badge,
            NotificationPermission.Vibration,
            NotificationPermission.Light,
          ],
        );
      } else {
        // Display notification
        awesomeNotifications.createNotification(
          content: NotificationContent(
            id: id,
            channelKey: channelKey ?? NotificationChannels.generalChannelKey,
            title: title,
            body: body,
            payload: payload,
            summary: summary,
            largeIcon: largeIcon,
          ),
        );
      }
    });
  }
}

// Notification channels
class NotificationChannels {
  static String get chatChannelKey => "gaya_chat_channel";
  static String get chatChannelName => "Gaya Chat Channel";
  static String get chatChannelDescription => 
    "Notification channel for chat notifications";

  static String get generalChannelKey => "gaya_general_channel";
  static String get generalChannelName => "Gaya General Channel";
  static String get generalChannelDescription => 
    "Notification channel for general notifications";
}
```

---

## main.dart - Notification Initialization

### Location: `lib/main.dart`

```dart
// ... imports ...
import 'core/services/notification_service.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Initialize Firebase
  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  // ... other initialization ...

  // Initialize Awesome Notifications
  AwesomeNotifications().initialize(
    'resource://drawable/logo', // Default icon
    [
      NotificationChannel(
        channelKey: 'gaya_general_channel',
        channelName: 'Gaya General Channel',
        channelDescription: 'Notification channel for general notifications',
        defaultColor: Colors.blue,
        ledColor: Colors.blue,
        importance: NotificationImportance.High,
        playSound: true,
        enableLights: true,
        enableVibration: true,
      ),
    ],
    debug: false,
  );

  // Set the static notification listeners
  AwesomeNotifications().setListeners(
    onActionReceivedMethod: onActionReceivedMethod,
    onNotificationCreatedMethod: onNotificationCreatedMethod,
    onNotificationDisplayedMethod: onNotificationDisplayedMethod,
    onDismissActionReceivedMethod: onDismissActionReceivedMethod,
  );

  runApp(MyApp());
}
```

---

## Data Models

### Channel Model

**File**: `lib/core/model/channel.dart`

```dart
class Channel {
  String id = '';
  String channelName;
  String profileurl;
  String? ownerID;
  ReviewStatus status = ReviewStatus.underreview;
  List<String>? rejectionReasonList;
  DateTime? createdAt;
  DateTime? approvedAt;

  Map<String, dynamic> toJson() {
    return {
      'channelname': channelName,
      'profileurl': profileurl,
      'owner': ownerID,
      'status': statusToString(status),
      'createdAt': createdAt,
    };
  }

  Channel.fromJson(map, {required this.id})
    : channelName = map['channelname'] ?? '',
      profileurl = map['profileurl'] ?? '',
      ownerID = map['owner'],
      status = map['status'] != null
        ? reviewStatusFromString(map['status'])
        : ReviewStatus.approved,
      rejectionReasonList = map['rejectionReasonList'] != null
        ? List<String>.from(map['rejectionReasonList'])
        : null,
      createdAt = map['createdAt'] != null ? map['createdAt'].toDate() : null,
      approvedAt = map['approvedAt'] != null ? map['approvedAt'].toDate() : null;
}
```

### Video Model

**File**: `lib/core/model/video.dart`

```dart
class Video {
  String? id;
  String channelID;
  String channelName;
  String? channelImage;
  String videoTitle;
  String category;
  String language;
  String? videoURL;
  String? audioURL;
  String? thumbNail;
  double? videoduration;
  DateTime? uploadTime;
  bool? isMp4 = true;
  int? views = 0;
  bool isPublic = true;

  /// Returns true if this is an audio-only lecture
  bool get isAudioOnly => 
    (videoURL == null || videoURL!.isEmpty) && 
    (audioURL != null && audioURL!.isNotEmpty);

  /// Validates if video has all required fields
  bool get isValid {
    if (channelID == null || channelID.isEmpty) return false;
    if (channelName == null || channelName.isEmpty) return false;
    if (videoTitle == null || videoTitle.isEmpty) return false;
    if (category == null || category.isEmpty) return false;
    if (language == null || language.isEmpty) return false;

    final String title = videoTitle.trim().toLowerCase();
    if (title == 'video deleted' || title == 'deleted' || title == 'untitled') {
      return false;
    }

    if (isAudioOnly) {
      if (audioURL == null || audioURL!.isEmpty) return false;
    } else {
      if (videoURL == null || videoURL!.isEmpty) return false;
    }

    return true;
  }

  Video.fromJson(map, {String? videoid, this.reference})
    : id = videoid != null ? videoid : map['id'],
      channelID = map['channelID'] ?? '',
      channelName = map['channelName'] ?? '',
      channelImage = map['channelImage'],
      videoTitle = map['videoTitle'] ?? '',
      videoURL = map['videoURL'],
      audioURL = map['audioURL'],
      category = map['category'] ?? '',
      language = map['language'] ?? 'English',
      views = map['views'] ?? 0,
      uploadTime = map['uploadTime'] != null
        ? (map['uploadTime'] is String
          ? DateTime.parse(map['uploadTime'])
          : map['uploadTime'].toDate())
        : null,
      videoduration = map['videoduration']?.toDouble(),
      isMp4 = map['isMp4'] ?? true,
      thumbNail = map['customThumb'] ?? map['thumbNail'],
      isPublic = map['isPublic'] ?? true;
}
```

### Comment Model

**File**: `lib/core/model/comment.dart`

```dart
class Comment {
  String? id;
  String videoId;
  String userId;
  String comment;
  List<String> likedBy;
  List<String> dislikedBy;
  DateTime commentTime;
  bool edited;
  ReviewStatus status;

  Comment({
    this.id,
    required this.videoId,
    required this.userId,
    required this.comment,
    required this.likedBy,
    required this.dislikedBy,
    required this.commentTime,
    required this.edited,
    this.status = ReviewStatus.underreview,
  });

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'videoId': videoId,
      'userId': userId,
      'comment': comment,
      'likedBy': likedBy,
      'dislikedBy': dislikedBy,
      'commentTime': commentTime,
      'edited': edited,
      'status': statusToString(status),
    };
  }

  Comment.fromMap(map)
    : id = map['id'],
      videoId = map['videoId'],
      userId = map['userId'],
      comment = map['comment'],
      likedBy = List<String>.from(map['likedBy']),
      dislikedBy = List<String>.from(map['dislikedBy']),
      commentTime = _parseCommentTime(map['commentTime']),
      edited = map['edited'] ?? false,
      status = reviewStatusFromString(map['status']) ?? ReviewStatus.approved;

  static DateTime _parseCommentTime(dynamic value) {
    if (value == null) {
      return DateTime.now();
    } else if (value is Timestamp) {
      return value.toDate();
    } else if (value is String) {
      return DateTime.parse(value);
    } else {
      return DateTime.now();
    }
  }
}
```

### ReviewStatus Enum

**File**: `lib/core/enum/channel_status.dart`

```dart
enum ReviewStatus { underreview, approved, rejected }

statusToString(ReviewStatus status) {
  switch (status) {
    case ReviewStatus.underreview:
      return 'underreview';
    case ReviewStatus.approved:
      return 'approved';
    case ReviewStatus.rejected:
      return 'rejected';
  }
}

reviewStatusFromString(String channelStatus) {
  switch (channelStatus) {
    case 'underreview':
      return ReviewStatus.underreview;
    case 'approved':
      return ReviewStatus.approved;
    case 'rejected':
      return ReviewStatus.rejected;
  }
}

reviewStatusToSpaceString(ReviewStatus channelStatus) {
  switch (channelStatus) {
    case ReviewStatus.underreview:
      return 'Under review';
    case ReviewStatus.approved:
      return 'Approved';
    case ReviewStatus.rejected:
      return 'Rejected';
  }
}
```

---

## Laravel - Approval Controllers

### Channel Approval

**File**: `app/Http/Controllers/Web/ChannelApprovalController.php`

```php
public function approve($id)
{
    try {
        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'approved';
        $channel->approved_at = now();
        $channel->rejection_reasons = null;
        $channel->save();

        Log::info("Channel {$id} ({$channel->channel_name}) approved by admin");

        // TODO: Send approval notification to user
        // NotificationService::sendApprovalNotification($channel);

        return response()->json([
            'success' => true,
            'message' => 'Channel approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Channel approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve channel: ' . $e->getMessage()
        ], 500);
    }
}

public function reject(Request $request, $id)
{
    try {
        $request->validate([
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'rejected';
        $channel->rejection_reasons = $request->input('reasons');
        $channel->approved_at = null;
        $channel->save();

        Log::info("Channel {$id} ({$channel->channel_name}) rejected by admin");

        // TODO: Send rejection notification to user
        // NotificationService::sendRejectionNotification($channel, $request->input('reasons'));

        return response()->json([
            'success' => true,
            'message' => 'Channel rejected successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Channel reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject channel: ' . $e->getMessage()
        ], 500);
    }
}
```

### Video Approval

**File**: `app/Http/Controllers/Web/VideoApprovalController.php`

```php
public function approve($id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $video->is_approved = true;
        $video->save();

        Log::info("Video {$id} ({$video->video_title}) approved by admin");

        // TODO: Send approval notification to channel owner
        // NotificationService::sendVideoApprovalNotification($video);

        return response()->json([
            'success' => true,
            'message' => 'Video approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve video: ' . $e->getMessage()
        ], 500);
    }
}

public function reject(Request $request, $id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $video->is_approved = false;
        $video->save();

        Log::info("Video {$id} ({$video->video_title}) rejected by admin");

        // TODO: Send rejection notification to channel owner
        // NotificationService::sendVideoRejectionNotification($video);

        return response()->json([
            'success' => true,
            'message' => 'Video rejected successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject video: ' . $e->getMessage()
        ], 500);
    }
}
```

### Comment Moderation

**File**: `app/Http/Controllers/Web/CommentModerationController.php`

```php
public function approve($id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $comment->status = 'approved';
        $comment->save();

        Log::info("Comment {$id} approved by admin");

        // TODO: Send approval notification to comment author
        // NotificationService::sendCommentApprovalNotification($comment);

        return response()->json([
            'success' => true,
            'message' => 'Comment approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Comment approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve comment: ' . $e->getMessage()
        ], 500);
    }
}

public function reject(Request $request, $id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $comment->status = 'rejected';
        $comment->rejectionReason = $request->input('reason', 'Violates community guidelines');
        $comment->save();

        Log::info("Comment {$id} rejected by admin");

        // TODO: Send rejection notification to comment author
        // NotificationService::sendCommentRejectionNotification($comment);

        return response()->json([
            'success' => true,
            'message' => 'Comment rejected successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Comment reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject comment: ' . $e->getMessage()
        ], 500);
    }
}
```

---

## Expected Notification Payload Format

### When Sending FCM Message:

```json
{
  "notification": {
    "title": "Channel Approved!",
    "body": "Your channel 'Jewish Learning' has been approved."
  },
  "data": {
    "type": "approval",
    "contentType": "channel",
    "action": "approved",
    "contentId": "channel_id_123",
    "contentName": "Jewish Learning",
    "message": "Congratulations! Your channel is now live."
  }
}
```

### Accessing in Flutter:

```dart
// In onActionReceivedMethod:
Future<void> onActionReceivedMethod(ReceivedAction receivedAction) async {
  final payload = receivedAction.payload;
  
  final type = payload?['type'];           // 'approval'
  final contentType = payload?['contentType']; // 'channel', 'video', 'comment'
  final action = payload?['action'];       // 'approved', 'rejected'
  final contentId = payload?['contentId']; // ID to navigate to
  final contentName = payload?['contentName']; // For display
  
  if (contentType == 'channel' && action == 'approved') {
    // Navigate to channel
    Navigator.pushNamed(context, '/channel/$contentId');
  } else if (contentType == 'video' && action == 'rejected') {
    // Show rejection message
    showDialog(...);
  } else if (contentType == 'comment' && action == 'approved') {
    // Navigate to video with comment
    Navigator.pushNamed(context, '/video/${payload?['videoId']}');
  }
}
```

---

## Summary

The notification infrastructure is complete and ready. The only missing piece is the trigger mechanism from the Laravel admin panel that sends the FCM message when an approval/rejection action occurs.

Key points:
- FCM tokens are automatically collected and stored in `/users/{userId}/tokens`
- Notification handlers are set up in main.dart
- Payload structure should follow the format shown above
- Data models already have the necessary status fields
- Controllers need to be enhanced to send notifications
