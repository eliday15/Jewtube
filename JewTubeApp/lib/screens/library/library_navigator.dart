import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:provider/provider.dart';

import 'library_page.dart';
import 'my_download_screenview.dart';
import 'recent_watch_history_screen.dart';

class LibraryNavigator extends StatefulWidget {
  const LibraryNavigator({Key? key}) : super(key: key);

  @override
  State<LibraryNavigator> createState() => _LibraryNavigatorState();
}

class _LibraryNavigatorState extends State<LibraryNavigator> {
  @override
  Widget build(BuildContext context) {
    return Navigator(
      onGenerateRoute: (RouteSettings settings) {
        return MaterialPageRoute(
          settings: settings,
          builder: (BuildContext context) {
            switch (settings.name) {
              case '/':
                {
                  var downloadProvider =
                      Provider.of<DownloadViewModel>(context, listen: false);
                  // Defer setState call until after build phase completes
                  WidgetsBinding.instance.addPostFrameCallback((_) {
                    downloadProvider.loadDownloadedFilesList();
                  });
                  return LibraryPage();
                }
              case RecenWatchHistoryRoute:
                return RecentWatchHistoryScreen();

              case MyDownloadScreenRoute:
                return MyDownloadScreen();

              default:
                {
                  var downloadProvider =
                      Provider.of<DownloadViewModel>(context, listen: false);
                  // Defer setState call until after build phase completes
                  WidgetsBinding.instance.addPostFrameCallback((_) {
                    downloadProvider.loadDownloadedFilesList();
                  });
                  return LibraryPage();
                }
            }
          },
        );
      },
    );
  }
}
