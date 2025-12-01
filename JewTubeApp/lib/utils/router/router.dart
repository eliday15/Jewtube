import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/screens/adminscreens/addvideo/addvideoscreen.dart';
import 'package:jewtubefirestore/screens/auth/auth_widget.dart';
import 'package:jewtubefirestore/screens/auth/signin.dart';
import 'package:jewtubefirestore/screens/auth/signup.dart';
import 'package:jewtubefirestore/screens/bottomnavbar/bottomnavigationbar.dart';
import 'package:jewtubefirestore/screens/home/home_navigator.dart';
import 'package:jewtubefirestore/screens/searchpage/searchpage.dart';
import 'package:jewtubefirestore/screens/setting/settingscreen.dart';
import 'package:jewtubefirestore/testings/dynamic_links_testing/product_page.dart';
import 'package:jewtubefirestore/utils/extensions/string_extension.dart';
import '../../screens/courses/courses_screen.dart';
import 'routing_names.dart';

Route<dynamic> generateRoute(RouteSettings settings) {
  var routingData = settings.name!.getRoutingData;
  final args = settings.arguments;
  print('routingData: ' + routingData.route.toString());

  switch (routingData.route) {
    case LoginRoute:
      var disableBackButton = settings.arguments as bool?;
      return _getPageRoute(
          SignInPage(disableBackButton: disableBackButton ?? false), settings);
    case SignupRoute:
      return _getPageRoute(SignUpScreen(), settings);
    case AuthRoute:
      return _getPageRoute(AuthWidget(), settings);
    case MyBottomNavBarRoute:
      return _getPageRoute(
        MyBottomNavBarPage(
          selectedIndex: settings.arguments is int ? settings.arguments as int : 0,
        ),
        settings,
      );
    case AddVideoScreenRoute:
      var channel = settings.arguments as Channel;
      return _getPageRoute(AddVideoScreen(channel), settings);
    case SearchScreenRoute:
      return _getPageRoute(SearchPage(), settings);
    case SettingScreenRoute:
      return _getPageRoute(SettingScreen(), settings);
    case OpenChannelRoute:
      {
        return _getPageRoute(HomeNavigator(routeSettings: settings), settings);
      }

    case "/videopage":
      if (args is Map) {
        return CupertinoPageRoute(builder: (_) {
          return VideoPage(videoId: args["videoId"]);
        });
      }
      return _getPageRoute(SearchPage(), settings);

    case CoursesScreenRoute:
      return _getPageRoute(CoursesScreen(), settings);
    // =================== til here the dynamic testing =================== \\
    default:
      return _getPageRoute(
        MyBottomNavBarPage(
          selectedIndex: settings.arguments is int ? settings.arguments as int : 0,
        ),
        settings,
      );
  }
}

PageRoute _getPageRoute(Widget child, RouteSettings settings) {
  return _FadeRoute(child: child, routeName: settings.name);
}

class _FadeRoute extends PageRouteBuilder {
  final Widget child;
  final String? routeName;
  _FadeRoute({
    required this.child,
    this.routeName,
  }) : super(
          settings: RouteSettings(name: routeName),
          pageBuilder: (
            BuildContext context,
            Animation<double> animation,
            Animation<double> secondaryAnimation,
          ) =>
              child,
          transitionsBuilder: (
            BuildContext context,
            Animation<double> animation,
            Animation<double> secondaryAnimation,
            Widget child,
          ) =>
              FadeTransition(
            opacity: animation,
            child: child,
          ),
        );
}

navigateTo(context, {required Widget page}) {
  Navigator.push(context, MaterialPageRoute(builder: (_) => page));
}

navigateWithCupertinoRoute(context, {required Widget page}) {
  Navigator.of(context).push(
    CupertinoPageRoute(fullscreenDialog: true, builder: (context) => page),
  );
}

//   Navigator.push(
//     context,
//     PageRouteBuilder(
//       pageBuilder: (_, __, ___) => Page2(),
//       transitionDuration: Duration(seconds: 2),
//       transitionsBuilder: (_, a, __, c) => FadeTransition(opacity: a, child: c),
//     ),
//   );
// }
// class MyCustomRoute<T> extends MaterialPageRoute<T> {
//   MyCustomRoute({required WidgetBuilder builder}) : super(builder: builder);
//   @override
//   Widget buildTransitions(BuildContext context, Animation<double> animation,
//       Animation<double> secondaryAnimation, Widget child) {
//     return new (opacity: animation, child: child);
//   }
// }
