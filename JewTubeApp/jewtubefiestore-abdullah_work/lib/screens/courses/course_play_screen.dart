import 'package:better_player/better_player.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:jewtubefirestore/utils/app_optimizer.dart';

import 'course_play_controls.dart';

class CoursePlayScreen extends StatefulWidget {
  final List<int>? bytes;
  final String? videoUrl;

  const CoursePlayScreen({Key? key, this.bytes, this.videoUrl}) : super(key: key);

  @override
  _CoursePlayScreenState createState() => _CoursePlayScreenState();
}

class _CoursePlayScreenState extends State<CoursePlayScreen> {
  BetterPlayerController? _betterPlayerController;
  late BetterPlayerDataSource _betterPlayerDataSource;
  late BetterPlayerControlsConfiguration _controlsConfig;

  @override
  void initState() {
    super.initState();

    // Notify optimizer that video is playing
    AppOptimizer.instance.setVideoPlaying(true);

    SystemChrome.setPreferredOrientations([
      DeviceOrientation.portraitUp,
      DeviceOrientation.portraitDown,
      DeviceOrientation.landscapeLeft,
      DeviceOrientation.landscapeRight,
    ]);

    _initializePlayer();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final orientation = MediaQuery.of(context).orientation;
    if (_betterPlayerController != null) {
      if (orientation == Orientation.landscape && !_betterPlayerController!.isFullScreen) {
        _betterPlayerController!.enterFullScreen();
      } else if (orientation == Orientation.portrait && _betterPlayerController!.isFullScreen) {
        _betterPlayerController!.exitFullScreen();
      }
    }
  }

  final GlobalKey _betterPlayerKey = GlobalKey();
  void _initializePlayer() {
    try {
      print("Initializing CoursePlayScreen with URL: ${widget.videoUrl != null ? (widget.videoUrl!.length > 50 ? widget.videoUrl!.substring(0, 50) : widget.videoUrl) : 'No URL'}...");
      
      if (widget.bytes != null) {
        _betterPlayerDataSource = BetterPlayerDataSource(
          BetterPlayerDataSourceType.memory,
          '',
          bytes: widget.bytes!,
          bufferingConfiguration: BetterPlayerBufferingConfiguration(
            minBufferMs: 30000,
            maxBufferMs: 60000,
            bufferForPlaybackMs: 1500,
            bufferForPlaybackAfterRebufferMs: 2000,
          ),
        );
      } else if (widget.videoUrl != null) {
        _betterPlayerDataSource = BetterPlayerDataSource(
          BetterPlayerDataSourceType.network,
          widget.videoUrl!,
          bufferingConfiguration: BetterPlayerBufferingConfiguration(
            minBufferMs: 30000,
            maxBufferMs: 60000,
            bufferForPlaybackMs: 1500,
            bufferForPlaybackAfterRebufferMs: 2000,
          ),
        );
      } else {
        print("ERROR: No video source provided!");
        return;
      }

      _controlsConfig = BetterPlayerControlsConfiguration(
        playIcon: Icons.play_arrow,
        pauseIcon: Icons.pause,
        enableFullscreen: true,
        enableSkips: true,
        enableProgressText: true,
        enablePlaybackSpeed: false,
        enablePip: true,
        progressBarPlayedColor: Colors.red,
        progressBarHandleColor: Colors.white,
        playerTheme: BetterPlayerTheme.custom,
        customControlsBuilder: (controller, onPlayerVisibilityChanged) {
          // Fix: Use controller parameter instead of _betterPlayerController
          return DBetterPlayerMaterialControls(
            onControlsVisibilityChanged: onPlayerVisibilityChanged,
            controlsConfiguration: _controlsConfig,
            isFullScreen: controller.isFullScreen,
            onDismiss: () {
              Navigator.of(context).pop();
            },
          );
        },
      );
      
      _betterPlayerController = BetterPlayerController(
        BetterPlayerConfiguration(
          aspectRatio: 16 / 9,
          fit: BoxFit.contain,
          autoPlay: true,
          looping: false,
          fullScreenByDefault: false,
          controlsConfiguration: _controlsConfig,
        ),
        betterPlayerDataSource: _betterPlayerDataSource,
      );

      _betterPlayerController!.setBetterPlayerGlobalKey(_betterPlayerKey);
      print("Player initialization complete");
    } catch (e) {
      print("ERROR initializing player: $e");
    }
  }

  @override
  void dispose() {
    // Notify optimizer that video stopped
    AppOptimizer.instance.setVideoPlaying(false);
    
    SystemChrome.setPreferredOrientations([
      DeviceOrientation.portraitUp,
      DeviceOrientation.portraitDown,
    ]);

    _betterPlayerController?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(''),
      ),
      body: Center(
        child: _betterPlayerController != null
            ? BetterPlayer(
                controller: _betterPlayerController!,
              )
            : const CircularProgressIndicator(),
      ),
    );
  }
}
