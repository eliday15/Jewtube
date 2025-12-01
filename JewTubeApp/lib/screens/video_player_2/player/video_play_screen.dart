import 'dart:async';
import 'dart:io';
import 'dart:isolate';
import 'dart:math';
import 'dart:ui';
import 'package:http/http.dart' as http; // Para hacer solicitudes HTTP

import 'package:better_player/better_player.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/model/video_watch_info.dart';
import 'package:jewtubefirestore/core/services/dynamic_link_service.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/video_player_event_listener.dart';
import 'package:jewtubefirestore/main.dart';
import 'package:jewtubefirestore/screens/video_player_2/controls/better_player.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/download_task.dart';
import 'package:jewtubefirestore/screens/videoplayer/local_widgets/recommendedvideoslist.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';
import 'package:wakelock_plus/wakelock_plus.dart';
import '../../../core/model/channel.dart';
import '../../../core/services/courses/video_service.dart';
import '../../../core/viewmodels/carousel_slider_view_model.dart';
import '../../../utils/appdata.dart';
import '../../library/local_widgets/mydownload_item.dart';
import '../controls/video_player_controls.dart';
import '../local_widgets/video_bottom_view.dart';
import 'player_controller.dart';

class VideoPlayScreen extends StatefulWidget {
  final Video video;
  final Channel channel;
  final double height;
  final double percentage;
  final VoidCallback onCloseTap;
  final VoidCallback? onChannelTap;

  const VideoPlayScreen(
      this.video,
      this.channel, {
        required this.height,
        required this.percentage,
        required this.onCloseTap,
        this.onChannelTap,
        super.key,
      });

  @override
  State<VideoPlayScreen> createState() => _VideoPlayScreenState();
}

