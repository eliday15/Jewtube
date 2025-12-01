import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/extension.dart';
import 'package:jewtubefirestore/core/enum/uploadFileType.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/repositories/i_category_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

/// CategoryViewModel - Manages category and category videos data
///
/// Week 5 Migration Status:
/// - READ operations: ✅ Migrated to REST API (filterVideoByCategory)
/// - WRITE operations: ⏳ Will be migrated in Week 6 (createCategory, deleteCategory, deleteVideo)
class CategoryViewModel extends BaseModel {
  final ICategoryRepository _categoryRepository;
  final IVideoRepository _videoRepository;

  // Keep Firestore service for write operations (Week 6)

  CategoryViewModel(this._categoryRepository, this._videoRepository);

  // State
  List<Video>? categoryVideosList;
  String? selectedCategory;
  List<Category>? allCategories;

  // Pagination
  int _currentPage = 1;
  bool _hasMore = true;

  /// Reset pagination state
  void resetPagination() {
    debugPrint("[Category] Resetting pagination");
    _currentPage = 1;
    _hasMore = true;
  }

  /// Get all categories from API
  Future<void> fetchCategories() async {
    try {
      debugPrint('[Category] Fetching all categories');

      final categories = await _categoryRepository.getCategories();

      allCategories = categories;
      debugPrint('[Category] Fetched ${categories.length} categories');

      notifyListeners();
    } on ApiException catch (e) {
      debugPrint('[Category] Error fetching categories: ${e.message}');
      allCategories = [];
      notifyListeners();
    } catch (e) {
      debugPrint('[Category] Unexpected error fetching categories: $e');
      allCategories = [];
      notifyListeners();
    }
  }

  /// Filter videos by category using REST API
  ///
  /// This replaces the complex Firestore query with a simple API call
  Future<void> filterVideoByCategory({
    bool clearCachedData = false,
    String category = 'Daily Dose',
  }) async {
    if (!clearCachedData) setState(ViewState.Busy);

    selectedCategory = category;

    if (clearCachedData) {
      categoryVideosList = [];
      resetPagination();
    }

    debugPrint('[Category] Filtering videos by category: $category');
    debugPrint('[Category] Page: $_currentPage, Has more: $_hasMore');

    try {
      // Find category ID by name from allCategories
      String? categoryId;

      // If we haven't loaded categories yet, load them first
      if (allCategories == null || allCategories!.isEmpty) {
        await fetchCategories();
      }

      // Find the category by name
      final matchingCategory = allCategories?.firstWhere(
        (cat) => cat.categoryName == category,
        orElse: () => Category(categoryName: '', id: ''),
      );

      categoryId = matchingCategory?.id;

      if (categoryId == null || categoryId.isEmpty) {
        debugPrint('[Category] Category ID not found for: $category');
        categoryVideosList = [];
        setState(ViewState.Idle);
        return;
      }

      debugPrint('[Category] Using category ID: $categoryId');

      // Call API
      final response = await _categoryRepository.getVideosByCategory(
        categoryId,
        page: _currentPage,
        perPage: 10,
      );

      debugPrint('[Category] API response: ${response.items.length} videos');
      debugPrint('[Category] Has more: ${response.hasMore}');

      // Update state
      if (categoryVideosList == null || clearCachedData) {
        categoryVideosList = response.items;
      } else {
        categoryVideosList!.addAll(response.items);
      }

      _hasMore = response.hasMore;
      if (response.items.isNotEmpty) {
        _currentPage++;
      }

      debugPrint('[Category] Total videos loaded: ${categoryVideosList!.length}');
    } on ApiException catch (e) {
      debugPrint('[Category] Error filtering videos: ${e.message}');
      if (categoryVideosList == null) {
        categoryVideosList = [];
      }
    } catch (e) {
      debugPrint('[Category] Unexpected error filtering videos: $e');
      if (categoryVideosList == null) {
        categoryVideosList = [];
      }
    }

    setState(ViewState.Idle);
  }

  /// Load more videos for the current category
  Future<void> loadMoreCategoryVideos() async {
    if (!_hasMore || selectedCategory == null) {
      debugPrint('[Category] Skipping load more: hasMore=$_hasMore');
      return;
    }

    debugPrint('[Category] Loading more videos for: $selectedCategory');
    await filterVideoByCategory(
      category: selectedCategory!,
      clearCachedData: false,
    );
  }

  /// Check if more videos are available
  bool get hasMoreVideos => _hasMore;

  // ============================================================================
  // WRITE OPERATIONS - To be migrated in Week 6
  // ============================================================================

  /// Delete a video (admin only)
  Future<void> deleteVideo(context, {required Video video}) async {
    try {
      await _videoRepository.deleteVideo(video.id!);
      categoryVideosList!.remove(video);
      notifyListeners();
    } catch (e) {
      debugPrint('Error deleting video: $e');
      rethrow;
    }
  }

  /// Create a category (admin only)
  Future<void> createCategory(
    context, {
    required Category category,
    PlatformFile? imagefile,
  }) async {
    // TODO: Implement file upload to AWS S3 directly from client
    // For now, this functionality is disabled until we implement:
    // 1. AWS S3 upload from Flutter
    // 2. API endpoint to create category with uploaded URLs

    try {
      String? imageUrl;

      if (imagefile != null) {
        // TODO: Upload image to S3 and get URL
        imageUrl = null; // Placeholder
      }

      // For now, just show a message that this needs backend implementation
      debugPrint('Category creation needs AWS S3 upload implementation');
      throw UnimplementedError('Category creation requires AWS S3 upload to be implemented');

      // Once implemented:
      // final createdCategory = await _categoryRepository.createCategory(
      //   name: category.categoryName,
      //   imageUrl: imageUrl,
      // );
      // allCategories?.add(createdCategory);
      // notifyListeners();
    } catch (e) {
      debugPrint('Error creating category: $e');
      rethrow;
    }
  }

  /// Delete a category (admin only)
  Future<void> deleteCategory(Category category) async {
    try {
      await _categoryRepository.deleteCategory(category.id!);
      allCategories?.removeWhere((cat) => cat.id == category.id);
      notifyListeners();
    } catch (e) {
      debugPrint('Error deleting category: $e');
      rethrow;
    }
  }
}
