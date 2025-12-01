import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/screens/channel/channel_list_screen.dart';
import 'package:jewtubefirestore/screens/channel/open_channel_screen.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'subscription_screen.dart';

class SubscriptionNavigator extends StatefulWidget {
  const SubscriptionNavigator({Key? key}) : super(key: key);

  @override
  State<SubscriptionNavigator> createState() => _SubscriptionNavigatorState();
}

class _SubscriptionNavigatorState extends State<SubscriptionNavigator> {
  @override
  Widget build(BuildContext context) {
    return Navigator(
      onGenerateRoute: (RouteSettings settings) {
        return MaterialPageRoute(
          settings: settings,
          builder: (BuildContext context) {
            switch (settings.name) {
              case '/':
                return SubscriptionScreen();
              case ChannelListScreenRoute:
                return ChannelListScreen();

              case OpenChannelRoute:
                {
                  final Map<String, dynamic> args = settings.arguments as Map<String, dynamic>? ?? <String, dynamic>{};
                  final channel = args['channel'] as Channel;
                  final isFromHome = args['isFromHome'] as bool;

                  return OpenChannelScreen(channel: channel, isFromHome: isFromHome);
                }

              default:
                return SubscriptionScreen();
            }
          },
        );
      },
    );
  }
}
