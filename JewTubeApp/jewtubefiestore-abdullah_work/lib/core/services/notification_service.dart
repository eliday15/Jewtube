import 'dart:io';
import 'package:awesome_notifications/awesome_notifications.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';

// Static method for background notification handling
@pragma("vm:entry-point")
Future<void> onActionReceivedMethod(ReceivedAction receivedAction) async {
  // Handle notification action in background
  debugPrint('Background Notification Action: ${receivedAction.toMap()}');
  
  var videoID = receivedAction.payload?['videoID'];
  if (videoID != null) {
    debugPrint("Background videoID: $videoID");
    // Store the action to handle when app opens
    // You can use shared preferences or a database to store this
  }
}

// Static method for when notification is created
@pragma("vm:entry-point")
Future<void> onNotificationCreatedMethod(ReceivedNotification receivedNotification) async {
  debugPrint('Notification created: ${receivedNotification.toMap()}');
}

// Static method for when notification is displayed
@pragma("vm:entry-point")
Future<void> onNotificationDisplayedMethod(ReceivedNotification receivedNotification) async {
  debugPrint('Notification displayed: ${receivedNotification.toMap()}');
}

// Static method for when notification is dismissed
@pragma("vm:entry-point")
Future<void> onDismissActionReceivedMethod(ReceivedAction receivedAction) async {
  debugPrint('Notification dismissed: ${receivedAction.toMap()}');
}

class NotificationService {
  // FCM Messaging
  late FirebaseMessaging messaging;

  // Notification lib
  AwesomeNotifications awesomeNotifications = AwesomeNotifications();

  /// this function will initialize firebase and fcm instance
  Future<void> initFcm() async {
    try {
      // initialize fcm and firebase core (already done in main.dart)
      messaging = FirebaseMessaging.instance;

      await setupToken();

      // notification settings handler
      await _setupFcmNotificationSettings();

      // background and foreground handlers
      FirebaseMessaging.onMessage.listen(_fcmForegroundHandler);
      // Background handler for FCM messages
      FirebaseMessaging.onBackgroundMessage(_fcmBackgroundHandler);
    } catch (error) {
      print(error);
    }
  }

  Future<void> saveTokenToDatabase(String token) async {
    // Assume user is logged in for this example
    String? userId = FirebaseAuth.instance.currentUser?.uid;
    debugPrint("UserID: $userId");

    if (userId != null) {
      // TODO: Save FCM token via API
      // await userRepository.saveFcmToken(userId, token);
      debugPrint("FCM Token saved for user: $userId");
    }
  }

  Future<void> setupToken() async {
    // Get the token each time the application loads
    String? token = await FirebaseMessaging.instance.getToken();
    debugPrint("token: $token");
    // Save the initial token to the database
    await saveTokenToDatabase(token!);

    // Any time the token refreshes, store this in the database too.
    FirebaseMessaging.instance.onTokenRefresh.listen(saveTokenToDatabase);
  }

  ///handle fcm notification settings (sound,badge..etc)
  Future<void> _setupFcmNotificationSettings() async {
    //show notification with sound and badge
    messaging.setForegroundNotificationPresentationOptions(
        alert: true, sound: true, badge: true);

    //NotificationSettings settings
    await messaging.requestPermission();
  }

  /// generate and save fcm token if its not already generated (generate only for 1 time)
  // static Future<void> _generateFcmToken() async {
  //   try {
  //     var token = await messaging.getToken();
  //     if (token != null) {
  //       print(token.toString());
  //       // _sendFcmTokenToServer(token);
  //     } else {
  //       // retry generating token
  //       await Future.delayed(const Duration(seconds: 5));
  //       _generateFcmToken();
  //     }
  //   } catch (error) {
  //     print(error);
  //   }
  // }

  // /// this method will be triggered when the app generate fcm
  // /// token successfully
  // static _sendFcmTokenToServer(String token) async {
  //   final _user = FirebaseAuth.instance.currentUser;
  //   if (FirebaseAuth.instance.currentUser?.uid != null) {
  //     FirebaseFirestore.instance
  //         .collection('users')
  //         .doc(_user?.uid)
  //         .set({'fm_token': await FirebaseMessaging.instance.getToken()}, SetOptions(merge: true));
  //   }
  // }

  ///handle fcm notification when app is closed/terminated
  Future<void> _fcmBackgroundHandler(RemoteMessage message) async {
    debugPrint("_fcmBackgroundHandler");
    print(message.toMap());
    _showNotification(
      id: 1,
      title: message.notification?.title ?? 'Gaya',
      body: message.notification?.body ?? 'Gaya Notification Alert',
      payload: message.data['payload'],
    );
  }

  // static isIos() {}
  //handle fcm notification when app is open
  Future<void> _fcmForegroundHandler(RemoteMessage message) async {
    debugPrint('_fcmForegroundHandler');
    print("message: " + message.toMap().toString());

    if (Platform.isIOS == false) {
      _showNotification(
        id: 1,
        title:
            message.data["title"] ?? message.notification?.title ?? "JewTube",
        body: message.data["body"] ??
            message.notification?.body ??
            'jewtube Notification Alert',
        payload: message.data['payload'],
      );
    }
  }

  //display notification for user with sound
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
        // AwesomeNotifications().requestPermissionToSendNotifications();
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
        // u can show notification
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
          // content: NotificationContent(
          //     id: DateTime.now().millisecondsSinceEpoch ~/ 1000,
          //     title: title,
          //     color: kprimaryColor,
          //     // displayOnBackground: true,
          //     displayOnForeground: true,
          //     // locked: true,
          //     body: body,
          //     channelKey: channelKey ?? NotificationChannels.generalChannelKey,
          //     showWhen: true,
          //     // Hide/show the time elapsed since notification was displayed
          //     payload: payload,
          //     // data of the notification (it will be used when user clicks on notification)
          //     notificationLayout: NotificationLayout.BigText,
          //     // notification shape (message,media player..etc) For ex => NotificationLayout.Messaging
          //     autoDismissible: false,
          //     // dismiss notification when user clicks on it
          //     summary: summary,
          //     // for ex: New message (it will be shown on status bar before notificaiton shows up)
          //     largeIcon: largeIcon // image of sender for ex (when someone send you message his image will be shown)
          //     ),
        );
      }
    });
  }

}

class NotificationChannels {
  // chat channel (for messages only)
  static String get chatChannelKey => "gaya_chat_channel";

  static String get chatChannelName => "Gaya Chat Channel";

  static String get chatChannelDescription =>
      "Notification channel for chat notifications";

  // general channel (for all other notifications)
  static String get generalChannelKey => "gaya_general_channel";

  static String get generalChannelName => "Gaya General Channel";

  static String get generalChannelDescription =>
      "Notification channel for general notifications";
}
