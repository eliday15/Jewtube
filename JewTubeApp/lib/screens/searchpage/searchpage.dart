import 'dart:async';

import 'package:easy_refresh/easy_refresh.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/algolia_service.dart';
import 'package:jewtubefirestore/core/services/search_history_service.dart';
import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/search_filters_widget.dart';
import 'package:jewtubefirestore/widgets/videoItemWidget.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';

class SearchPage extends StatefulWidget {
  SearchPage({Key? key}) : super(key: key);

  @override
  _SearchPageState createState() => _SearchPageState();
}

class _SearchPageState extends State<SearchPage> {
  final searchTextController = TextEditingController();
  bool showFilters = false;

  // Debounce timer for autocomplete - prevents API call on every keystroke
  Timer? _debounceTimer;
  static const _debounceDuration = Duration(milliseconds: 300);

  @override
  void initState() {
    super.initState();
    // Initialize search history service
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<SearchHistoryService>(context, listen: false).init();
    });
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    searchTextController.dispose();
    super.dispose();
  }

  /// Debounced autocomplete search
  void _onSearchChanged(String value, SearchViewModel searchViewModel) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(_debounceDuration, () {
      if (value.trim().isNotEmpty) {
        searchViewModel.autoSuggestAlgolia(value);
      }
    });
  }
  
  @override
  Widget build(BuildContext context) {
    final searchViewModel =
        Provider.of<SearchViewModel>(context, listen: false);
    searchViewModel.searchMode = SearchMode.AUTOCOMPLETE;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: kAppBarElevation,
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              // color: Theme.of(context).buttonColor,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: TextField(
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
          onSubmitted: (value) {
            if (value.trim().isNotEmpty) {
              // Perform search first, then add to history with result count
              searchViewModel.searchVideosInAlgolia(value, isInitialHit: true).then((_) {
                // Add search to history with result count
                final resultCount = searchViewModel.searchResultList?.length ?? 0;
                Provider.of<SearchHistoryService>(context, listen: false)
                    .addSearch(value.trim(), resultCount: resultCount);
              });
            }
          },
          onChanged: (value) => _onSearchChanged(value, searchViewModel),
          controller: searchTextController,
          textInputAction: TextInputAction.search,
          decoration: InputDecoration(
            border: InputBorder.none,
            hintText: 'Search',
            hintStyle: TextStyle(color: MyColors.greyColor),
          ),
          autofocus: true,
          // cursorColor: Theme.of(context).buttonColor,
          cursorColor: Theme.of(context).colorScheme.secondary,
        ),
        actions: [
          // Filter button
          IconButton(
            onPressed: () {
              setState(() {
                showFilters = !showFilters;
              });
            },
            icon: Icon(
              Icons.filter_list,
              color: searchViewModel.activeFilters.isNotEmpty 
                  ? Theme.of(context).primaryColor 
                  : Colors.grey,
            ),
          ),
          // Clear button
          Visibility(
            visible: searchTextController.text.length > 0,
            child: IconButton(
              onPressed: () {
                searchTextController.clear();
                searchViewModel.resetPagination();
                searchViewModel.clearFilters();
                setState(() {
                  showFilters = false;
                });
              },
              icon: Icon(Icons.cancel, color: Colors.black),
            ),
          ),
        ],
      ),
      body: Column(
        children: [
          // Filters section
          AnimatedContainer(
            duration: Duration(milliseconds: 300),
            height: showFilters ? 180 : 0,
            child: showFilters
                ? SearchFiltersWidget(
                    onFiltersChanged: (filters) {
                      // Convert filter types to strings for the view model
                      Map<String, List<String>> convertedFilters = {};
                      filters.forEach((key, value) {
                        convertedFilters[key.toString().split('.').last] = value;
                      });
                      searchViewModel.applyFilters(convertedFilters);
                      
                      // If no search text, switch to search result view to show filtered results
                      if (searchTextController.text.isEmpty) {
                        searchViewModel.searchMode = SearchMode.SEARCHRESULTVIEW;
                      }
                    },
                    onClearFilters: () {
                      searchViewModel.clearFilters();
                      // If no search text, go back to autocomplete view
                      if (searchTextController.text.isEmpty) {
                        searchViewModel.searchMode = SearchMode.AUTOCOMPLETE;
                      }
                    },
                  )
                : SizedBox.shrink(),
          ),
          
          // Search results
          Expanded(
            child: Consumer<SearchViewModel>(
              builder: (context, model, child) {
                if (model.searchMode == SearchMode.AUTOCOMPLETE)
                  return AutoSuggestionView(
              model: model,
              searchQuery: searchTextController.text,
              onTap: (query) {
                searchTextController.text = query;
                searchTextController.selection = TextSelection.fromPosition(
                    TextPosition(offset: searchTextController.text.length));
                // Perform search first, then add to history with result count
                model.searchVideosInAlgolia(query, isInitialHit: true).then((_) {
                  final resultCount = model.searchResultList?.length ?? 0;
                  Provider.of<SearchHistoryService>(context, listen: false)
                      .addSearch(query, resultCount: resultCount);
                });
              },
            );
          else
            return (model.isLoading) 
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        spinkitcircle,
                        SizedBox(height: 16),
                        Text(
                          'Searching...',
                          style: TextStyle(fontSize: 16, color: Colors.grey),
                        ),
                      ],
                    ),
                  )
                : (model.searchResultList == null || model.searchResultList!.isEmpty)
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.search_off, size: 64, color: Colors.grey),
                        SizedBox(height: 16),
                        Text(
                          'No Results Found',
                          style: TextStyle(fontSize: 18, color: Colors.grey),
                        ),
                      ],
                    ),
                  )
                : EasyRefresh.builder(
                    simultaneously: true,
                    // noMoreLoad: false,
                    canLoadAfterNoMore: false,
                    controller: model.easyRefreshController,
                    header: MaterialHeader(
                        backgroundColor: Colors.white, color: Colors.black),
                    footer: ClassicFooter(
                      processedText: "",
                      succeededIcon:
                          Icon(Icons.check, color: Colors.transparent),
                      showMessage: false,
                      triggerWhenReach: true,
                      noMoreText: "You've all caught up",
                    ),
                    onLoad: () async {
                      await model.searchVideosInAlgolia(
                          searchTextController.text,
                          isInitialHit: false);
                      return IndicatorMode.processing;
                    },
                    childBuilder: (context, physics) {
                      return SearchResultView(
                        videoList: model.searchResultList!,
                        physics: physics,
                      );
                    },
                  );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class AutoSuggestionView extends StatelessWidget {
  final SearchViewModel model;
  final String searchQuery;
  final Function(String) onTap;
  
  const AutoSuggestionView({
    required this.model,
    required this.searchQuery,
    required this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Consumer<SearchHistoryService>(
      builder: (context, historyService, child) {
        // Show search history when no search query
        if (searchQuery.trim().isEmpty) {
          return SearchHistoryView(
            historyService: historyService,
            onTap: onTap,
          );
        }
        
        // Show autocomplete suggestions when typing
        return Container(
          height: MediaQuery.of(context).size.height,
          width: MediaQuery.of(context).size.width,
          child: ListView.builder(
            itemCount: model.autosuggestionList.length,
            itemBuilder: (context, index) {
              final autocomplete = model.autosuggestionList[index];
              return ListTile(
                leading: Icon(Icons.search),
                title: Text(
                  autocomplete.query,
                  // style: TextStyle(color: Theme.of(context).buttonColor,)
                ),
                trailing: Icon(Icons.call_received, size: 20),
                onTap: () => onTap(autocomplete.query),
              );
            },
          ),
        );
      },
    );
  }
}

class SearchResultView extends StatefulWidget {
  final List<Video> videoList;
  final ScrollPhysics physics;
  const SearchResultView(
      {required this.videoList, Key? key, required this.physics})
      : super(key: key);

  @override
  _SearchResultViewState createState() => _SearchResultViewState();
}

class _SearchResultViewState extends State<SearchResultView> {
  String? currentSearchQuery;
  String? currentQueryID;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Get the current search query from the search view model
    final searchViewModel = Provider.of<SearchViewModel>(context, listen: false);
    // Store the query for tracking purposes
    currentSearchQuery = searchViewModel.lastSearchQuery ?? '';
    currentQueryID = searchViewModel.lastQueryID;
    debugPrint('SearchResultView - Current query: "$currentSearchQuery", QueryID: $currentQueryID');
  }

  @override
  Widget build(BuildContext context) {
    final videoPlayModel = Provider.of<VideoPlayViewModel>(context, listen: false);
    
    debugPrint('SearchResultView - Building with ${widget.videoList.length} videos');

    return ListView.builder(
      itemCount: widget.videoList.length,
      physics: widget.physics,
      itemBuilder: (context, index) {
        final video = widget.videoList[index];
        debugPrint('SearchResultView - Building item $index: ${video.videoTitle}');
        final channel = videoPlayModel.getChannelFromCache(video.channelID);

        if (channel != null) {
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Container(
              padding: EdgeInsets.only(top: 16),
              child: VideoItemView(
                video: video,
                onPlay: () {
                  debugPrint('Video clicked: ${video.videoTitle}');
                  debugPrint('  Query: $currentSearchQuery');
                  debugPrint('  QueryID: $currentQueryID');
                  debugPrint('  Video ID: ${video.id}');
                  debugPrint('  Position: ${index + 1}');
                  
                  // Track the click for Algolia AI learning (fire and forget)
                  if (video.id != null && currentSearchQuery != null) {
                    AlgoliaService.trackSearchClick(
                      query: currentSearchQuery!,
                      objectID: video.id!,
                      position: index + 1, // Algolia uses 1-based indexing
                      queryID: currentQueryID,
                    );
                  } else {
                    debugPrint('WARNING: Cannot track click - missing video.id or query');
                  }
                  
                  Provider.of<VideoPlayViewModel>(context, listen: false)
                      .playVideoFromAnyScreen(context, video: video, channel: channel);
                },
                onChannelAvatarClick: (video) =>
                    moveToChannelPage(context, video: video),
                onDeletePressed: (video) {
                  Methods.showAlertDialog(
                    context: context,
                    dialog: CustomAlertDialog(
                      content: 'Are you sure you want to delete this video?',
                      onConfirmClick: () {
                        Navigator.pop(context);
                        final videoService =
                        Provider.of<HomeViewModel>(context, listen: false);
                        videoService.deleteVideo(context, video: video);
                      },
                    ),
                  );
                },
              ),
            ),
          );
        }

        // Wrap the channel fetching logic with a FutureBuilder
        return FutureBuilder<Channel>(
          future: videoPlayModel.getChannelWithCache(video.channelID), // Fetch the channel asynchronously
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              // Display a loading indicator while waiting for the channel data
              return const Center(child: spinkitcircle);
            }
            if (snapshot.hasError) {
              // Handle errors gracefully
              return Center(child: Text('Error fetching channel data'));
            }
            if (!snapshot.hasData) {
              // Handle the case where channel data is missing
              return Center(child: Text('Channel not found'));
            }

            final channel = snapshot.data!;

            // Render the UI once the channel data is available
            return Padding(
              padding: const EdgeInsets.symmetric(vertical: 16),
              child: Container(
                padding: EdgeInsets.only(top: 16),
                child: VideoItemView(
                  video: video,
                  onPlay: () {
                    debugPrint('Video clicked (FutureBuilder): ${video.videoTitle}');
                    debugPrint('  Query: $currentSearchQuery');
                    debugPrint('  QueryID: $currentQueryID');
                    debugPrint('  Video ID: ${video.id}');
                    debugPrint('  Position: ${index + 1}');
                    
                    // Track the click for Algolia AI learning (fire and forget)
                    if (video.id != null && currentSearchQuery != null) {
                      AlgoliaService.trackSearchClick(
                        query: currentSearchQuery!,
                        objectID: video.id!,
                        position: index + 1, // Algolia uses 1-based indexing
                        queryID: currentQueryID,
                      );
                    } else {
                      debugPrint('WARNING: Cannot track click - missing video.id or query');
                    }
                    
                    Provider.of<VideoPlayViewModel>(context, listen: false)
                        .playVideoFromAnyScreen(context, video: video, channel: channel);
                  },
                  onChannelAvatarClick: (video) =>
                      moveToChannelPage(context, video: video),
                  onDeletePressed: (video) {
                    Methods.showAlertDialog(
                      context: context,
                      dialog: CustomAlertDialog(
                        content: 'Are you sure you want to delete this video?',
                        onConfirmClick: () {
                          Navigator.pop(context);
                          final videoService =
                          Provider.of<HomeViewModel>(context, listen: false);
                          videoService.deleteVideo(context, video: video);
                        },
                      ),
                    );
                  },
                ),
              ),
            );
          },
        );
      },
    );
  }
}

