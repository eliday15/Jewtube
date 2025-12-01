// AdvancePlayerView.dart
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:miniplayer/miniplayer.dart';
import 'package:provider/provider.dart';
import '../../core/viewmodels/homeviewmodel.dart';
import '../video_player_2/player/video_play_screen.dart';

class AdvancePlayerView extends StatefulWidget {
  const AdvancePlayerView({super.key});

  @override
  State<AdvancePlayerView> createState() => _AdvancePlayerViewState();
}

class _AdvancePlayerViewState extends State<AdvancePlayerView> {
  final miniPlayerController = MiniplayerController();
  late HomeViewModel homeViewModel = Provider.of<HomeViewModel>(context, listen: false);

  late VideoPlayScreen videoPlayScreen;
  bool initialized = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final model = context.read<VideoPlayViewModel>();
      final video = model.video;
      final channel = model.channel;

      if (video != null && channel != null) {
        final channelSubscribers = (channel.subscriberlist.length > (channel.fakeSubscribers ?? 0)
            ? channel.subscriberlist.length
            : channel.fakeSubscribers);

        if (channelSubscribers == null) {
          final subscribers = homeViewModel.addRandomSubscribersToChannel(channel.id);
          channel.fakeSubscribers = subscribers;
        }


        setState(() {
          initialized = true;
        });
      }
    });
  }

  @override
  void dispose() {
    miniPlayerController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (!initialized) return const SizedBox.shrink();

    final model = context.watch<VideoPlayViewModel>();

    if (model.miniPlayerPanelStateToMaxAtFirstPlayerOpen) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        miniPlayerController.animateToHeight(state: PanelState.MAX);
        model.miniPlayerPanelStateToMaxAtFirstPlayerOpen = false;
      });
    }

    if (model.miniPlayerPanelStateToMin) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        miniPlayerController.animateToHeight(state: PanelState.MIN);
        model.miniPlayerPanelStateToMin = false;
      });
    }

    return Container();
  }
}