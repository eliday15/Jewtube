import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/video_play_screen.dart';
import 'package:miniplayer/miniplayer.dart';
import 'package:provider/provider.dart';

import '../../../core/model/channel.dart';
import '../../../core/model/video.dart';
import 'player_controller.dart';

class PlayerContainerWrapper extends StatefulWidget {
  const PlayerContainerWrapper({super.key});

  @override
  State<PlayerContainerWrapper> createState() => _PlayerContainerWrapperState();
}

class _PlayerContainerWrapperState extends State<PlayerContainerWrapper> {
  final MiniplayerController _miniplayerController = MiniplayerController();
  PlayerController? _playerController;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _playerController = context.read<PlayerController>();
      _playerController?.addListener(_onPlayerControllerChanged);
      _checkExpansionFlags();
    });
  }

  @override
  void dispose() {
    _playerController?.removeListener(_onPlayerControllerChanged);
    super.dispose();
  }

  void _onPlayerControllerChanged() {
    _checkExpansionFlags();
  }

  void _checkExpansionFlags() {
    final player = _playerController;
    if (player == null) return;

    /// ⚡️ Expandir automáticamente si lo pidió
    if (player.expandOnFirstOpen) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _miniplayerController.animateToHeight(state: PanelState.MAX);
        player.clearExpansionFlags();
      });
    }

    /// 🪄 Minimizar automáticamente si lo pidió
    if (player.minimizeNext) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _miniplayerController.animateToHeight(state: PanelState.MIN);
        player.clearExpansionFlags();
      });
    }
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Handle initial load case
    if (_playerController == null) {
      _playerController = context.read<PlayerController>();
      _checkExpansionFlags();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Miniplayer(
      controller: _miniplayerController,
      minHeight: 90,
      maxHeight: MediaQuery.of(context).size.height,
      curve: Curves.easeInOut,
      builder: (height, percentage) {
        return PlayerContainer(
          height: height,
          percentage: percentage,
        );
      },
    );
  }
}

class PlayerContainer extends StatelessWidget {
  final double height;
  final double percentage;

  const PlayerContainer({
    super.key,
    required this.height,
    required this.percentage,
  });

  @override
  Widget build(BuildContext context) {
    final playerController = context.watch<PlayerController>();

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (playerController.playerHeight != height) {
        playerController.setPlayerHeight(height);
      }
      if (playerController.percentage != percentage) {
        playerController.setPercentage(percentage);
      }
    });

    return Material(
      elevation: 12,
      color: Colors.white,
      child: _buildFullPlayer(
        context,
        video: playerController.video!,
        channel: playerController.channel!,
      ),
    );
  }

  Widget _buildFullPlayer(BuildContext context, {required Video video, required Channel channel}) {
    return SizedBox(
      height: height,
      child: Stack(
        children: [
          VideoPlayScreen(video, channel, height: height, percentage: percentage, onCloseTap: () {
            context.read<PlayerController>().reset();
          }),
        ],
      ),
    );
  }

}
