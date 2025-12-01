import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/explore_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/screens/bottomnavbar/local_widgets/drawerwidget.dart';
import 'package:jewtubefirestore/screens/explore/local_widgets/categories_list_tile.dart';
import 'package:jewtubefirestore/screens/explore/local_widgets/channels_list_tile.dart'
as channelsListTile;
import 'package:jewtubefirestore/screens/explore/local_widgets/custom_video_tile.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:provider/provider.dart';

import '../../core/viewmodels/videoplayer/videoplaymodel.dart';

class ExploreScreen extends StatefulWidget {
  ExploreScreen({Key? key}) : super(key: key);

  @override
  State<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends State<ExploreScreen> {
  final scaffoldKey = GlobalKey<ScaffoldState>();

  @override
  void initState() {
    super.initState();
    // Load data using ViewModel (will skip if already cached)
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final exploreVM = Provider.of<ExploreViewModel>(context, listen: false);
      exploreVM.loadAllSections();
    });
  }

  @override
  Widget build(BuildContext context) {
    final videoPlayModel = Provider.of<VideoPlayViewModel>(context, listen: false);

    return Consumer<ExploreViewModel>(
      builder: (context, exploreVM, child) {
        return Scaffold(
          key: scaffoldKey,
          drawer: Consumer<NavBarViewModel>(
            builder: (_, __, ___) {
              if (AppData.isAdmin) {
                return MyDrawer();
              } else
                return SizedBox.shrink();
            },
          ),
          appBar: homeAppBar(context, scaffoldKey),
          body: RefreshIndicator(
            onRefresh: () => exploreVM.refresh(),
            color: Colors.red,
            child: exploreVM.isLoading && !exploreVM.hasData
                ? Center(child: spinkitcircle)
                : ScrollConfiguration(
          behavior: ScrollBehavior(),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(height: 20.0),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(left: 16.0),
                      child: Text(
                        'Categories',
                        style: TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: 20.0,
                        ),
                      ),
                    ),
                    SizedBox(height: 16.0),
                    // Horizontal categories list
                    SizedBox(
                      height: 200.0,
                      child: exploreVM.categories.isEmpty
                          ? const Center(child: spinkitcircle)
                          : ListView.builder(
                              padding: EdgeInsets.only(left: 16.0),
                              scrollDirection: Axis.horizontal,
                              itemCount: exploreVM.categories.length,
                              itemBuilder: (context, index) {
                                final category = exploreVM.categories[index];

                                return GestureDetector(
                                  onTap: () {
                                    Navigator.pushNamed(
                                      context,
                                      SingleCategoryVideoRoute,
                                      arguments: [
                                        true,
                                        category.categoryName,
                                        null
                                      ],
                                    );
                                  },
                                  child: Padding(
                                    padding: const EdgeInsets.only(right: 10.0),
                                    child: CategoriesTile(category: category),
                                  ),
                                );
                              },
                            ),
                    ),
                  ],
                ),
                SizedBox(height: 20.0),
                // Channels horizontal list
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding:
                      const EdgeInsets.symmetric(horizontal: 16.0),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            'Channels',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 20.0,
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.only(right: 10.0),
                            child: GestureDetector(
                              onTap: () => Navigator.pushNamed(
                                  context, ChannelListScreenRoute),
                              child: Text(
                                'View All',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13.0,
                                  color: Theme.of(context).hintColor,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: 16.0),
                    // Horizontal channels list
                    SizedBox(
                      height: 124.0,
                      child: exploreVM.channels.isEmpty
                          ? const Center(child: spinkitcircle)
                          : ListView.builder(
                              scrollDirection: Axis.horizontal,
                              itemCount: exploreVM.channels.length,
                              itemBuilder: (context, index) {
                                final channel = exploreVM.channels[index];

                                return GestureDetector(
                                  onTap: () {
                                    moveToChannelPage(context,
                                        channel: channel);
                                  },
                                  child: Padding(
                                    padding: const EdgeInsets.only(bottom: 10.0),
                                    child: channelsListTile.ChannelsListTile(
                                        channel: channel),
                                  ),
                                );
                              },
                            ),
                    ),
                  ],
                ),
                SizedBox(height: 10.0),
                // Heading: Popular Videos and VideosListView
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding:
                      const EdgeInsets.symmetric(horizontal: 16.0),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            'Popular Videos',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 20.0,
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.only(right: 10.0),
                            child: GestureDetector(
                              onTap: () {
                                Navigator.pushNamed(
                                  context,
                                  SingleCategoryVideoRoute,
                                  arguments: [false, null, 'popular'],
                                );
                              },
                              child: Text(
                                'View All',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13.0,
                                  color: Theme.of(context).hintColor,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: 20.0),
                    // Horizontal Popular videos list
                    SizedBox(
                      height: 200.0,
                      child: exploreVM.popularVideos.isEmpty
                          ? const Center(child: spinkitcircle)
                          : ListView.builder(
                              padding: EdgeInsets.only(left: 16.0),
                              scrollDirection: Axis.horizontal,
                              itemCount: exploreVM.popularVideos.length,
                              itemBuilder: (context, index) {
                                final video = exploreVM.popularVideos[index];

                                // Skip corrupted/invalid videos
                                if (!video.isValid) {
                                  return SizedBox.shrink();
                                }

                                final channel = videoPlayModel.getChannelFromCache(video.channelID);

                                if (channel != null) {
                                  return Padding(
                                    padding: const EdgeInsets.only(right: 10.0),
                                    child: CustomVideosTile(
                                      video: video,
                                      channel: channel,
                                    ),
                                  );
                                }

                                // Use FutureBuilder to handle the asynchronous operation of fetching the channel
                                return FutureBuilder(
                                  future: videoPlayModel.getChannelWithCache(video.channelID),
                                  builder: (context, AsyncSnapshot<Channel> snapshot) {
                                    if (snapshot.connectionState == ConnectionState.waiting) {
                                      return const SizedBox.shrink();
                                    }
                                    if (snapshot.hasError) {
                                      return Container();
                                    }
                                    if (!snapshot.hasData) {
                                      return const SizedBox.shrink();
                                    }

                                    final channel = snapshot.data!;
                                    return Padding(
                                      padding: const EdgeInsets.only(right: 10.0),
                                      child: CustomVideosTile(
                                        video: video,
                                        channel: channel,
                                      ),
                                    );
                                  },
                                );
                              },
                            ),
                    ),
                  ],
                ),
                // Heading: Recent Videos and VideosListView
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding:
                      const EdgeInsets.symmetric(horizontal: 16.0),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            'Recent Videos',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 20.0,
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.only(right: 10.0),
                            child: GestureDetector(
                              onTap: () {
                                Navigator.pushNamed(
                                  context,
                                  SingleCategoryVideoRoute,
                                  arguments: [false, null, 'recent'],
                                );
                              },
                              child: Text(
                                'View All',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13.0,
                                  color: Theme.of(context).hintColor,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: 20.0),
                    // Horizontal recent watch videos list
                    SizedBox(
                      height: 200.0,
                      child: exploreVM.recentVideos.isEmpty
                          ? const Center(child: spinkitcircle)
                          : ListView.builder(
                              padding: EdgeInsets.only(left: 16.0),
                              scrollDirection: Axis.horizontal,
                              itemCount: exploreVM.recentVideos.length,
                              itemBuilder: (context, index) {
                                final video = exploreVM.recentVideos[index];

                                // Skip corrupted/invalid videos
                                if (!video.isValid) {
                                  return SizedBox.shrink();
                                }

                                final channel = videoPlayModel.getChannelFromCache(video.channelID);

                                if (channel != null) {
                                  return Padding(
                                    padding: const EdgeInsets.only(right: 10.0),
                                    child: CustomVideosTile(video: video, channel: channel),
                                  );
                                }

                                // Use FutureBuilder to fetch channel asynchronously
                                return FutureBuilder(
                                  future: videoPlayModel.getChannelWithCache(video.channelID),
                                  builder: (context, AsyncSnapshot<Channel> snapshot) {
                                    if (snapshot.connectionState == ConnectionState.waiting) {
                                      return const SizedBox.shrink();
                                    }
                                    if (snapshot.hasError) {
                                      return Container();
                                    }
                                    if (!snapshot.hasData || snapshot.data == null) {
                                      return const SizedBox.shrink();
                                    }

                                    final channel = snapshot.data!;
                                    return Padding(
                                      padding: const EdgeInsets.only(right: 10.0),
                                      child: CustomVideosTile(video: video, channel: channel),
                                    );
                                  },
                                );
                              },
                            ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
      },
    );
  }
}