class _VideoPlayScreenState extends State<VideoPlayScreen>
    with WidgetsBindingObserver {
  BetterPlayerController? _betterPlayerController;
  late BetterPlayerDataSource _betterPlayerDataSource;

  GlobalKey _betterPlayerKey = GlobalKey();

  late final navBarViewModel =
  Provider.of<NavBarViewModel>(context, listen: false);
  late HomeViewModel homeViewModel =
  Provider.of<HomeViewModel>(context, listen: false);
  late VideoPlayViewModel videoPlayerVM =
  Provider.of<VideoPlayViewModel>(context, listen: false);
  late final videoEventProvider =
  Provider.of<VideoPlayEventListenerProvider>(context, listen: false);
  late final carouselProvider =
  Provider.of<CarouselSliderViewModel>(context, listen: false);

  double newHeight = 80.0;
  bool? isVideoPlaying = true;

  late String _localPath;
  late bool _permissionReady;

  final ReceivePort _port = ReceivePort();

  bool _isAdPlaying = false;
  bool _showSkipButton = false;
  int _remainingSeconds = 5;
  int _duration = 0;

  bool _notMinimized = true;
  bool _adLoaded = false;

  Timer? _adTimer;

  GlobalKey _bottomViewKey = GlobalKey();

  BetterPlayerControlsConfiguration adControlsConfig = BetterPlayerControlsConfiguration(
    controlBarColor: Colors.transparent, // Make control bar transparent
    iconsColor: Colors.white, // Icon color (white as seen in the screenshot)

    playIcon: Icons.play_circle_filled, // Large central pause icon
    pauseIcon: Icons.pause_circle_filled, // Same for pause

    // Skip forward/backward icons:
    skipBackIcon: Icons.replay_10, // Skip 10 seconds back
    skipForwardIcon: Icons.forward_10, // Skip 10 seconds forward

    // Progress bar settings:
    progressBarPlayedColor: Colors.red, // Red color for played part of the video
    progressBarHandleColor: Colors.white, // White handle for the progress bar

    // Customize overflow menu to include PiP and CC:
    overflowMenuIconsColor: Colors.black, // White icons for PiP and CC

    // Disable other controls for a minimal look:
    enableMute: false,
    enableFullscreen: true,

    // Additional configurations:
    loadingColor: Colors.white, // Spinner color during buffering

    enablePlaybackSpeed: false,
    enableSkips: false,
    enableOverflowMenu: false,
    enableProgressText: false,
    enableProgressBar: false,
  );

  BetterPlayerControlsConfiguration? videoControlsConfig;

  double _scale = 1.0;
  double _previousScale = 1.0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);

    // Initialize player first, then fetch ads
    Future.microtask(() async {
      await _initializePlayer();
      // Increase view count asynchronously
      increaseViewCount(context);
      // Fetch and play ads after player is ready
      _fetchAdsAndPlayAd();
    });

    videoControlsConfig = BetterPlayerControlsConfiguration(
        controlBarColor: Colors.transparent, // Make control bar transparent
        iconsColor: Colors.white, // Icon color (white as seen in the screenshot)

        playIcon: Icons.play_circle_filled, // Large central pause icon
        pauseIcon: Icons.pause_circle_filled, // Same for pause

        // Skip forward/backward icons:
        skipBackIcon: Icons.replay_10, // Skip 10 seconds back
        skipForwardIcon: Icons.forward_10, // Skip 10 seconds forward

        // Progress bar settings:
        progressBarPlayedColor: Colors.red, // Red color for played part of the video
        progressBarHandleColor: Colors.white, // White handle for the progress bar

        // Customize overflow menu to include PiP and CC:
        overflowMenuIconsColor: Colors.black, // White icons for PiP and CC

        // Disable other controls for a minimal look:
        enableMute: false,
        enableFullscreen: true,

        // Additional configurations:
        loadingColor: Colors.white, // Spinner color during buffering

        enablePlaybackSpeed: false,
        enableSkips: true,
        enableOverflowMenu: true,
        enableProgressText: true,
        enableProgressBar: true,

        playerTheme: BetterPlayerTheme.custom,
        customControlsBuilder: (controller, onPlayerVisibilityChanged) {
          return CBetterPlayerMaterialControls(
            onControlsVisibilityChanged: onPlayerVisibilityChanged,
            controlsConfiguration: videoControlsConfig!,
            setScale: (scale) {
              if (_scale != scale) {
                setState(() {
                  _scale = scale;
                });
              }
            },
            setPreviousScale: (scale) {
              if (_previousScale != scale) {
                setState(() {
                  _previousScale = scale;
                });
              }
            },
            isFullScreen: controller.isFullScreen,
          );
        }
    );

    _betterPlayerController?.isPictureInPictureSupported().then((value) {
      print("isPictureInPictureSupported: $value");
    });
  }

  Future<void> _initializePlayer() async {
    // Dispose existing controller before creating new one
    if (_betterPlayerController != null) {
      _betterPlayerController!.dispose();
      _betterPlayerController = null;
    }

    final playerController = context.read<PlayerController>();
    final url = playerController.videoUrl;
    final sourceType = url?.contains("http") == true
        ? BetterPlayerDataSourceType.network
        : BetterPlayerDataSourceType.file;
    final parsedUrl = sourceType == BetterPlayerDataSourceType.network
        ? AWSPath.urlFromVideo(widget.video) : (url ?? AWSPath.urlFromVideo(widget.video));

    _betterPlayerDataSource = BetterPlayerDataSource(
      sourceType,
      parsedUrl,
      bufferingConfiguration: BetterPlayerBufferingConfiguration(
        minBufferMs: 2000,
        maxBufferMs: 8000,
        bufferForPlaybackMs: 500,
        bufferForPlaybackAfterRebufferMs: 1000,
      ),
      cacheConfiguration: BetterPlayerCacheConfiguration(
        useCache: false,
      ),
    );

    // Use 1:1 aspect ratio for audio-only content, 16:9 for video
    final isAudioOnly = widget.video.isAudioOnly;
    final aspectRatio = isAudioOnly ? 1.0 : 16 / 9;

    _betterPlayerController = BetterPlayerController(
      BetterPlayerConfiguration(
        aspectRatio: aspectRatio,
        fit: BoxFit.contain,
        autoPlay: false, // Don't auto-play yet - wait for ad check
        looping: false,
        deviceOrientationsAfterFullScreen: [
          DeviceOrientation.portraitDown,
          DeviceOrientation.portraitUp,
        ],
        controlsConfiguration: adControlsConfig,
        handleLifecycle: true,
        autoDetectFullscreenDeviceOrientation: true,
        autoDispose: true,
        expandToFill: false,
      ),
      betterPlayerDataSource: _betterPlayerDataSource,
    );

    // Set BetterPlayer key for Picture-in-Picture (PiP) mode
    _betterPlayerController!.setBetterPlayerGlobalKey(_betterPlayerKey);
  }

  Future<void> _fetchAdsAndPlayAd() async {
    final playerController = context.read<PlayerController>();
    final url = playerController.videoUrl;
    final sourceType = url?.contains("http") == true
        ? BetterPlayerDataSourceType.network
        : BetterPlayerDataSourceType.file;

    if (sourceType == BetterPlayerDataSourceType.network) {
      await carouselProvider.getAllVideos();
    }

    _playAd(sourceType == BetterPlayerDataSourceType.file);
  }

  AdModel? _ad;
  Function(BetterPlayerEvent)? _betterPlayerEventListener;

  void _playAd(bool downloaded) {
    // Prevent screen turn off
    WakelockPlus.enable();

    if (downloaded) {
      _playMainVideo();
      return;
    }

    if (widget.video.views == null || widget.video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(widget.video.id!);
      setState(() {
        widget.video.views = views;
      });
    }

    // Only 50% chance of playing an ad
    final shouldPlayAd = Random().nextDouble() < 0.5;
    if (carouselProvider.videoAdsList.isEmpty || !shouldPlayAd) {
      _playMainVideo();
      return;
    }

    setState(() {
      _isAdPlaying = true;
      _showSkipButton = false;
      _remainingSeconds = 5;
      _adLoaded = false;
    });

    _ad = carouselProvider.videoAdsList[
    Random().nextInt(carouselProvider.videoAdsList.length)];
    carouselProvider.incrementAdImpression(_ad!.id!);

    _betterPlayerDataSource = BetterPlayerDataSource(
      BetterPlayerDataSourceType.network,
      AWSPath.adVideoUrl(_ad!.id!),
      bufferingConfiguration: BetterPlayerBufferingConfiguration(
        minBufferMs: 1000,   // Minimal buffer for ads
        maxBufferMs: 5000,   // Small max buffer for ads
        bufferForPlaybackMs: 500,
        bufferForPlaybackAfterRebufferMs: 1000,
      ),
      cacheConfiguration: BetterPlayerCacheConfiguration(
        useCache: false,  // Disable caching for ads
      ),
    );

    _betterPlayerController!.setupDataSource(_betterPlayerDataSource).then((_) async {
      Duration? duration = _betterPlayerController!.videoPlayerController!.value.duration;

      while (duration == null || duration.inSeconds == 0) {
        await Future.delayed(Duration(milliseconds: 100));
        duration = _betterPlayerController!.videoPlayerController!.value.duration;
      }

      setState(() {
        _duration = duration!.inSeconds;
      });
    });

    _betterPlayerController!.setBetterPlayerControlsConfiguration(adControlsConfig);

    if (_betterPlayerEventListener == null) {
      _betterPlayerEventListener = (p0) {
        switch (p0.betterPlayerEventType) {
          case BetterPlayerEventType.play:
            if (_isAdPlaying) {
              _startAdCountdown();
              setState(() {
                _adLoaded = true;
              });
            }
            break;
          case BetterPlayerEventType.pause:
            if (_isAdPlaying && _remainingSeconds > 0) {
              _adTimer?.cancel();
              setState(() {
                _remainingSeconds = 5;
              });
            }
            break;
          case BetterPlayerEventType.finished:
            if (_isAdPlaying) {
              _adTimer?.cancel();
              _playMainVideo();
            }
            break;
          default:
            break;
        }
      };
    }

    _betterPlayerController!.removeEventsListener(_betterPlayerEventListener!);
    _betterPlayerController!.addEventsListener(_betterPlayerEventListener!);
  }

  void _startAdCountdown() {
    _adTimer = Timer.periodic(Duration(seconds: 1), (timer) {
      setState(() {
        _remainingSeconds--;
        if (_remainingSeconds <= 0) {
          _showSkipButton = true;
          timer.cancel();
        }
      });
    });
  }

  void _playMainVideo() async {
    // Ensure that the _betterPlayerController is initialized
    if (_betterPlayerController == null) {
      debugPrint("BetterPlayerController is not initialized yet.");
      return;
    }

    final wasAdPlaying = _isAdPlaying;

    setState(() {
      _isAdPlaying = false;
      _showSkipButton = false;
    });

    debugPrint('_playMainVideo: Starting (wasAdPlaying: $wasAdPlaying)');

    try {
      // Only setup new data source if coming from an ad
      // The initial data source is already set up in _initializePlayer()
      if (wasAdPlaying) {
        debugPrint('_playMainVideo: Switching from ad to main video...');

        final playerController = context.read<PlayerController>();
        final url = playerController.videoUrl;
        final sourceType = url?.contains("http") == true
            ? BetterPlayerDataSourceType.network
            : BetterPlayerDataSourceType.file;
        final parsedUrl = sourceType == BetterPlayerDataSourceType.network
            ? AWSPath.urlFromVideo(widget.video) : (url ?? AWSPath.urlFromVideo(widget.video));

        _betterPlayerDataSource = BetterPlayerDataSource(
          sourceType,
          parsedUrl,
          bufferingConfiguration: BetterPlayerBufferingConfiguration(
            minBufferMs: 2000,
            maxBufferMs: 8000,
            bufferForPlaybackMs: 500,
            bufferForPlaybackAfterRebufferMs: 1000,
          ),
          cacheConfiguration: BetterPlayerCacheConfiguration(
            useCache: false,
          ),
        );

        _betterPlayerController?.eventListeners.clear();
        await _setDataSource(_betterPlayerDataSource);
        debugPrint('_playMainVideo: Data source switched from ad to main video');
      } else {
        debugPrint('_playMainVideo: No ad was played, starting main video directly');
      }

      // Start playback
      _betterPlayerController?.play();
      debugPrint('_playMainVideo: Playback started');

      // Make sure videos in firebase have valid duration
      final videoController = _betterPlayerController?.videoPlayerController;
      if (widget.video.videoduration == 0 &&
          videoController != null &&
          videoController.value.initialized &&
          videoController.value.duration != null) {
        final int duration = videoController.value.duration!.inMilliseconds;
        widget.video.videoduration = duration.toDouble();
        homeViewModel.fixVideoDuration(widget.video.id!, duration);
      }

      // Seek to the previous watch position if available
      double watchDurationInMillisecond = watchDurationOfVideo(widget.video);
      if (watchDurationInMillisecond > 0 && _betterPlayerController != null) {
        _betterPlayerController!.seekTo(
          Duration(milliseconds: watchDurationInMillisecond.toInt()),
        );
      }

      // Enable controls for the main video
      if (_betterPlayerController != null && videoControlsConfig != null) {
        _betterPlayerController!.setControlsEnabled(true);
        _betterPlayerController!.setBetterPlayerControlsConfiguration(videoControlsConfig!);
        debugPrint('_playMainVideo: Video setup complete, controls enabled');
      }
    } catch (error, stackTrace) {
      debugPrint("Error during video setup: $error");
      debugPrint("Stack trace: $stackTrace");
      // Don't retry - just log the error
    }
  }

  Future<void> _setDataSource(BetterPlayerDataSource source) async {
    try {
      debugPrint('_setDataSource: Starting...');

      // Clear all video player cache before loading new video
      await _clearVideoPlayerCache();

      if (_betterPlayerController == null) {
        debugPrint("Error: BetterPlayerController is null in _setDataSource");
        return;
      }

      debugPrint('_setDataSource: Calling setupDataSource with URL: ${source.url}');

      // Add timeout to prevent hanging indefinitely
      await _betterPlayerController!.setupDataSource(source).timeout(
        const Duration(seconds: 30),
        onTimeout: () {
          debugPrint('_setDataSource: TIMEOUT - setupDataSource took too long');
          throw TimeoutException('Video loading timed out after 30 seconds');
        },
      );

      debugPrint('_setDataSource: setupDataSource completed successfully');
    }
    catch (error, stackTrace) {
      debugPrint("Error in _setDataSource: $error");
      debugPrint("Stack trace: $stackTrace");
      rethrow; // Re-throw to be caught by _playMainVideo
    }
  }

  // Comprehensive video player cache cleanup
  Future<void> _clearVideoPlayerCache() async {
    try {
      // Skip if controller not initialized
      if (_betterPlayerController == null) {
        debugPrint('Video player cache clear skipped - controller not initialized');
        return;
      }

      // Skip if no video has been loaded yet
      final videoController = _betterPlayerController?.videoPlayerController;
      if (videoController == null) {
        debugPrint('Video player cache clear skipped - no video loaded yet');
        return;
      }

      // Pause the video first
      _betterPlayerController?.pause();

      // Remove all event listeners
      _betterPlayerController?.eventListeners.clear();
      if (_betterPlayerEventListener != null) {
        _betterPlayerController?.removeEventsListener(_betterPlayerEventListener!);
      }

      // Clear Better Player cache
      await _betterPlayerController?.clearCache();

      // Clear video controller cache only if properly initialized
      if (videoController.value.initialized) {
        // Reset video controller position and state
        await videoController.seekTo(Duration.zero);
        await videoController.pause();
      }

      // Reset buffer configuration to minimal values
      _betterPlayerController?.setSpeed(1.0);

      debugPrint('Video player cache cleared for new video');
    } catch (error) {
      // Non-fatal error, continue with video loading
      debugPrint('Warning clearing video cache (non-fatal): $error');
    }
  }

  void increaseViewCount(BuildContext context) {
    // TODO: Implement watch history via API
    // await _watchHistoryRepository.addToWatchHistory(videoId, userId);
    debugPrint('Watch history tracking not yet implemented for video: ${widget.video.id}');

    Future.delayed(Duration(seconds: 3), () {
      if (mounted) {
        homeViewModel.increaseViewCountInFirestore(context, video: widget.video);
      }
    });
  }

  @override
  void dispose() {
    // Cancel timers first
    _adTimer?.cancel();
    
    // Remove event listeners
    if (_betterPlayerEventListener != null) {
      _betterPlayerController?.removeEventsListener(_betterPlayerEventListener!);
      _betterPlayerEventListener = null;
    }
    
    // Clear video cache before disposing
    _betterPlayerController?.clearCache().catchError((error) {
      debugPrint('Error clearing cache on dispose: $error');
    });
    
    // Pause video before disposing
    _betterPlayerController?.pause();
    
    // Dispose the controller
    _betterPlayerController?.dispose();
    _betterPlayerController = null;
    
    // Reset states
    _isAdPlaying = false;
    _showSkipButton = false;
    _adLoaded = false;
    _ad = null;

    WakelockPlus.disable();

    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
/* <<<<<<<<<<<<<<  ✨ Windsurf Command ⭐ >>>>>>>>>>>>>>>> */
  /// Releases the resources used by the [VideoPlayScreen].
  ///
  /// This method is guaranteed to be called when the [State] object is
  /// removed from the tree. It is not guaranteed to be called when the
  /// [State] object is unreachable, e.g. when the [State] object is still
  /// in memory but is no longer visible in the tree.
  ///
  /// This method should be overridden by subclasses to release any resources
  /// that may have been allocated in [initState].
  ///
  /// The default implementation does nothing.
  ///
  /// See also:
  ///
  /// * [initState], which is called when the widget is inserted into the tree.
  /// * [didUpdateWidget], which is called when the widget is updated.
  /// * [deactivate], which is called when the widget is removed from the tree.
/* <<<<<<<<<<  22dd44a4-1ae8-449a-bc6b-7ccd8c93a3e5  >>>>>>>>>>> */
  }

  double getAspectReverseDivisionValue(double value) {
    if (value > 0.36) {
      return 1.8 / value;
    } else {
      return 5;
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    super.didChangeAppLifecycleState(state);
    switch (state) {
      case AppLifecycleState.resumed:
        debugPrint("App Lifecycle State: Resumed");
        break;
      case AppLifecycleState.inactive:
        debugPrint("App Lifecycle State: Inactive");

        // Trigger PiP only when the app is paused
        _betterPlayerController?.isPictureInPictureSupported().then((value) {
          if (value && ModalRoute.of(context)!.isCurrent) {
            //_betterPlayerController?.enablePictureInPicture(_betterPlayerKey);
          }
        });
        break;
      case AppLifecycleState.paused:
        debugPrint("App Lifecycle State: Paused");
        recordWatchInfoAtFirestore();
        break;
      case AppLifecycleState.detached:
        debugPrint("App Lifecycle State: Detached");
        break;
      case AppLifecycleState.hidden:
        debugPrint("App Lifecycle State: Hidden");
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    if (AppData.openNewVideo) {
      AppData.openNewVideo = false;

      // Ensure we clean up the old video completely before loading new one
      _betterPlayerController?.pause();
      
      // Cancel any ongoing ad timer
      _adTimer?.cancel();
      
      // Reset ad states
      setState(() {
        _isAdPlaying = false;
        _showSkipButton = false;
        _remainingSeconds = 5;
        _adLoaded = false;
      });
      
      // Clear cache and reinitialize player for new video
      _clearVideoPlayerCache().then((_) {
        // Small delay to ensure cleanup is complete
        Future.delayed(const Duration(milliseconds: 100), () {
          if (mounted) {
            _initializePlayer().then((_) {
              _playAd(false);
            });
          }
        });
      });
    }

    final screenWidth = MediaQuery.of(context).size.width;
    double reverseHeight = (widget.height - (screenWidth > 400 ? 398 : screenWidth > 386 ? 359 : 343)).abs();
    double videoMiniWidth = screenWidth - reverseHeight;

    double per = (widget.percentage * 10).abs();
    if (per >= 4.0 && per <= 9.0) {
      double aspectRatio = 14 / per;
      _betterPlayerController?.setOverriddenAspectRatio(aspectRatio);
    } else if (per < 1.8) {
      double aspectRatio = 14 / (4 + getAspectReverseDivisionValue(per));
      _betterPlayerController?.setOverriddenAspectRatio(aspectRatio);
    }

    // Adjust the navbar height depending on the current player height
    if (widget.height <= 590.0 && widget.height >= 230.0) {
      double navBarHeight = ((230.0 - widget.height) / 4.0) + 90.0;
      newHeight = navBarHeight.roundToDouble();
    }

    // Update the navbar height
    Future.microtask(() {
      navBarViewModel.updateNavBarHeight(newHeight);
    });

    // Check if the player is minimized
    bool isMinimized = widget.height < 430.0;
    _betterPlayerController?.setControlsEnabled(!isMinimized);
    _notMinimized = !isMinimized;

    // Track whether the video is playing
    isVideoPlaying = _betterPlayerController?.isPlaying();

    final playerController = context.read<PlayerController>();

    return Scaffold(
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          // Video player UI
          Stack(
            children: [
              Column(
                children: [
                  Row(
                    children: [
                      SizedBox(
                        height: playerMinHeight - 20,
                        width: 130.0,
                      ),
                      Expanded(
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(30, 8, 8, 8),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                widget.video.videoTitle,
                                overflow: TextOverflow.ellipsis,
                                maxLines: 1,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodySmall!
                                    .copyWith(fontWeight: FontWeight.w500),
                              ),
                              const SizedBox(height: 4.0),
                              Text(
                                widget.video.channelName,
                                overflow: TextOverflow.ellipsis,
                                maxLines: 1,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodySmall!
                                    .copyWith(fontWeight: FontWeight.w400),
                              ),
                            ],
                          ),
                        ),
                      ),
                      IconButton(
                        padding: EdgeInsets.zero,
                        icon: Icon(
                          isVideoPlaying == null
                              ? Icons.play_arrow
                              : isVideoPlaying!
                              ? Icons.pause
                              : Icons.play_arrow,
                        ),
                        onPressed: () {
                          setState(() {
                            isVideoPlaying = isVideoPlaying == null || isVideoPlaying == true ? false : true;
                            if (isVideoPlaying!) {
                              _betterPlayerController?.play();
                            } else {
                              _betterPlayerController?.pause();
                            }
                          });
                        },
                      ),
                      IconButton(
                        padding: EdgeInsets.zero,
                        icon: const Icon(Icons.close),
                        onPressed: () {
                          _betterPlayerController?.pause();

                          widget.onCloseTap();

                          recordWatchInfoAtFirestore();
                        },
                      ),
                    ],
                  ),
                  Consumer<VideoPlayEventListenerProvider>(
                    builder: (_, model, __) {
                      if (model.progress == null || model.duration == null || model.duration!.inSeconds == 0) {
                        return const SizedBox.shrink();
                      } else {
                        double _consumedData = (model.progress!.inSeconds) / (model.duration!.inSeconds);
                        return LinearProgressIndicator(
                          value: _consumedData,
                          valueColor: const AlwaysStoppedAnimation<Color>(Colors.red),
                        );
                      }
                    },
                  ),
                ],
              ),
              SizedBox(
                width: widget.height > 360 ? double.infinity : videoMiniWidth,
                child: _betterPlayerController != null ?
                CBetterPlayer(
                  key: _betterPlayerKey,
                  controller: _betterPlayerController!,
                  scale: _scale,
                  previousScale: _previousScale,
                )
                    : const Center(child: CircularProgressIndicator()),
              ),
              if (_isAdPlaying)
                Positioned(
                  bottom: 20,
                  right: 0,
                  child: GestureDetector(
                    onTap: () {
                      if (_showSkipButton) {
                        _adTimer?.cancel();
                        _playMainVideo();
                      }
                    },
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 12),
                      decoration: BoxDecoration(
                        color: Colors.black.withOpacity(0.7),
                      ),
                      child: Text(
                        _showSkipButton ? 'Skip Ad' : '$_remainingSeconds seconds',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                        ),
                      ),
                    ),
                  ),
                )
            ],
          ),
          // Expanded section for bottom view and recommended videos
          Expanded(
            child: SingleChildScrollView(
              child: Column(
                children: [
                  const SizedBox(height: 12.0),
                  VideoBottomView(
                    key: _bottomViewKey,
                    video: widget.video,
                    channel: widget.channel,
                    onVideoDownload: () => onVideoDownload(context),
                    onAudioDownload: () async => await onAudioDownload(context),
                    onPausePlayer: () => pausePlayer(),
                    isAdPlaying: _isAdPlaying,
                    ad: _ad,
                    comment: videoPlayerVM.comment,
                    onShareLink: () async {
                      // Build shareable link using app_links (migrated from Firebase Dynamic Links)
                      final dynamicLinkService = DynamicLinkService();
                      final videoLink = dynamicLinkService.buildVideoLink(widget.video);

                      debugPrint("videoLink: $videoLink");

                      Methods.shareVideoLink(videoLink);
                    },
                    onChannelTap: () {
                      moveToChannelPage(context,
                          video: widget.video, isFromHome: false);
                    },
                  ),
                  // Recommended videos list that shouldn't rebuild often
                  RecommendedVideosListView(
                    key: ValueKey(widget.video.id),
                    currentVideoPlaying: widget.video,
                    currentChannel: widget.channel,
                    onPlay: (context, video, channel) {
                      // Clear current video cache before loading new one
                      _clearVideoPlayerCache().then((_) {
                        // Load the new video
                        playerController.loadVideo(
                          video: video,
                          url: video.videoURL!,
                          title: video.videoTitle,
                          channel: channel,
                        );
                      });

                      recordWatchInfoAtFirestore();
                    },
                    onDelete: (video, channel) {
                      videoPlayerVM.deleteVideo(video);
                    },
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _retryRequestPermission() async {
    final hasGranted = await checkPermission();

    if (hasGranted) {
      await _prepareSaveDir();
    }

    setState(() {
      _permissionReady = hasGranted;
    });
  }

  Future<void> _prepareSaveDir() async {
    _localPath = (await findLocalPath())!;
    final savedDir = Directory(_localPath);
    bool hasExisted = await savedDir.exists();
    debugPrint('savedDir: ' + savedDir.path);
    if (!hasExisted) {
      savedDir.create();
    }
  }

  /// Sanitize filename - must match VideoDownloadProvider._sanitizeFileName
  String _sanitizeFileName(String fileName) {
    return fileName
        .replaceAll(RegExp(r'[<>:"/\\|?*]'), '_')
        .replaceAll(RegExp(r'\s+'), '_')
        .substring(0, fileName.length > 50 ? 50 : fileName.length);
  }

  onVideoDownload(BuildContext context) {
    final video = widget.video;
    final id = video.id! + "_video";

    final playerController = context.read<PlayerController>();
    final videoTask = playerController.getDownload(id);
    if (videoTask != null) {
      // Check what to do
      if (videoTask.status == DownloadTaskStatus.running) {
        // If the video is already downloading, pause it
        playerController.pauseDownload(id);
      }
      else if (videoTask.status == DownloadTaskStatus.paused) {
        // If the video is paused, resume it
        playerController.resumeDownload(id);
      }
      else if (videoTask.status == DownloadTaskStatus.complete) {
        // Delete
        playerController.deleteDownload(id);
      }
    }
    else {
      final url = AWSPath.urlFromVideo(video);
      // Filename must match VideoDownloadProvider.downloadVideo format
      final channelName = widget.channel.channelName;
      final sanitizedTitle = _sanitizeFileName(video.videoTitle);
      final sanitizedChannel = _sanitizeFileName(channelName);
      final fileName = '${sanitizedChannel}_${video.id!}_video_$sanitizedTitle.mp4';
      playerController.startDownload(DownloadType.video, id, url, fileName, video, widget.channel);
    }
  }

  onAudioDownload(BuildContext context) async {
    final video = widget.video;
    final id = video.id! + "_audio";

    final playerController = context.read<PlayerController>();
    final audioTask = playerController.getDownload(id);
    if (audioTask != null) {
      // Check what to do
      if (audioTask.status == DownloadTaskStatus.running) {
        // If the audio is already downloading, pause it
        playerController.pauseDownload(id);
      }
      else if (audioTask.status == DownloadTaskStatus.paused) {
        // If the audio is paused, resume it
        playerController.resumeDownload(id);
      }
      else if (audioTask.status == DownloadTaskStatus.complete) {
        // Delete
        playerController.deleteDownload(id);
      }
    }
    else {
      // Check if theres audio url and if not convert video to audio
      if (video.audioURL == null) {
        final audioURL = await playerController.convertVideoToAudio(video, widget.channel);
        video.audioURL = audioURL;
      }

      // Use the audioURL directly from video (either from database or just converted)
      // Don't reconstruct it with AWSPath as it may have wrong channel ID
      final url = video.audioURL!;
      // Filename must match VideoDownloadProvider.downloadAudio format
      final channelName = widget.channel.channelName;
      final sanitizedTitle = _sanitizeFileName(video.videoTitle);
      final sanitizedChannel = _sanitizeFileName(channelName);
      final fileName = '${sanitizedChannel}_${video.id!}_audio_$sanitizedTitle.mp3';
      playerController.startDownload(DownloadType.audio, id, url, fileName, video, widget.channel);
    }
  }

  void pausePlayer() {
    _betterPlayerController?.pause();
  }

  void recordWatchInfoAtFirestore() {
    double currentWatchDuration = _betterPlayerController!
        .videoPlayerController!.value.position.inMilliseconds
        .toDouble();

    double lastWatchDuration = watchDurationOfVideo(widget.video);
    debugPrint("watchDuration: $currentWatchDuration");
    debugPrint("VideoID: ${widget.video.id}");

    if (currentWatchDuration > lastWatchDuration) {
      homeViewModel.addVideoWatchInfoToFirestore(
        context,
        VideoWatchInfo(
          videoID: widget.video.id!,
          watchDuration: currentWatchDuration,
        ),
      );
    }
  }
}
