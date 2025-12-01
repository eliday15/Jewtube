import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:jewtubefirestore/screens/new_video_player/advance_player_view.dart';
import 'package:provider/provider.dart';
import 'package:connectivity_plus/connectivity_plus.dart';

import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';

import 'package:jewtubefirestore/screens/channel_owner/add_channel.dart';
import 'package:jewtubefirestore/screens/explore/explore_navigator.dart';
import 'package:jewtubefirestore/screens/home/home_navigator.dart';
import 'package:jewtubefirestore/screens/library/library_navigator.dart';
import 'package:jewtubefirestore/screens/subscription/subscription_navigator.dart';

import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/my_channel_dialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/selectchanneldialog.dart';

import '../video_player_2/player/player_container.dart';
import '../video_player_2/player/player_controller.dart';
import 'local_widgets/bottonnavbarwidget.dart';

class MyBottomNavBarPage extends StatefulWidget {
  final int selectedIndex;
  const MyBottomNavBarPage({this.selectedIndex = 0, Key? key}) : super(key: key);

  @override
  State<MyBottomNavBarPage> createState() => _MyBottomNavBarPageState();
}

class _MyBottomNavBarPageState extends State<MyBottomNavBarPage> {
  late int selectedIndex;
  late ConnectivityResult connectionStatus;
  final Connectivity connectivity = Connectivity();
  late StreamSubscription<List<ConnectivityResult>> _connectivitySubscription;

  @override
  void initState() {
    super.initState();
    selectedIndex = widget.selectedIndex;
    connectionStatus = ConnectivityResult.none;
    initConnectivity();
    _connectivitySubscription =
        connectivity.onConnectivityChanged.listen(_updateConnectionStatus);
  }

  @override
  void dispose() {
    _connectivitySubscription.cancel();
    super.dispose();
  }

  Future<void> initConnectivity() async {
    try {
      final result = await connectivity.checkConnectivity();
      if (!mounted) return;
      _updateConnectionStatus(result);
    } on PlatformException catch (e) {
      debugPrint("Couldn't check connectivity status: $e");
    }
  }

  void _updateConnectionStatus(List<ConnectivityResult> results) {
    setState(() {
      connectionStatus = results.isNotEmpty ? results.first : ConnectivityResult.none;
    });
  }

  Future<void> pickFileAndNavigateToVideoUploadUI({Channel? channel}) async {
    final channelOwnerVM = context.read<ChannelOwnerViewModel>();
    channelOwnerVM.newUploadToChannel(context, channel: channel);
  }

  void _onItemTapped(int index) {
    if (index != 2) {
      setState(() => selectedIndex = index);
    } else {
      Methods.showAlertDialog(
        context: context,
        dialog: AppData.isAdmin
            ? SelectChannelDialogBox(onChannelSelection: onChannelSelect)
            : MyChannelDialogBox(onChannelSelection: onChannelSelect),
      );
    }
  }

  void onChannelSelect(Channel channel) async {
    await pickFileAndNavigateToVideoUploadUI(channel: channel);
    Navigator.of(context, rootNavigator: true).pop();
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      color: Theme.of(context).scaffoldBackgroundColor,
      child: SafeArea(
        bottom: false,
        child: Scaffold(
          resizeToAvoidBottomInset: false,
          bottomNavigationBar: BottomNavBarWidget(
            selectedIndex: selectedIndex,
            onItemTap: _onItemTapped,
          ),
          body: Stack(
            children: [
              IndexedStack(
                index: selectedIndex,
                children: [
                  const HomeNavigator(),
                  ExploreNavigator(),
                  AddChannelScreen(),
                  SubscriptionNavigator(),
                  LibraryNavigator(),
                ],
              ),

              /// 🚀 Video Player: Only visible when there's a current video
              Consumer<PlayerController>(
                builder: (context, player, _) {
                  return player.hasVideo
                      //? AdvancePlayerView()
                      ? const PlayerContainerWrapper() // your new mini/max player
                      : const SizedBox.shrink();
                },
              ),

              /// 📶 Connection Banner
              if (connectionStatus == ConnectivityResult.none)
                Positioned(
                  bottom: 0,
                  left: 0,
                  right: 0,
                  child: Container(
                    height: 40,
                    color: Colors.black,
                    alignment: Alignment.center,
                    child: const Text(
                      'No connection',
                      style: TextStyle(color: Colors.white),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
