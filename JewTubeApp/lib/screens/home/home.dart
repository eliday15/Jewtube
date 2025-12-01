import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/services/dynamic_link_service.dart';
import 'package:jewtubefirestore/core/services/notification_service.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/screens/bottomnavbar/local_widgets/drawerwidget.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:provider/provider.dart';
import '../../core/model/channel.dart';
import '../../generated/l10n.dart';
import '../courses/courses_screen.dart';
import 'local_widgets/home_swiper_ads_view.dart';
import 'local_widgets/videoslistview.dart';

class HomeScreen extends StatefulWidget {
  @override
  _HomeScreenState createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  late HomeViewModel videosViewModel;
  final scrollController = ScrollController();
  final scaffoldKey = GlobalKey<ScaffoldState>();

  final dynamicLinkService = DynamicLinkService();
  final notificationService = NotificationService();

  bool isLoading = false;

  @override
  void initState() {
    super.initState();
    scrollController.addListener(_onScroll);
    handleStartUpLogic();
  }

  @override
  void dispose() {
    scrollController.removeListener(_onScroll);
    super.dispose();
  }

  void _onScroll() {
    final videoPlayViewModel =
        Provider.of<VideoPlayViewModel>(context, listen: false);

    if (scrollController.position.pixels >=
            scrollController.position.maxScrollExtent &&
        !videosViewModel.isFetchingMoreData) {
      videosViewModel.loadMoreVideos(context: context).then((a) {
        // Pre-cache channel data from newly loaded videos (no API calls needed)
        videoPlayViewModel.cacheChannelsFromVideos(videosViewModel.videosList ?? []);
      });
    }
  }

  Future<void> handleStartUpLogic() async {
    // Initialize app_links for deep linking (migrated from Firebase Dynamic Links)
    dynamicLinkService.initialize(context);
    notificationService.initFcm();
    onMessageOpenedApp();
    _initialLoadVideos();
  }

  void onMessageOpenedApp() {
    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
      debugPrint("onMessageOpenedApp: " + message.toMap().toString());
      if (message.data.containsKey('videoID')) {
        String videoID = message.data['videoID'];

        Provider.of<VideoPlayViewModel>(context, listen: false)
            .getVideoFromFirebaseAndNavigateToVideoPlayer(context, videoID);
      }
    });
  }

  Future<void> _initialLoadVideos() async {
    setState(() {
      isLoading = true;
    });

    final videosViewModel = Provider.of<HomeViewModel>(context, listen: false);
    await videosViewModel.loadVideos(
      notifyState: false,
      clearCachedData: true,
      context: context,
    );

    // Pre-cache channel data from videos (no API calls needed - data is already in video response)
    final videoPlayViewModel =
        Provider.of<VideoPlayViewModel>(context, listen: false);
    videoPlayViewModel.cacheChannelsFromVideos(videosViewModel.videosList ?? []);

    setState(() {
      isLoading = false;
    });
  }

  Future<void> _refreshData() async {
    try {
      // Load videos with refresh
      await videosViewModel.loadVideos(clearCachedData: true, context: context);

      // Cache channel data from refreshed videos
      final videoPlayViewModel =
          Provider.of<VideoPlayViewModel>(context, listen: false);
      videoPlayViewModel.cacheChannelsFromVideos(videosViewModel.videosList ?? []);

      // Load categories and carousel (non-blocking)
      videosViewModel.loadAllCategories();
      final carouselProvider =
          Provider.of<CarouselSliderViewModel>(context, listen: false);
      carouselProvider.getAllCarouselImages();
    } catch (e) {
      debugPrint('Error refreshing data: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    final videoPlayViewModel = Provider.of<VideoPlayViewModel>(context);

    return Scaffold(
      key: scaffoldKey,
      drawer: Consumer<NavBarViewModel>(
        builder: (_, model, __) {
          if (AppData.isAdmin) {
            return MyDrawer();
          } else {
            return const SizedBox.shrink();
          }
        },
      ),
      appBar: homeAppBar(context, scaffoldKey),
      body: Consumer<HomeViewModel>(
        builder: (context, model, child) {
          videosViewModel = model;

          if (isLoading) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.only(left: 16.0, right: 16.0),
                child: LinearProgressIndicator(
                  color: Colors.red,
                  backgroundColor: Colors.white,
                ),
              ),
            );
          }

          final videoList = model.videosList ?? [];
          List<Channel?> channelList =
              videoPlayViewModel.getChannelListFromCache(
                  videoList.map((e) => e.channelID).toList());
          List<Channel> newChannelList =
              channelList.whereType<Channel>().toList();

          return RefreshIndicator(
            onRefresh: _refreshData,
            color: Colors.red,
            child: SingleChildScrollView(
              controller: scrollController,
              child: Column(
                children: [
                  Consumer<CarouselSliderViewModel>(
                    builder: (_, carouselModel, __) =>
                        HomeSwiperAdsView(carouselModel),
                  ),
                  // Courses button
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12.0),
                    child: Material(
                      borderRadius: BorderRadius.circular(16),
                      elevation: 8,
                      shadowColor: Colors.deepPurple.withOpacity(0.3),
                      child: InkWell(
                        onTap: () {
                          Navigator.push(
                              context,
                              MaterialPageRoute(
                                  builder: (context) => CoursesScreen()));
                        },
                        borderRadius: BorderRadius.circular(16),
                        child: Ink(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              colors: [
                                Color(0xFF6B46C1),
                                Color(0xFF9333EA),
                                Color(0xFF7C3AED),
                              ],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: Container(
                            padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 24),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Container(
                                  padding: EdgeInsets.all(8),
                                  decoration: BoxDecoration(
                                    color: Colors.white.withOpacity(0.2),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Icon(
                                    Icons.play_lesson_rounded,
                                    color: Colors.white,
                                    size: 28,
                                  ),
                                ),
                                const SizedBox(width: 16),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Explorar Cursos',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontWeight: FontWeight.bold,
                                          fontSize: 18,
                                          letterSpacing: 0.5,
                                        ),
                                      ),
                                      SizedBox(height: 2),
                                      Text(
                                        'Aprende de instructores expertos',
                                        style: TextStyle(
                                          color: Colors.white.withOpacity(0.9),
                                          fontSize: 13,
                                          fontWeight: FontWeight.w400,
                                        ),
                                        overflow: TextOverflow.ellipsis,
                                        maxLines: 1,
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Container(
                                  padding: EdgeInsets.all(6),
                                  decoration: BoxDecoration(
                                    color: Colors.white.withOpacity(0.2),
                                    shape: BoxShape.circle,
                                  ),
                                  child: Icon(
                                    Icons.arrow_forward_ios_rounded,
                                    color: Colors.white,
                                    size: 16,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                  (model.videosList == null || model.videosList!.isEmpty)
                      ? Center(child: Text(S.of(context).no_videos_available_))
                      : VideosListView(
                          videosList: videoList,
                          channelList: newChannelList,
                          onDeleteVideo: (video) =>
                              model.deleteVideo(context, video: video),
                        ),
                  if (model.isFetchingMoreData)
                    Padding(
                      padding: const EdgeInsets.all(8.0),
                      child: LinearProgressIndicator(
                        color: Colors.red,
                        backgroundColor: Colors.white,
                      ),
                    ),
                  const SizedBox(height: 50),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
