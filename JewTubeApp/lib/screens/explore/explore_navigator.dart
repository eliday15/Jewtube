import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/screens/channel/channel_list_screen.dart';
import 'package:jewtubefirestore/screens/channel/open_channel_screen.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';

import 'explore_screen.dart';
import 'single_category_all_videos_screen.dart';

class ExploreNavigator extends StatefulWidget {
  const ExploreNavigator({Key? key}) : super(key: key);

  @override
  State<ExploreNavigator> createState() => _ExploreNavigatorState();
}

class _ExploreNavigatorState extends State<ExploreNavigator> {
  final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

  @override
  Widget build(BuildContext context) {
    // Only print on first build
    // print("ExploreNavigator");

    return Navigator(
      key: navigatorKey,
      onGenerateRoute: (RouteSettings settings) {
        return MaterialPageRoute(
          settings: settings,
          builder: (BuildContext context) {
            switch (settings.name) {
              case '/':
                return ExploreScreen();
              case ChannelListScreenRoute:
                return ChannelListScreen();
              case OpenChannelRoute:
                {
                  debugPrint("OpenChannelRoute");
                  final Map<String, dynamic> args =
                      settings.arguments as Map<String, dynamic>? ??
                          <String, dynamic>{};
                  final channel = args['channel'] as Channel;
                  final isFromHome = args['isFromHome'] as bool;

                  return OpenChannelScreen(channel: channel, isFromHome: isFromHome);
                }

              case SingleCategoryVideoRoute:
                {
                  var navigationInfo = settings.arguments as List<Object?>;
                  var isCategorySelected = navigationInfo[0] as bool;
                  var categoryName = navigationInfo[1] as String?;
                  var videosType = navigationInfo[2] as String?;

                  // debugPrint("isCategorySelected: $isCategorySelected");
                  // debugPrint("categoryName: $categoryName");
                  // debugPrint("videosType: $videosType");

                  return SingleCategoryVideosScreen(
                    isCategorySelected: isCategorySelected,
                    categoryName: categoryName,
                    videosType: videosType,
                  );
                }

              default:
                return ExploreScreen();
            }
          },
        );
      },
    );
  }
}
