import 'package:flutter/material.dart';
import 'package:fluttericon/font_awesome5_icons.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/screens/channel_owner/review_channel_list_admin_control_screen.dart';
import 'package:jewtubefirestore/screens/channel_owner/review_videos_list_admin_screen.dart';
import 'package:jewtubefirestore/screens/report/report_list_screen.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/new_ad_dialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/new_category_dialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/newchanneldialog.dart';
import 'package:provider/provider.dart';

import '../../../generated/l10n.dart';
import '../../channel_owner/review_comments_list_admin_screen.dart';

class MyDrawer extends StatelessWidget {
  final dividerColor = Colors.grey;

  const MyDrawer({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    AppUser user = Provider.of<AppUser>(context);
    // Check admin status from AppUser provider (reactive) instead of static AppData
    bool isAdmin = user.isAdmin ?? AppData.isAdmin;

    // Debug logging
    print('🔍 DrawerWidget build:');
    print('   user.isAdmin: ${user.isAdmin}');
    print('   AppData.isAdmin: ${AppData.isAdmin}');
    print('   Final isAdmin: $isAdmin');
    print('   user.email: ${user.email}');

    return isAdmin
        ? Drawer(
            child: ListView(
              children: <Widget>[
                SizedBox(height: 16),
                Center(child: Icon(Icons.person, size: 70)),
                SizedBox(height: 20),
                Center(
                  child: Text(
                    user.firstname ?? '',
                    style: TextStyle(fontWeight: FontWeight.bold, fontSize: 20),
                  ),
                ),
                SizedBox(height: 20),
                Divider(thickness: 2, color: dividerColor),
                ListTile(
                  onTap: () {
                    //first clear filepicker data
                    Provider.of<FilePickerViewModel>(context, listen: false)
                        .clearFilePickItem();
                    showDialog(
                      context: context,
                      builder: (context) => CreateNewChannelDialogBox(),
                    );
                  },
                  leading: Icon(FontAwesome5.plus_circle),
                  title: Text(S.of(context).add_a_new_channel),
                ),
                ListTile(
                  onTap: () {
                    Provider.of<FilePickerViewModel>(context, listen: false)
                        .clearFilePickItem();
                    showDialog(
                      context: context,
                      builder: (context) => CreateNewCategoryDialogBox(),
                    );
                  },
                  leading: Icon(FontAwesome5.plus_circle),
                  title: Text(S.of(context).add_a_new_category),
                ),
                ListTile(
                  onTap: () {
                    Provider.of<FilePickerViewModel>(context, listen: false)
                        .clearFilePickItem();
                    showDialog(
                      context: context,
                      builder: (context) => CreateNewBannerDialogBox(),
                    );
                  },
                  leading: Icon(FontAwesome5.plus_circle),
                  title: Text(S.of(context).add_new_ad_banner),
                ),
                Divider(thickness: 2, color: dividerColor),
                // Review Channels
                ListTile(
                  onTap: () =>
                      navigateTo(context, page: ReviewChannelListAdminScreen()),
                  title: Text(S.of(context).review_channels),
                  trailing: Icon(Icons.arrow_forward),
                ),
                ListTile(
                  onTap: () =>
                      navigateTo(context, page: ReviewVideosAdminScreen()),
                  title: Text(S.of(context).review_videos),
                  trailing: Icon(Icons.arrow_forward),
                ),
                ListTile(
                  onTap: () => navigateTo(context, page: ReviewCommentsListAdminScreen()),
                  title: Text(S.of(context).review_comments),
                  trailing: Icon(Icons.arrow_forward),
                ),
                ListTile(
                  onTap: () => navigateTo(context, page: ReportListScreen()),
                  title: Text(S.of(context).reported_videos),
                  trailing: Icon(Icons.arrow_forward),
                ),
              ],
            ),
          )
        : Container(width: 0.0, height: 0.0);
  }
}
