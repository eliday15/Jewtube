import 'package:flutter/material.dart';
import 'package:flutter_spinkit/flutter_spinkit.dart';
import 'package:fluttericon/font_awesome5_icons.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/screens/searchpage/searchpage.dart';
import 'package:jewtubefirestore/screens/setting/settingscreen.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:provider/provider.dart';

import '../../core/model/user.dart';
import '../../core/viewmodels/channel/channel_owner_view_model.dart';
import '../../screens/channel_owner/my_channel_screen.dart';
import '../methods.dart';

const kAppBarElevation = 0.4;

const int imageCacheWidth = 90;
const int imageCacheHeight = 90;

const double BOTTOM_PADDING_PIP = 16;
const double VIDEO_HEIGHT_PIP = 200;
const double VIDEO_TITLE_HEIGHT_PIP = 70;

const spinkitcircle = SpinKitCircle(color: MyColors.primaryColor, size: 50.0);

const double playerMinHeight = 105.0;

PreferredSizeWidget? homeAppBar(BuildContext context, scaffoldKey) {
  return PreferredSize(
    preferredSize: Size.fromHeight(kToolbarHeight),
    child: Consumer<NavBarViewModel>(
      builder: (_, model, __) {
        return model.isFloatingButtonVisible
            ? AppBar(
                iconTheme: IconThemeData(
                    color: const Color.fromRGBO(255, 255, 255, 1)),
                backgroundColor: Theme.of(context).scaffoldBackgroundColor,
                // surfaceTintColor: Theme.of(context).scaffoldBackgroundColor,
                automaticallyImplyLeading: AppData.isAdmin,
                elevation: 0.5,
                title: Text(
                  "JewTube",
                  style: TextStyle(
                    color: Theme.of(context).secondaryHeaderColor,
                  ),
                ),
                leading: AppData.isAdmin
                    ? IconButton(
                        icon: Icon(
                          FontAwesome5.bars,
                          // color: Theme.of(context).buttonColor,
                          color: Theme.of(context).colorScheme.secondary,
                        ),
                        onPressed: () => scaffoldKey.currentState!.openDrawer(),
                      )
                    : null,
                actions: actionWidgetList(context),
              )
            : SizedBox.shrink();
      },
    ),
  );
}

List<Widget> actionWidgetList(BuildContext context) {
  return [
    IconButton(
      icon: Icon(Icons.search,
          // color: Theme.of(context).buttonColor,
          color: Theme.of(context).colorScheme.secondary),
      onPressed: () => navigateWithCupertinoRoute(context, page: SearchPage()),
    ),
    IconButton(
      icon: Icon(Icons.video_collection, color: Theme.of(context).colorScheme.secondary),
      onPressed: () async {
        final user = Provider.of<AppUser>(context, listen: false);
        final channelOwnerModel =
        await Provider.of<ChannelOwnerViewModel>(context,
            listen: false)
            .loadUserChannel(user);
        if (channelOwnerModel != null) {
          navigateTo(
            context,
            page: MyChannelScreen(
                user: user, requestChannelData: false),
          );
        } else {
          Methods.showSnackbar(
            context,
            message:
            "You didn't have a channel, Create channel first",
          );
        }
      }
    ),
    IconButton(
      icon: Icon(Icons.settings_sharp,
          // color: Theme.of(context).buttonColor,
          color: Theme.of(context).colorScheme.secondary),
      onPressed: () =>
          navigateWithCupertinoRoute(context, page: SettingScreen()),
    )
  ];
}
