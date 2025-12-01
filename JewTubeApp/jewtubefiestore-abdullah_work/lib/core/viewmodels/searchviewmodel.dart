import 'package:algolia/algolia.dart';
import 'package:easy_refresh/easy_refresh.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/search_autocomplete.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/utils/appdata.dart';

enum SearchMode { AUTOCOMPLETE, SEARCHRESULTVIEW }

class SearchViewModel extends ChangeNotifier {
  final IVideoRepository _videoRepository;

  SearchViewModel(this._videoRepository);

  // State
  List<Video>? searchResultList;
  List<AutocompleteModel> autosuggestionList = [];
  SearchMode searchMode = SearchMode.AUTOCOMPLETE;
  bool isLoading = false;

  // Filter state
  Map<String, List<String>> activeFilters = {};
  String? lastSearchQuery;
  String? lastQueryID; // For analytics/tracking compatibility

  // Pagination variables
  int _currentPage = 1;
  bool _hasMore = true;
  final int _perPage = 20;

  // Algolia for autocomplete only
  Algolia algolia = AppData.algolia;

  // EasyRefresh controller
  EasyRefreshController easyRefreshController = EasyRefreshController();

  /// Reset pagination state
  void resetPagination() {
    debugPrint("[Search] Resetting pagination");
    _currentPage = 1;
    _hasMore = true;
  }

  /// Apply filters and re-run search
  void applyFilters(Map<String, List<String>> filters) {
    debugPrint("[Search] Applying filters: $filters");
    activeFilters = filters;
    notifyListeners();

    // Re-run search with new filters
    if (lastSearchQuery != null && lastSearchQuery!.isNotEmpty) {
      searchVideos(lastSearchQuery!, isInitialHit: true);
    }
  }

  /// Clear all filters
  void clearFilters() {
    debugPrint("[Search] Clearing all filters");
    activeFilters.clear();
    notifyListeners();

    // Re-run search without filters
    if (lastSearchQuery != null && lastSearchQuery!.isNotEmpty) {
      searchVideos(lastSearchQuery!, isInitialHit: true);
    } else {
      searchResultList = null;
      searchMode = SearchMode.AUTOCOMPLETE;
      notifyListeners();
    }
  }

  /// Main search method - uses REST API
  Future<void> searchVideos(String searchQuery, {bool isInitialHit = false}) async {
    searchMode = SearchMode.SEARCHRESULTVIEW;
    lastSearchQuery = searchQuery;

    debugPrint('[API] Starting search for: "$searchQuery"');
    debugPrint('[API] Active filters: $activeFilters');
    debugPrint('[API] Is initial hit: $isInitialHit');

    if (isInitialHit) {
      searchResultList = null;
      isLoading = true;
      resetPagination();
    }
    notifyListeners();

    try {
      // Build filter parameters
      String? categoryId;
      bool? audioOnly;

      // Extract category filter (use first if multiple)
      if (activeFilters.containsKey('category') &&
          activeFilters['category']!.isNotEmpty) {
        categoryId = activeFilters['category']!.first;
      }

      // Extract audio-only filter
      if (activeFilters.containsKey('audioOnly') &&
          activeFilters['audioOnly']!.isNotEmpty) {
        audioOnly = activeFilters['audioOnly']!.first.toLowerCase() == 'true';
      }

      debugPrint('[API] Calling searchVideos with:');
      debugPrint('  - query: "$searchQuery"');
      debugPrint('  - page: $_currentPage');
      debugPrint('  - perPage: $_perPage');
      debugPrint('  - categoryId: $categoryId');
      debugPrint('  - audioOnly: $audioOnly');

      // Call API
      final response = await _videoRepository.searchVideos(
        searchQuery,
        page: _currentPage,
        perPage: _perPage,
        categoryId: categoryId,
        audioOnly: audioOnly,
      );

      debugPrint('[API] Search completed');
      debugPrint('[API] Found ${response.items.length} results');
      debugPrint('[API] Has more: ${response.hasMore}');

      // Update results
      if (isInitialHit) {
        searchResultList = response.items;
      } else {
        searchResultList ??= [];
        searchResultList!.addAll(response.items);
      }

      _hasMore = response.hasMore;
      if (response.items.isNotEmpty) {
        _currentPage++;
      }

      isLoading = false;

    } on ApiException catch (e) {
      debugPrint('[API] Search error: ${e.message}');
      isLoading = false;

      if (isInitialHit) {
        searchResultList = [];
      }

      // Show error to user
      // Note: Error display should be handled by UI layer

    } catch (e) {
      debugPrint('[Search] Unexpected error: $e');
      isLoading = false;

      if (isInitialHit) {
        searchResultList = [];
      }
    }

    notifyListeners();
  }

  /// Load more results (pagination)
  Future<void> loadMoreResults() async {
    if (!_hasMore || isLoading || lastSearchQuery == null) {
      debugPrint('[API] Skipping load more: hasMore=$_hasMore, isLoading=$isLoading');
      return;
    }

    debugPrint('[API] Loading more results for: "$lastSearchQuery"');
    await searchVideos(lastSearchQuery!, isInitialHit: false);
  }

  /// Check if more results are available
  bool get hasMoreResults => _hasMore;

  /// Backward compatibility wrapper for UI
  /// Calls the new searchVideos() method
  @Deprecated('Use searchVideos() instead')
  Future<void> searchVideosInAlgolia(String searchQuery, {bool isInitialHit = false}) async {
    // Generate unique query ID for analytics
    lastQueryID = 'query_${DateTime.now().millisecondsSinceEpoch}_${searchQuery.hashCode}';

    debugPrint('[Search] Backward compatibility: searchVideosInAlgolia → searchVideos');

    // Call new method
    return searchVideos(searchQuery, isInitialHit: isInitialHit);
  }

  /// Autocomplete suggestions - uses Algolia directly for speed
  Future<void> autoSuggestAlgolia(String searchQuery) async {
    searchMode = SearchMode.AUTOCOMPLETE;

    if (searchQuery.isEmpty) {
      autosuggestionList = [];
      notifyListeners();
      return;
    }

    try {
      debugPrint('[Algolia] Fetching autocomplete for: "$searchQuery"');

      AlgoliaQuery query = algolia.instance
          .index('videos_query_suggestions')
          .query(searchQuery);

      AlgoliaQuerySnapshot snap = await query.getObjects();

      debugPrint('[Algolia] Autocomplete hits: ${snap.nbHits}');

      autosuggestionList = snap.hits
          .map((snapshot) => AutocompleteModel.fromMap(snapshot.data))
          .toList();

    } catch (e) {
      debugPrint('[Algolia] Autocomplete error: $e');
      autosuggestionList = [];
    }

    notifyListeners();
  }
}
