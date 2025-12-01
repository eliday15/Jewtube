import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/firebase_auth_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/screens/ads/ads_screen.dart';
import 'package:jewtubefirestore/screens/channel_owner/my_channel_screen.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/newchanneldialog.dart';
import 'package:jewtubefirestore/widgets/change_theme_button_widget.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

class SettingScreen extends StatefulWidget {
  SettingScreen({Key? key}) : super(key: key);

  @override
  State<SettingScreen> createState() => _SettingScreenState();
}

class _SettingScreenState extends State<SettingScreen> {
  static final scaffoldKey = GlobalKey<ScaffoldState>();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      key: scaffoldKey,
      body: Consumer<AppUser>(builder: (_, userModel, __) {
        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 0.0),
          child: SingleChildScrollView(
            child: Consumer<ChannelOwnerViewModel>(
                builder: (_, channelOwnerViewmodel, __) {
                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      IconButton(
                        icon: Icon(
                          Icons.close,
                          size: 30.0,
                          color: Theme.of(context).hintColor,
                        ),
                        onPressed: () => Navigator.pop(context),
                      ),

                      ListTile(
                        leading: Icon(Icons.video_collection),
                        title: Text(S.of(context).my_channel),
                        onTap: () async {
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
                        },
                        trailing: Icon(Icons.keyboard_arrow_right),
                      ),

                      if (channelOwnerViewmodel.ownerChannel == null)
                        ListTile(
                          leading: Icon(Icons.video_collection),
                          title: Text(S.of(context).create_channel),
                          onTap: () {
                            if (channelOwnerViewmodel.ownerChannel != null) return;
                            Provider.of<FilePickerViewModel>(context, listen: false)
                                .clearFilePickItem();
                            showDialog(
                              context: context,
                              builder: (context) => CreateNewChannelDialogBox(),
                            );
                          },
                          trailing: Icon(Icons.keyboard_arrow_right),
                        ),

                      /// Video Language Tile
                      Consumer<HomeViewModel>(builder: (context, model, child) {
                        return Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            ListTile(
                              leading: Icon(Icons.grid_view_sharp),
                              title: Text(S.of(context).video_language),
                              trailing: GestureDetector(
                                child: (model.isFilterDropDownOpen)
                                    ? Icon(Icons.keyboard_arrow_up)
                                    : Icon(Icons.keyboard_arrow_down),
                              ),
                              onTap: () {
                                model.isFilterDropDownOpen =
                                !model.isFilterDropDownOpen;
                                model.notifyListeners();
                              },
                            ),
                            if (model.isFilterDropDownOpen)
                              SizedBox(height: 10),
                            if (model.isFilterDropDownOpen)
                              languagesFilterListView(model),
                            if (model.isFilterDropDownOpen) SizedBox(height: 10)
                          ],
                        );
                      }),
                      ListTile(
                        leading: Icon(
                          Provider.of<ThemeProviderViewModel>(context).isDarkMode
                              ? Icons.dark_mode
                              : Icons.light_mode,
                        ),
                        title: Text(S.of(context).change_theme),
                        trailing: ChangeThemeButtonWidget(),
                      ),

                      /// If user is admin then show "Ads" Tile
                      AppData.isAdmin
                          ? ListTile(
                        leading: Icon(Icons.branding_watermark),
                        title: Text(S.of(context).ads),
                        onTap: () async =>
                            navigateTo(context, page: AllAdsScreen()),
                      )
                          : SizedBox(),
                      ListTile(
                        leading: Icon(Icons.delete),
                        title: Text(S.of(context).delete_account),
                        onTap: () {
                          debugPrint('delete account');
                          showDialog(
                            context: context,
                            builder: (_) => CustomAlertDialog(
                              title: 'Delete account?',
                              content:
                              'Are you sure you want to delete your account?',
                              onConfirmClick: () async {
                                // TODO: Delete account via API
                                // await _userRepository.deleteAccount(userId);
                                debugPrint('Account deletion not yet implemented');

                                // For now, just logout via Firebase Auth
                                final firebaseAuth = context.read<FirebaseAuthViewModel>();
                                await firebaseAuth.signOut();

                                locator<NavigationService>().navigateAndReplaceTo(
                                    LoginRoute,
                                    arguments: true);
                              },
                            ),
                          );
                        },
                      ),
                      ListTile(
                        leading: Icon(Icons.logout),
                        title: Text(S.of(context).sign_out),
                        onTap: () async {
                          debugPrint('sign out');

                          final authService = Provider.of<FirebaseAuthViewModel>(
                              context,
                              listen: false);
                          await authService.signOut();
                          AppData.isSignedIn = false;
                          AppData.isAdmin = false;
                          //clear channel data
                          Provider.of<SubscriptionViewModel>(context, listen: false)
                              .clearSubscribedChannelsData();
                          //move to logout screen
                          locator<NavigationService>()
                              .navigateAndReplaceTo(LoginRoute, arguments: true);
                        },
                      ),
                    ],
                  );
                }),
          ),
        );
      }),
    );
  }

  languagesFilterListView(HomeViewModel model) {
    var themeProvider = Provider.of<ThemeProviderViewModel>(context);
    var selectedLanguages = SharedPreferencesService.instance.languageFilter;

    return Container(
      height: 30,
      margin: const EdgeInsets.only(left: 8, right: 8),
      child: ListView.builder(
        itemCount: AppData.listOfLanguagesHomePage.length,
        scrollDirection: Axis.horizontal,
        shrinkWrap: true,
        itemBuilder: (_, index) {
          bool isSelectedView = selectedLanguages.contains(AppData.listOfLanguagesHomePage[index]);
          return Padding(
            padding: const EdgeInsets.only(left: 10, right: 10),
            child: GestureDetector(
              onTap: () {
                debugPrint("Index: $index");
                debugPrint("AppData.listOfLanguagesHomePage[index]: " +
                    AppData.listOfLanguagesHomePage[index]);

                if (AppData.listOfLanguagesHomePage[index] == 'All') {
                  if (isSelectedView) {
                    selectedLanguages.clear();
                  } else {
                    selectedLanguages = ['All'];
                  }
                } else {
                  if (selectedLanguages.contains('All')) {
                    selectedLanguages.remove('All');
                  }

                  if (isSelectedView) {
                    selectedLanguages.remove(AppData.listOfLanguagesHomePage[index]);
                  } else {
                    selectedLanguages.add(AppData.listOfLanguagesHomePage[index]);
                  }

                  if (selectedLanguages.isEmpty) {
                    selectedLanguages.add('All');
                  }
                }

                if (selectedLanguages.isEmpty) {
                  selectedLanguages.add('All');
                }

                SharedPreferencesService.instance.languageFilter = selectedLanguages;

                // Load videos of selected languages
                model.loadVideos(
                  clearCachedData: true,
                  category: model.selectedCategory,
                  context: context,
                );
                setState(() {}); // Refresh the UI
              },
              child: Container(
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(10),
                  color: themeProvider.isDarkMode
                      ? isSelectedView
                      ? Theme.of(context).colorScheme.secondary
                      : Theme.of(context).colorScheme.background
                      : isSelectedView
                      ? Colors.black.withOpacity(0.6)
                      : MyColors.lightGreyColor,
                ),
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 8.0, vertical: 4.0),
                    child: Text(
                      AppData.listOfLanguagesHomePage[index],
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                        color: themeProvider.isDarkMode
                            ? isSelectedView
                            ? Colors.black
                            : Colors.white
                            : isSelectedView
                            ? Colors.white
                            : Colors.black,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