class SearchHistoryView extends StatelessWidget {
  final SearchHistoryService historyService;
  final Function(String) onTap;
  
  const SearchHistoryView({
    required this.historyService,
    required this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final recentSearches = historyService.getRecentSearches(limit: 10);
    
    if (recentSearches.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.history,
              size: 64,
              color: Colors.grey[400],
            ),
            SizedBox(height: 16),
            Text(
              'No recent searches',
              style: TextStyle(
                fontSize: 16,
                color: Colors.grey[600],
              ),
            ),
            SizedBox(height: 8),
            Text(
              'Start searching to see your history',
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey[500],
              ),
            ),
          ],
        ),
      );
    }

    return Container(
      height: MediaQuery.of(context).size.height,
      width: MediaQuery.of(context).size.width,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header with clear button
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Recent Searches',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                    color: Theme.of(context).colorScheme.secondary,
                  ),
                ),
                TextButton.icon(
                  onPressed: () {
                    showDialog(
                      context: context,
                      builder: (BuildContext context) {
                        return AlertDialog(
                          title: Text('Clear Search History'),
                          content: Text('Are you sure you want to clear all your search history?'),
                          actions: [
                            TextButton(
                              child: Text('Cancel'),
                              onPressed: () => Navigator.of(context).pop(),
                            ),
                            TextButton(
                              child: Text('Clear'),
                              onPressed: () {
                                historyService.clearHistory();
                                Navigator.of(context).pop();
                              },
                            ),
                          ],
                        );
                      },
                    );
                  },
                  icon: Icon(Icons.clear_all, size: 18),
                  label: Text('Clear All'),
                  style: TextButton.styleFrom(
                    foregroundColor: Colors.grey[600],
                    padding: EdgeInsets.symmetric(horizontal: 8),
                  ),
                ),
              ],
            ),
          ),
          
          // Search history list
          Expanded(
            child: ListView.builder(
              itemCount: recentSearches.length,
              itemBuilder: (context, index) {
                final searchItem = recentSearches[index];
                return ListTile(
                  leading: Icon(
                    Icons.history,
                    color: Colors.grey[600],
                  ),
                  title: Text(
                    searchItem.query,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.secondary,
                    ),
                  ),
                  subtitle: searchItem.resultCount > 0
                      ? Text(
                          '${searchItem.resultCount} results',
                          style: TextStyle(
                            color: Colors.grey[600],
                            fontSize: 12,
                          ),
                        )
                      : null,
                  trailing: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Time indicator
                      Text(
                        _getTimeAgo(searchItem.timestamp),
                        style: TextStyle(
                          color: Colors.grey[500],
                          fontSize: 12,
                        ),
                      ),
                      SizedBox(width: 8),
                      // Remove button
                      IconButton(
                        icon: Icon(Icons.close, size: 18, color: Colors.grey[600]),
                        onPressed: () {
                          historyService.removeSearch(searchItem.query);
                        },
                        padding: EdgeInsets.all(4),
                        constraints: BoxConstraints(minWidth: 32, minHeight: 32),
                      ),
                    ],
                  ),
                  onTap: () => onTap(searchItem.query),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
  
  String _getTimeAgo(DateTime timestamp) {
    final now = DateTime.now();
    final difference = now.difference(timestamp);
    
    if (difference.inDays > 0) {
      return '${difference.inDays}d ago';
    } else if (difference.inHours > 0) {
      return '${difference.inHours}h ago';
    } else if (difference.inMinutes > 0) {
      return '${difference.inMinutes}m ago';
    } else {
      return 'Just now';
    }
  }
}
