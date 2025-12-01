import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/screens/channel/open_channel_screen.dart';
import 'package:jewtubefirestore/screens/home/home.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';

class HomeNavigator extends StatefulWidget {
  final RouteSettings? routeSettings;
  const HomeNavigator({this.routeSettings});

  @override
  State<HomeNavigator> createState() => _HomeNavigatorState();
}

class _HomeNavigatorState extends State<HomeNavigator> {
  final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

  @override
  Widget build(BuildContext context) {
    return Navigator(
      key: navigatorKey,
      onGenerateRoute: (RouteSettings settings) {
        if (widget.routeSettings != null) {
          settings = widget.routeSettings!;
        }
        debugPrint("HomeNavigator: ${settings.name}");
        debugPrint("routeSettings: ${widget.routeSettings?.name}");

        return MaterialPageRoute(
          settings: settings,
          builder: (BuildContext context) {
            switch (settings.name) {
              case '/':
                return HomeScreen();
              case OpenChannelRoute:
                {
                  final Map<String, dynamic> args = settings.arguments as Map<String, dynamic>? ?? <String, dynamic>{};
                  final channel = args['channel'] as Channel;
                  final isFromHome = args['isFromHome'] as bool;

                  return OpenChannelScreen(channel: channel, isFromHome: isFromHome);
                }
              default:
                return HomeScreen();
            }
          },
        );

        // return MaterialPageRoute(
        //   settings: widget.routeSettings ?? settings,
        //   builder: (BuildContext context) {
        //     switch (widget.routeSettings?.name ?? settings.name) {
        //       case '/':
        //         return HomeScreen();
        //       case OpenChannelRoute:
        //         {
        //           final channel = widget.routeSettings != null
        //               ? widget.routeSettings!.arguments as Channel
        //               : settings.arguments as Channel;
        //           return OpenChannelScreen(channel: channel);
        //         }
        //       default:
        //         return HomeScreen();
        //     }
        //   },
        // );
      },
    );
  }
}
