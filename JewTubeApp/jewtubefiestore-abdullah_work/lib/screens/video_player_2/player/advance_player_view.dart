import 'package:flutter/material.dart';
import 'package:miniplayer/miniplayer.dart';
import 'package:provider/provider.dart';
import 'player_container.dart';
import 'player_controller.dart';

class AdvancePlayerView extends StatefulWidget {
  const AdvancePlayerView({super.key});

  @override
  State<AdvancePlayerView> createState() => _AdvancePlayerViewState();
}

class _AdvancePlayerViewState extends State<AdvancePlayerView> {
  final _miniplayerController = MiniplayerController();

  @override
  Widget build(BuildContext context) {
    final controller = context.watch<PlayerController>();

    // Expandir al abrir si se pidió
    if (controller.expandOnFirstOpen) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _miniplayerController.animateToHeight(state: PanelState.MAX);
        controller.clearExpansionFlags();
      });
    }

    // Minimizar si se pidió
    if (controller.minimizeNext) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _miniplayerController.animateToHeight(state: PanelState.MIN);
        controller.clearExpansionFlags();
      });
    }

    return Miniplayer(
      controller: _miniplayerController,
      minHeight: 70,
      maxHeight: MediaQuery.of(context).size.height,
      builder: (height, percentage) {
        return Container(
        );
      },
    );
  }
}
