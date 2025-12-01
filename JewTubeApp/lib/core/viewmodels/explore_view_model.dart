import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_category_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/locator.dart';

class ExploreViewModel extends BaseModel {
  final ICategoryRepository _categoryRepository = locator<ICategoryRepository>();
  final IChannelRepository _channelRepository = locator<IChannelRepository>();
  final IVideoRepository _videoRepository = locator<IVideoRepository>();

  List<Category> _categories = [];
  List<Channel> _channels = [];
  List<Video> _popularVideos = [];
  List<Video> _recentVideos = [];

  bool _isLoading = false;
  bool _hasLoadedOnce = false;

  // Getters
  List<Category> get categories => _categories;
  List<Channel> get channels => _channels;
  List<Video> get popularVideos => _popularVideos;
  List<Video> get recentVideos => _recentVideos;
  bool get isLoading => _isLoading;
  bool get hasData => _hasLoadedOnce && _categories.isNotEmpty;

  /// Load all sections - only fetches from API if not already loaded
  Future<void> loadAllSections({bool forceRefresh = false}) async {
    // Skip if already loaded and not forcing refresh
    if (_hasLoadedOnce && !forceRefresh) {
      debugPrint('[ExploreViewModel] Data already cached, skipping API calls');
      return;
    }

    _isLoading = true;
    notifyListeners();

    try {
      // Load all sections in parallel
      await Future.wait([
        _loadCategories(),
        _loadChannels(),
        _loadPopularVideos(),
        _loadRecentVideos(),
      ]);
      _hasLoadedOnce = true;
      debugPrint('[ExploreViewModel] All sections loaded and cached');
    } catch (e) {
      debugPrint('[ExploreViewModel] Error loading sections: $e');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> _loadCategories() async {
    try {
      final categories = await _categoryRepository.getCategories();
      _categories = categories;
    } catch (e) {
      debugPrint('[ExploreViewModel] Failed to load categories: $e');
    }
  }

  Future<void> _loadChannels() async {
    try {
      final response = await _channelRepository.getChannels(
        page: 1,
        perPage: 6,
      );
      _channels = response.items;
    } catch (e) {
      debugPrint('[ExploreViewModel] Failed to load channels: $e');
    }
  }

  Future<void> _loadPopularVideos() async {
    try {
      final response = await _videoRepository.getTrendingVideos(
        page: 1,
        perPage: 10,
      );
      _popularVideos = response.items;
    } catch (e) {
      debugPrint('[ExploreViewModel] Failed to load popular videos: $e');
    }
  }

  Future<void> _loadRecentVideos() async {
    try {
      final response = await _videoRepository.getHomeVideos(
        page: 1,
        perPage: 10,
        random: false,
      );
      _recentVideos = response.items;
    } catch (e) {
      debugPrint('[ExploreViewModel] Failed to load recent videos: $e');
    }
  }

  /// Force refresh all data
  Future<void> refresh() async {
    await loadAllSections(forceRefresh: true);
  }
}
