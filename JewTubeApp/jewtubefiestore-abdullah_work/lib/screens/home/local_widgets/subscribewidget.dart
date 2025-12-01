import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:jewtubefirestore/widgets/loginalertdialog.dart';
import 'package:provider/provider.dart';

/// Callback function type for subscriber count updates
typedef OnSubscriberCountChanged = void Function(int newCount);

class SubscribeWidget extends StatefulWidget {
  final String channelID;
  final OnSubscriberCountChanged? onSubscriberCountChanged;

  SubscribeWidget({
    required this.channelID,
    this.onSubscriberCountChanged,
  });

  @override
  _SubscribeWidgetState createState() => _SubscribeWidgetState();
}

class _SubscribeWidgetState extends State<SubscribeWidget> {
  bool subscriptionstatus = false;
  bool _isProcessing = false;
  late AppUser appUser;
  final IChannelRepository _channelRepository = locator<IChannelRepository>();

  @override
  Widget build(BuildContext context) {
    return Consumer<AppUser>(
      builder: (_, appUser, __) {
        this.appUser = appUser;

        // Determine if the user is subscribed
        if (AppData.isSignedIn) {
          subscriptionstatus = appUser.subscribedTo.contains(widget.channelID);
        }

        // Define styles based on subscription status
        final themeProvider = Provider.of<ThemeProviderViewModel>(context);

        // YouTube-style design: Red CTA for subscribe, neutral gray for subscribed
        final buttonColor = subscriptionstatus
            ? (themeProvider.isDarkMode ? Colors.grey[800]! : Colors.grey[200]!)  // Subscribed: Neutral gray
            : Color(0xFFE93628);  // Not subscribed: Brand red (strong CTA)

        final textColor = subscriptionstatus
            ? (themeProvider.isDarkMode ? Colors.white : Colors.black)  // Subscribed: Theme text
            : Colors.white;  // Not subscribed: White on red

        final borderColor = subscriptionstatus
            ? (themeProvider.isDarkMode ? Colors.grey[700]! : Colors.grey[400]!)  // Subscribed: Subtle border
            : Color(0xFFE93628);  // Not subscribed: Red border matches background

        return OutlinedButton(
          onPressed: _isProcessing ? null : onSubscribeTap,
          style: OutlinedButton.styleFrom(
            backgroundColor: buttonColor, // Background color
            side: BorderSide(color: borderColor, width: 2), // Outline color and thickness
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(25), // Rounded corners for a modern look
            ),
            padding: EdgeInsets.fromLTRB(15, 10, 15, 10), // Padding for a better feel
          ),
          child: Text(
            subscriptionstatus ? "Subscribed" : "Subscribe",
            style: TextStyle(
              color: textColor, // Text color based on subscription status
              fontSize: 13,
              fontWeight: FontWeight.w500, // Slightly bold text for readability
            ),
          ),
        );
      },
    );
  }

  Future<void> onSubscribeTap() async {
    if (AppData.isSignedIn) {
      // Prevent double-taps while processing
      if (_isProcessing) return;

      setState(() {
        _isProcessing = true;
      });

      // Optimistic update: Update UI immediately
      appUser.toggleSubscribedList(widget.channelID);

      // Make API call in background (no await for immediate UI response)
      _channelRepository.toggleSubscription(widget.channelID).then((response) {
        // API succeeded - update subscriber count
        if (widget.onSubscriberCountChanged != null) {
          widget.onSubscriberCountChanged!(response.subscriberCount);
        }

        setState(() {
          _isProcessing = false;
        });
      }).catchError((e) {
        // API failed - revert the optimistic update
        appUser.toggleSubscribedList(widget.channelID);

        // Show error message to user
        Methods.showToast(
          message: 'Failed to update subscription. Please try again.',
        );

        print('Subscription error: $e');

        setState(() {
          _isProcessing = false;
        });
      });
    } else {
      showDialog(
        context: context,
        builder: (context) {
          return EnableSubscriptionDialogBox(
            onLoginClick: () {
              print('login');
              Navigator.pop(context);
              locator<NavigationService>().navigateTo(LoginRoute);
            },
          );
        },
      );
    }
  }
}
