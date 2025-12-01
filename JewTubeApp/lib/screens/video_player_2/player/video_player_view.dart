import 'package:flutter/material.dart';
import 'package:jewtubefirestore/screens/video_player_2/controls/better_player.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:provider/provider.dart';
import 'package:better_player/better_player.dart';

import '../../../core/model/video.dart';
import '../../../utils/aws_path.dart';
import '../controls/better_player_with_controls.dart';
import 'player_controller.dart';

class VideoPlayerView extends StatefulWidget {
  final double height;
  final double percentage;

  const VideoPlayerView({
    super.key,
    required this.height,
    required this.percentage,
  });

  @override
  State<VideoPlayerView> createState() => _VideoPlayerViewState();
}

class _VideoPlayerViewState extends State<VideoPlayerView> {
  BetterPlayerController? _controller;

  @override
  void initState() {
    super.initState();

    // Pause background loading while watching video
    try {
      context.read<HomeViewModel>().setVideoPlaying(true);
    } catch (_) {}

    final player = context.read<PlayerController>();
    if (player.video != null) {
      _setupPlayer(player.video!);
    }
  }

  @override
  void didUpdateWidget(VideoPlayerView oldWidget) {
    super.didUpdateWidget(oldWidget);
    final player = context.read<PlayerController>();
    if (player.videoUrl != _controller?.betterPlayerDataSource?.url) {
      _setupPlayer(player.video!);
    }
  }

  void _setupPlayer(Video video) {
    if (video.videoURL == null) return;

    final config = BetterPlayerConfiguration(
      autoPlay: true,
      aspectRatio: 16 / 9,
      fit: BoxFit.contain,
      autoDispose: true,
      controlsConfiguration: const BetterPlayerControlsConfiguration(
        showControls: false,
      ),
    );

    final dataSource = BetterPlayerDataSource(
      BetterPlayerDataSourceType.network,
      AWSPath.urlFromVideo(video),
    );

    _controller?.dispose();
    _controller = BetterPlayerController(config);
    _controller!.setupDataSource(dataSource);
  }

  @override
  void dispose() {
    _controller?.dispose();

    // Resume background loading when leaving video
    try {
      context.read<HomeViewModel>().setVideoPlaying(false);
    } catch (_) {}

    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_controller == null) {
      return const Center(child: CircularProgressIndicator());
    }

    return CBetterPlayer(
        controller: _controller!,
        scale: widget.percentage,
        previousScale: widget.percentage
    );
  }
}
